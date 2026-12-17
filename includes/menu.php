<?php
/**
 * Menu herschikken (sinds 1.8.0, in plaats van de plugin Admin Menu Editor).
 *
 * Op Instellingen › WP Detox › Extra's › Menu aanpassen bepaal je hoe het menu van wp-admin eruitziet: de volgorde van
 * de hoofditems en van de items eronder, een item naar een ander menu of naar het hoofdmenu verplaatsen, een eigen
 * naam geven, verbergen, en scheidingslijnen zetten. Niet: eigen links, iconen of rechten per rol. De items onder een
 * hoofdmenu staan op het scherm dichtgeklapt (sinds 1.8.2), zodat een hoofdmenu verslepen overzichtelijk blijft.
 *
 * Opslag: de optie hlwr_menu, array( 'versie', 'bron' (ame of hand), 'merk', 'menu' ). 'menu' is de lijst van het
 * hoofdmenu, elk deel is array( 'lijn' => true ) of
 * array( 'id', 'titel', 'verborgen', 'sub' => array( array( 'id', 'titel', 'verborgen' ), … ) ).
 * Een id is ">slug" voor een hoofditem van WordPress en "ouder>slug" voor een item eronder, met de ouder waar
 * WordPress het zelf zet (dezelfde schrijfwijze als Admin Menu Editor). Een "ouder>slug" in het hoofdmenu is een item
 * dat naar het hoofdmenu verplaatst is.
 *
 * Werkwijze: de plugin raakt de registratie van de menu's niet aan. WordPress kijkt eerst na wie welke pagina mag
 * openen en welke pagina bij welk menu hoort; pas daarna, net voor het menu getekend wordt (filter submenu_file),
 * zet de plugin de items in de gevraagde volgorde. Rechten en adressen blijven dus die van WordPress. Een item dat van
 * menu verandert, krijgt zijn volledige adres mee, zodat de link blijft kloppen.
 *
 * Wat niet in de instelling staat (een plugin die later bijkomt), verschijnt vanzelf: een hoofditem onderaan, een
 * item daaronder achteraan in zijn eigen menu. Verbergen is enkel weglaten uit het menu: wie het adres kent en het
 * recht heeft, opent de pagina nog. Het item van WP Detox zelf is niet te verbergen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Het item van deze plugin: altijd zichtbaar, anders raakt niemand nog bij het scherm. */
const HLWR_MENU_VAST = 'options-general.php>het-labo-wp-reset';

/**
 * De bewaarde lijst van het hoofdmenu; leeg als er niets ingesteld is.
 *
 * @return array<int, array<string, mixed>>
 */
function hlwr_menu_instelling() {
	$instelling = get_option( 'hlwr_menu' );
	return is_array( $instelling ) && isset( $instelling['menu'] ) && is_array( $instelling['menu'] ) ? $instelling['menu'] : array();
}

/**
 * Maakt van ruwe invoer (het formulier, of een omgezette instelling van Admin Menu Editor) een geldige lijst.
 *
 * @param mixed $ruw Lijst van delen.
 * @return array<int, array<string, mixed>>
 */
function hlwr_menu_schoon( $ruw ) {
	$uit   = array();
	$gezien = array();
	$deel_schoon = function ( $deel ) use ( &$gezien ) {
		$id = isset( $deel['id'] ) && is_string( $deel['id'] ) ? trim( wp_strip_all_tags( $deel['id'] ) ) : '';
		if ( '' === $id || false === strpos( $id, '>' ) || strlen( $id ) > 400 || isset( $gezien[ $id ] ) ) {
			return null;
		}
		$gezien[ $id ] = true;
		return array(
			'id'        => $id,
			'titel'     => isset( $deel['titel'] ) && is_string( $deel['titel'] ) ? mb_substr( sanitize_text_field( $deel['titel'] ), 0, 120 ) : '',
			'verborgen' => ! empty( $deel['verborgen'] ) && HLWR_MENU_VAST !== $id,
		);
	};
	foreach ( array_slice( is_array( $ruw ) ? $ruw : array(), 0, 300 ) as $deel ) {
		if ( ! is_array( $deel ) ) {
			continue;
		}
		if ( ! empty( $deel['lijn'] ) ) {
			$uit[] = array( 'lijn' => true );
			continue;
		}
		$top = $deel_schoon( $deel );
		if ( null === $top ) {
			continue;
		}
		$top['sub'] = array();
		foreach ( array_slice( isset( $deel['sub'] ) && is_array( $deel['sub'] ) ? $deel['sub'] : array(), 0, 300 ) as $kind ) {
			// Onder een hoofditem hoort enkel een "ouder>slug": een hoofditem van WordPress blijft in het hoofdmenu.
			if ( ! is_array( $kind ) || ! isset( $kind['id'] ) || ! is_string( $kind['id'] ) || 0 === strpos( $kind['id'], '>' ) ) {
				continue;
			}
			$kind = $deel_schoon( $kind );
			if ( null !== $kind ) {
				$top['sub'][] = $kind;
			}
		}
		$uit[] = $top;
	}
	return $uit;
}

/**
 * Zet de instelling van Admin Menu Editor (optie ws_menu_editor) om naar de lijst van deze plugin.
 * Eigen links van Admin Menu Editor en zijn rechten per rol gaan niet mee.
 *
 * @param mixed $ame Waarde van de optie ws_menu_editor.
 * @return array<int, array<string, mixed>>|null Null als er geen eigen menu ingesteld is.
 */
function hlwr_menu_uit_ame( $ame ) {
	$eigen = is_array( $ame ) && isset( $ame['custom_menu'] ) ? $ame['custom_menu'] : null;
	if ( is_string( $eigen ) ) {
		$eigen = json_decode( $eigen, true );
	}
	if ( ! is_array( $eigen ) || empty( $eigen['tree'] ) || ! is_array( $eigen['tree'] ) ) {
		return null;
	}
	// Een ingepakte instelling laat weg wat bij alle items gelijk is, en de plaats als die gelijk is aan de rangorde.
	$gedeeld = isset( $eigen['format']['common']['properties'] ) && is_array( $eigen['format']['common']['properties'] ) ? $eigen['format']['common']['properties'] : array();
	$lees    = function ( $lijst, $ouder ) use ( $gedeeld ) {
		$uit = array();
		$rang = 0;
		foreach ( (array) $lijst as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$item     = array_merge( $gedeeld, $item );
			$vlaggen  = isset( $item['f'] ) && is_string( $item['f'] ) ? $item['f'] : '';
			$standaard = isset( $item['defaults'] ) && is_array( $item['defaults'] ) ? $item['defaults'] : array();
			if ( isset( $item['position'] ) && is_numeric( $item['position'] ) ) {
				$plaats = (float) $item['position'];
			} elseif ( false !== strpos( $vlaggen, 'i' ) || ! isset( $standaard['position'] ) ) {
				$plaats = (float) $rang;
			} else {
				$plaats = (float) $standaard['position'];
			}
			$id = isset( $item['template_id'] ) && is_string( $item['template_id'] ) ? $item['template_id'] : '';
			if ( '' === $id && empty( $item['custom'] ) && isset( $standaard['file'] ) ) {
				$van = false !== strpos( $vlaggen, 'p' ) ? $ouder : ( isset( $standaard['parent'] ) ? $standaard['parent'] : '' );
				$id  = (string) $van . '>' . $standaard['file'];
			}
			$uit[] = array(
				'plaats' => $plaats,
				'rang'   => $rang,
				'lijn'   => ! empty( $item['separator'] ) || ! empty( $standaard['separator'] ),
				'eigen'  => ! empty( $item['custom'] ),
				'deel'   => array(
					'id'        => $id,
					'titel'     => isset( $item['menu_title'] ) && is_string( $item['menu_title'] ) ? wp_strip_all_tags( $item['menu_title'] ) : '',
					'verborgen' => ! empty( $item['hidden'] ),
				),
				'items'  => isset( $item['items'] ) && is_array( $item['items'] ) ? $item['items'] : array(),
			);
			++$rang;
		}
		usort( $uit, function ( $a, $b ) {
			return $a['plaats'] === $b['plaats'] ? $a['rang'] - $b['rang'] : ( $a['plaats'] < $b['plaats'] ? -1 : 1 );
		} );
		return $uit;
	};

	$menu = array();
	foreach ( $eigen['tree'] as $sleutel => $top ) {
		$eigen['tree'][ $sleutel ] = is_array( $top ) ? $top : array();
	}
	$i = 0;
	foreach ( $lees( $eigen['tree'], null ) as $top ) {
		if ( $top['lijn'] ) {
			if ( ! $top['deel']['verborgen'] ) {
				$menu[] = array( 'lijn' => true );
			}
			continue;
		}
		if ( $top['eigen'] || '' === $top['deel']['id'] ) {
			continue;
		}
		$deel        = $top['deel'];
		$deel['sub'] = array();
		// De sleutel van het hoofditem in de boom is de ouder van zijn items (voor de vlag "ouder is het hoofditem").
		$ouder = 0 === strpos( $deel['id'], '>' ) ? substr( $deel['id'], 1 ) : '';
		foreach ( $lees( $top['items'], $ouder ) as $kind ) {
			if ( ! $kind['lijn'] && ! $kind['eigen'] && '' !== $kind['deel']['id'] ) {
				$deel['sub'][] = $kind['deel'];
			}
		}
		$menu[] = $deel;
		++$i;
	}
	return $i ? hlwr_menu_schoon( $menu ) : null;
}

/*
 * Overname van Admin Menu Editor, ook terwijl die plugin nog actief is: bij het verwijderen wist ze haar instelling.
 * Zolang Admin Menu Editor actief is en hier nog niemand zelf iets bewaarde, volgt de overname elke wijziging daar.
 */
add_action( 'admin_init', function () {
	if ( ! hlwr_extra_gekozen( 'menu' ) ) {
		return;
	}
	$ame = get_option( 'ws_menu_editor' );
	if ( ! is_array( $ame ) || empty( $ame['custom_menu'] ) ) {
		return;
	}
	$huidig = get_option( 'hlwr_menu' );
	$merk   = md5( (string) maybe_serialize( $ame['custom_menu'] ) );
	if ( is_array( $huidig ) ) {
		$volgt = isset( $huidig['bron'] ) && 'ame' === $huidig['bron'] && '' !== hlwr_oude_plugin( 'menu' );
		if ( ! $volgt || ( isset( $huidig['merk'] ) && $huidig['merk'] === $merk ) ) {
			return;
		}
	}
	$menu = hlwr_menu_uit_ame( $ame );
	if ( null !== $menu ) {
		update_option( 'hlwr_menu', array( 'versie' => 1, 'bron' => 'ame', 'merk' => $merk, 'menu' => $menu ), false );
	}
} );

if ( ! hlwr_extra_aan( 'menu' ) ) {
	return;
}

/**
 * Is dit hoofditem een scheidingslijn?
 *
 * @param array $item Item uit $menu.
 * @return bool
 */
function hlwr_menu_is_lijn( $item ) {
	return isset( $item[4] ) && false !== strpos( (string) $item[4], 'wp-menu-separator' );
}

/**
 * De naam van een item zonder de teller erachter (het bolletje met het aantal updates of reacties).
 *
 * @param string $titel Titel zoals WordPress hem in het menu zet.
 * @return string
 */
function hlwr_menu_naam( $titel ) {
	$naam = trim( wp_strip_all_tags( (string) preg_replace( '/<span.*$/s', '', (string) $titel ) ) );
	return '' !== $naam ? $naam : trim( wp_strip_all_tags( (string) $titel ) );
}

/**
 * Het adres van een item, zoals WordPress het in het menu zou zetten. Nodig voor een item dat van menu verandert:
 * daar kan WordPress het adres niet meer zelf afleiden uit het menu waar het onder staat.
 *
 * @param string $slug  Slug van het item.
 * @param string $ouder Slug van het menu waar WordPress het zelf onder zet.
 * @return string
 */
function hlwr_menu_adres( $slug, $ouder ) {
	global $_parent_pages;
	if ( ! isset( $_parent_pages[ $slug ] ) ) {
		return $slug; // een pagina van WordPress zelf of een gewone link: de slug is het adres
	}
	// Een pagina van een plugin: onder een bestand van WordPress (options-general.php?page=…), anders admin.php?page=….
	if ( '' !== (string) $ouder && ! isset( $_parent_pages[ $ouder ] ) ) {
		return add_query_arg( 'page', $slug, $ouder );
	}
	return 'admin.php?page=' . $slug;
}

/**
 * Legt de instelling over het menu van WordPress en geeft de boom terug die het scherm toont en het menu volgt.
 *
 * @param array $menu    $menu van WordPress.
 * @param array $submenu $submenu van WordPress.
 * @param array $lijst   De bewaarde lijst (hlwr_menu_instelling()).
 * @return array<int, array<string, mixed>> Knopen: array( 'lijn' => true ) of array( 'id', 'item', 'titel',
 *                                          'verborgen', 'ouder', 'slug', 'sub' => knopen zonder sub ).
 */
function hlwr_menu_boom( array $menu, array $submenu, array $lijst ) {
	$tops = array();
	foreach ( $menu as $item ) {
		if ( is_array( $item ) && isset( $item[2] ) && ! hlwr_menu_is_lijn( $item ) ) {
			$tops[ (string) $item[2] ] = $item;
		}
	}
	$subs = array();
	foreach ( $submenu as $ouder => $items ) {
		if ( ! isset( $tops[ $ouder ] ) ) {
			continue;
		}
		foreach ( (array) $items as $item ) {
			if ( is_array( $item ) && isset( $item[2] ) ) {
				$subs[ $ouder . '>' . $item[2] ] = $item;
			}
		}
	}
	$knoop = function ( $id, $item, $deel ) {
		$stukken = explode( '>', $id, 2 );
		return array(
			'id'        => $id,
			'item'      => $item,
			'titel'     => isset( $deel['titel'] ) ? (string) $deel['titel'] : '',
			'verborgen' => ! empty( $deel['verborgen'] ) && HLWR_MENU_VAST !== $id,
			'ouder'     => $stukken[0],
			'slug'      => $stukken[1],
			'sub'       => array(),
		);
	};

	// Wat de instelling een plaats geeft; de rest valt terug op zijn eigen plek.
	$geplaatst = array();
	foreach ( $lijst as $deel ) {
		if ( isset( $deel['id'] ) && ( isset( $tops[ substr( $deel['id'], 1 ) ] ) && 0 === strpos( $deel['id'], '>' ) || isset( $subs[ $deel['id'] ] ) ) ) {
			$geplaatst[ $deel['id'] ] = true;
			foreach ( isset( $deel['sub'] ) ? (array) $deel['sub'] : array() as $kind ) {
				if ( isset( $kind['id'] ) && isset( $subs[ $kind['id'] ] ) ) {
					$geplaatst[ $kind['id'] ] = true;
				}
			}
		}
	}
	$eigen_items = function ( $slug ) use ( $submenu, $geplaatst, $knoop ) {
		$uit = array();
		foreach ( isset( $submenu[ $slug ] ) ? (array) $submenu[ $slug ] : array() as $item ) {
			if ( is_array( $item ) && isset( $item[2] ) && ! isset( $geplaatst[ $slug . '>' . $item[2] ] ) ) {
				$uit[] = $knoop( $slug . '>' . $item[2], $item, array() );
			}
		}
		return $uit;
	};

	$boom   = array();
	$gedaan = array();
	foreach ( $lijst as $deel ) {
		if ( ! empty( $deel['lijn'] ) ) {
			$boom[] = array( 'lijn' => true );
			continue;
		}
		$id = isset( $deel['id'] ) ? (string) $deel['id'] : '';
		if ( ! isset( $geplaatst[ $id ] ) || isset( $gedaan[ $id ] ) ) {
			continue; // staat nu niet in het menu (plugin uit, of de gebruiker heeft het recht niet)
		}
		$is_top = 0 === strpos( $id, '>' );
		$top    = $knoop( $id, $is_top ? $tops[ substr( $id, 1 ) ] : $subs[ $id ], $deel );
		$gedaan[ $id ] = true;
		foreach ( isset( $deel['sub'] ) ? (array) $deel['sub'] : array() as $kind ) {
			$kid = isset( $kind['id'] ) ? (string) $kind['id'] : '';
			if ( isset( $subs[ $kid ] ) && ! isset( $gedaan[ $kid ] ) ) {
				$top['sub'][]   = $knoop( $kid, $subs[ $kid ], $kind );
				$gedaan[ $kid ] = true;
			}
		}
		if ( $is_top ) {
			$top['sub'] = array_merge( $top['sub'], $eigen_items( $top['slug'] ) );
		}
		$boom[] = $top;
	}
	// Hoofditems zonder plaats: onderaan, in de volgorde van WordPress. Zonder instelling is dat het hele menu, en
	// blijven ook de scheidingslijnen van WordPress staan.
	foreach ( $menu as $item ) {
		if ( ! is_array( $item ) || ! isset( $item[2] ) ) {
			continue;
		}
		if ( hlwr_menu_is_lijn( $item ) ) {
			if ( ! $lijst ) {
				$boom[] = array( 'lijn' => true );
			}
			continue;
		}
		if ( ! isset( $geplaatst[ '>' . $item[2] ] ) ) {
			$top        = $knoop( '>' . $item[2], $item, array() );
			$top['sub'] = $eigen_items( (string) $item[2] );
			$boom[]     = $top;
		}
	}

	// Het menu waar WP Detox onder staat, blijft zichtbaar.
	foreach ( $boom as $i => $top ) {
		if ( ! empty( $top['verborgen'] ) && in_array( HLWR_MENU_VAST, array_column( $top['sub'], 'id' ), true ) ) {
			$boom[ $i ]['verborgen'] = false;
		}
	}
	return $boom;
}

/**
 * Maakt van de boom het $menu en $submenu die WordPress tekent.
 *
 * @param array $boom    Uitkomst van hlwr_menu_boom().
 * @param array $menu    $menu van WordPress (voor de iconen).
 * @param array $submenu $submenu van WordPress (wat niet onder een hoofditem hangt, blijft staan).
 * @return array{menu: array, submenu: array, verplaatst: array<string, array{top: string, slug: string}>}
 */
function hlwr_menu_bouw( array $boom, array $menu, array $submenu ) {
	$tops = array();
	foreach ( $menu as $item ) {
		if ( is_array( $item ) && isset( $item[2] ) && ! hlwr_menu_is_lijn( $item ) ) {
			$tops[ (string) $item[2] ] = $item;
		}
	}
	$met_titel = function ( $item, $titel ) {
		if ( '' !== $titel ) {
			$teller  = strpos( (string) $item[0], '<span' );
			$item[0] = esc_html( $titel ) . ( false !== $teller ? ' ' . substr( (string) $item[0], $teller ) : '' );
		}
		return $item;
	};

	$nieuw      = array();
	$onder      = array();
	$verplaatst = array();
	$bezet      = array();
	$lijnen     = 0;
	foreach ( $boom as $top ) {
		if ( ! empty( $top['lijn'] ) ) {
			$laatste = end( $nieuw );
			if ( $nieuw && ! hlwr_menu_is_lijn( $laatste ) ) { // geen lijn bovenaan en geen twee na elkaar
				$nieuw[] = array( '', 'read', 'separator-hlwr-' . ( ++$lijnen ), '', 'wp-menu-separator' );
			}
			continue;
		}
		if ( $top['verborgen'] ) {
			continue;
		}
		$is_top = '' === $top['ouder'];
		if ( $is_top ) {
			$item     = $top['item'];
			$top_slug = $top['slug'];
			$item[4]  = trim( str_replace( array( 'menu-top-first', 'menu-top-last' ), '', isset( $item[4] ) ? (string) $item[4] : 'menu-top' ) );
		} else {
			// Een item dat naar het hoofdmenu verplaatst is: een nieuw hoofditem met het adres van de pagina en het
			// icoon van het menu waar het vandaan komt.
			$top_slug = hlwr_menu_adres( $top['slug'], $top['ouder'] );
			$bron     = $top['item'];
			$item     = array( $bron[0], $bron[1], $top_slug, isset( $bron[3] ) ? $bron[3] : '', 'menu-top', 'hlwr-menu-' . substr( md5( $top['id'] ), 0, 8 ), isset( $tops[ $top['ouder'] ][6] ) ? $tops[ $top['ouder'] ][6] : 'dashicons-admin-generic' );
		}
		if ( isset( $bezet[ $top_slug ] ) || ( ! $is_top && isset( $tops[ $top_slug ] ) ) ) {
			continue; // twee hoofditems met hetzelfde adres kan WordPress niet uit elkaar houden
		}
		$bezet[ $top_slug ] = true;

		$kinderen = array();
		foreach ( $top['sub'] as $kind ) {
			if ( $kind['verborgen'] ) {
				continue;
			}
			$k_item = $kind['item'];
			if ( ! $is_top || $kind['ouder'] !== $top_slug ) {
				$k_item[2]                 = hlwr_menu_adres( $kind['slug'], $kind['ouder'] );
				$verplaatst[ $kind['id'] ] = array( 'top' => $top_slug, 'slug' => $k_item[2] );
			}
			$kinderen[] = $met_titel( $k_item, $kind['titel'] );
		}
		$item = $met_titel( $item, $top['titel'] );
		if ( ! $is_top ) {
			$verplaatst[ $top['id'] ] = array( 'top' => $top_slug, 'slug' => $top_slug );
			if ( $kinderen ) {
				// WordPress linkt een hoofditem met items eronder naar het eerste item: de pagina zelf komt dus bovenaan.
				array_unshift( $kinderen, array( $item[0], $item[1], $top_slug, $item[3] ) );
			}
		}
		$nieuw[] = $item;
		if ( $kinderen ) {
			$onder[ $top_slug ] = $kinderen;
		}
	}
	while ( $nieuw && hlwr_menu_is_lijn( end( $nieuw ) ) ) {
		array_pop( $nieuw );
	}

	// De klassen menu-top-first en menu-top-last horen bij het eerste en laatste item van elk blok tussen twee lijnen.
	$aantal = count( $nieuw );
	foreach ( $nieuw as $i => $item ) {
		if ( hlwr_menu_is_lijn( $item ) ) {
			continue;
		}
		if ( 0 === $i || hlwr_menu_is_lijn( $nieuw[ $i - 1 ] ) ) {
			$nieuw[ $i ][4] .= ' menu-top-first';
		}
		if ( $i === $aantal - 1 || hlwr_menu_is_lijn( $nieuw[ $i + 1 ] ) ) {
			$nieuw[ $i ][4] .= ' menu-top-last';
		}
	}
	foreach ( $submenu as $ouder => $items ) {
		if ( ! isset( $tops[ $ouder ] ) && ! isset( $onder[ $ouder ] ) ) {
			$onder[ $ouder ] = $items; // pagina's zonder hoofditem (verborgen pagina's van plugins)
		}
	}
	return array( 'menu' => $nieuw, 'submenu' => $onder, 'verplaatst' => $verplaatst );
}

/*
 * Net voor WordPress het menu tekent. Op dit punt zijn de rechten nagekeken en weet WordPress welke pagina open staat;
 * enkel het tekenen gebruikt $menu en $submenu nog. De filter loopt één keer per pagina.
 */
add_filter( 'submenu_file', function ( $submenu_file ) {
	global $menu, $submenu, $parent_file, $plugin_page, $pagenow, $typenow, $_wp_real_parent_file;
	static $klaar = false;
	if ( $klaar || ! is_array( $menu ) || is_network_admin() || is_user_admin() ) {
		return $submenu_file;
	}
	$klaar = true;
	$onder = is_array( $submenu ) ? $submenu : array();
	// Het menu van WordPress zelf, voor het scherm Menu aanpassen.
	$GLOBALS['hlwr_menu_origineel'] = array( 'menu' => $menu, 'submenu' => $onder );

	$lijst = hlwr_menu_instelling();
	if ( ! $lijst ) {
		return $submenu_file;
	}
	$uit = hlwr_menu_bouw( hlwr_menu_boom( $menu, $onder, $lijst ), $menu, $onder );
	if ( ! $uit['menu'] ) {
		return $submenu_file; // nooit een leeg menu tonen
	}

	// Staat de open pagina op een verplaatst item, dan wijst de plugin WordPress het nieuwe menu aan om te markeren.
	foreach ( $uit['verplaatst'] as $id => $doel ) {
		list( $ouder, $slug ) = explode( '>', $id, 2 );
		if ( (string) $parent_file !== $ouder ) {
			continue;
		}
		if ( isset( $submenu_file ) ) {
			$open = $submenu_file === $slug;
		} elseif ( isset( $plugin_page ) ) {
			$open = $plugin_page === $slug;
		} else {
			$open = $pagenow === $slug || ( ! empty( $typenow ) && "$pagenow?post_type=$typenow" === $slug );
		}
		if ( $open ) {
			$parent_file  = $doel['top'];
			$submenu_file = $doel['slug'];
			// Meteen hierna zoekt WordPress de open pagina nog eens op in het menu (get_admin_page_parent()) en zou
			// het oude menu opnieuw aanwijzen: voor deze ene pagina wijst elk menu naar het nieuwe.
			foreach ( array_merge( array_keys( $uit['submenu'] ), array_column( $uit['menu'], 2 ) ) as $sleutel ) {
				$_wp_real_parent_file[ $sleutel ] = $doel['top'];
			}
			// WordPress markeert ook het hoofdmenu waarvan de slug gelijk is aan het geopende bestand ($self, in
			// menu-header.php): voor een pagina die bij Instellingen vandaan komt, zou Instellingen mee oplichten.
			$GLOBALS['self'] = $doel['top'];
			break;
		}
	}

	$menu    = $uit['menu'];
	$submenu = $uit['submenu'];
	return $submenu_file;
}, PHP_INT_MAX );

// Bewaren en terugzetten vanop het scherm Menu aanpassen.
add_action( 'admin_post_hlwr_menu', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Je mag het menu niet aanpassen.', 'Menu aanpassen', array( 'response' => 403 ) );
	}
	check_admin_referer( 'hlwr_menu' );
	$terug = admin_url( 'options-general.php?page=' . HLWR_PAGINA . '&scherm=menu' );
	if ( isset( $_POST['hlwr_menu_herstel'] ) ) {
		// Een lege lijst, geen gewiste optie: anders zou de overname uit Admin Menu Editor opnieuw lopen.
		update_option( 'hlwr_menu', array( 'versie' => 1, 'bron' => 'hand', 'menu' => array() ), false );
		wp_safe_redirect( add_query_arg( 'hlwr_melding', 'hersteld', $terug ) );
		exit;
	}
	$ruw = isset( $_POST['hlwr_menu_json'] ) ? json_decode( (string) wp_unslash( $_POST['hlwr_menu_json'] ), true ) : null;
	if ( ! is_array( $ruw ) ) {
		wp_safe_redirect( add_query_arg( 'hlwr_melding', 'fout', $terug ) );
		exit;
	}
	update_option( 'hlwr_menu', array( 'versie' => 1, 'bron' => 'hand', 'menu' => hlwr_menu_schoon( $ruw ) ), false );
	wp_safe_redirect( add_query_arg( 'hlwr_melding', 'bewaard', $terug ) );
	exit;
} );

add_action( 'admin_enqueue_scripts', function ( $haak ) {
	if ( 'settings_page_' . HLWR_PAGINA === $haak && isset( $_GET['scherm'] ) && 'menu' === $_GET['scherm'] ) {
		wp_enqueue_script( 'hlwr-menu', HLWR_URL . 'assets/menu.js', array( 'jquery', 'jquery-ui-sortable' ), HLWR_VERSION, true );
	}
} );

/**
 * Eén rij van het scherm Menu aanpassen.
 *
 * @param array $knoop Knoop uit hlwr_menu_boom().
 * @return void
 */
function hlwr_menu_rij( $knoop ) {
	if ( ! empty( $knoop['lijn'] ) ) {
		echo '<li class="hlwr-mi hlwr-lijn"><div class="hlwr-mi-rij"><span class="hlwr-greep dashicons dashicons-menu" aria-hidden="true"></span><span class="hlwr-mi-naam">Scheidingslijn</span><span class="hlwr-mi-knoppen"><button type="button" class="button-link hlwr-op" aria-label="Scheidingslijn omhoog"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button><button type="button" class="button-link hlwr-neer" aria-label="Scheidingslijn omlaag"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button><button type="button" class="button-link hlwr-weg" aria-label="Scheidingslijn verwijderen"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button></span></div></li>';
		return;
	}
	$naam  = hlwr_menu_naam( $knoop['item'][0] );
	$vast  = HLWR_MENU_VAST === $knoop['id'];
	$is_top = '' === $knoop['ouder'];
	$icoon = $is_top && isset( $knoop['item'][6] ) && 0 === strpos( (string) $knoop['item'][6], 'dashicons-' ) ? (string) $knoop['item'][6] : ( $is_top ? 'dashicons-admin-generic' : '' );
	printf(
		'<li class="hlwr-mi%1$s" data-id="%2$s"%3$s><div class="hlwr-mi-rij"><span class="hlwr-greep dashicons dashicons-menu" aria-hidden="true"></span><button type="button" class="button-link hlwr-klap" aria-expanded="false" aria-label="%12$s"><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>%4$s<span class="hlwr-mi-naam">%5$s <span class="hlwr-mi-aantal">%13$s</span></span><input type="text" class="hlwr-mi-titel" value="%6$s" placeholder="Eigen naam" aria-label="%7$s" maxlength="120"><label class="hlwr-mi-verbergen"><input type="checkbox" class="hlwr-mi-verberg"%8$s%9$s> Verbergen</label><span class="hlwr-mi-knoppen"><button type="button" class="button-link hlwr-op" aria-label="%10$s"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button><button type="button" class="button-link hlwr-neer" aria-label="%11$s"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button></span></div><ul class="hlwr-menu-sub">',
		( $knoop['verborgen'] ? ' is-verborgen' : '' ) . ' is-dicht' . ( $knoop['sub'] ? ' heeft-items' : '' ),
		esc_attr( $knoop['id'] ),
		$is_top ? ' data-top="1"' : '',
		$icoon ? '<span class="hlwr-mi-icoon dashicons ' . esc_attr( $icoon ) . '" aria-hidden="true"></span>' : '',
		esc_html( $naam ),
		esc_attr( $knoop['titel'] ),
		esc_attr( sprintf( 'Eigen naam voor %s', $naam ) ),
		checked( $knoop['verborgen'], true, false ),
		$vast ? ' disabled title="Dit item blijft altijd zichtbaar"' : '',
		esc_attr( sprintf( '%s omhoog', $naam ) ),
		esc_attr( sprintf( '%s omlaag', $naam ) ),
		esc_attr( sprintf( 'Items onder %s tonen of verbergen', $naam ) ),
		$knoop['sub'] ? '(' . count( $knoop['sub'] ) . ')' : ''
	);
	foreach ( $knoop['sub'] as $kind ) {
		hlwr_menu_rij( $kind );
	}
	echo '</ul></li>';
}

/**
 * Het scherm Instellingen › WP Detox › Menu aanpassen.
 *
 * @return void
 */
function hlwr_menu_scherm() {
	$origineel = isset( $GLOBALS['hlwr_menu_origineel'] ) ? $GLOBALS['hlwr_menu_origineel'] : array( 'menu' => array(), 'submenu' => array() );
	$boom      = hlwr_menu_boom( $origineel['menu'], $origineel['submenu'], hlwr_menu_instelling() );
	$instelling = get_option( 'hlwr_menu' );
	$melding   = isset( $_GET['hlwr_melding'] ) ? sanitize_key( wp_unslash( $_GET['hlwr_melding'] ) ) : '';
	$meldingen = array(
		'bewaard'  => array( 'success', 'Het menu is bewaard.' ),
		'hersteld' => array( 'success', 'Het menu staat terug zoals WordPress het opbouwt.' ),
		'fout'     => array( 'error', 'Het menu kon niet bewaard worden. Probeer opnieuw.' ),
	);
	?>
	<div class="wrap hlwr hlwr-menuscherm">
		<div class="hlwr-kop">
			<h1>Menu aanpassen</h1>
			<a class="hlwr-versie" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . HLWR_PAGINA . '&tab=extras' ) ); ?>">&larr; Terug naar WP Detox</a>
		</div>
		<hr class="wp-header-end">
		<?php if ( isset( $meldingen[ $melding ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $meldingen[ $melding ][0] ); ?> is-dismissible"><p><?php echo esc_html( $meldingen[ $melding ][1] ); ?></p></div>
		<?php endif; ?>
		<?php if ( is_array( $instelling ) && isset( $instelling['bron'] ) && 'ame' === $instelling['bron'] && ! empty( $instelling['menu'] ) ) : ?>
			<div class="notice notice-info"><p>Dit menu is overgenomen uit Admin Menu Editor. Eigen links en rechten per rol uit die plugin gaan niet mee.</p></div>
		<?php endif; ?>
		<p class="hlwr-intro">Sleep een item aan de greep om de volgorde te wijzigen. De items onder een hoofdmenu staan dichtgeklapt: klap ze open met het pijltje. Een item uit een menu kan je naar een ander menu slepen (klap dat menu eerst open) of naar het hoofdmenu; een hoofdmenu van WordPress blijft een hoofdmenu. Een verborgen item is enkel uit het menu weg: de pagina zelf blijft bestaan. De wijziging geldt voor alle gebruikers.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="hlwr-menu-formulier">
			<input type="hidden" name="action" value="hlwr_menu">
			<input type="hidden" name="hlwr_menu_json" id="hlwr-menu-json" value="">
			<?php wp_nonce_field( 'hlwr_menu' ); ?>
			<p class="hlwr-klapknoppen"><button type="button" class="button-link" id="hlwr-menu-open">Alles openklappen</button> <span aria-hidden="true">|</span> <button type="button" class="button-link" id="hlwr-menu-dicht">Alles dichtklappen</button></p>
			<noscript><style>.hlwr-mi.is-dicht > .hlwr-menu-sub { display: block !important; }</style></noscript>
			<ul id="hlwr-menu" class="hlwr-menu-top">
				<?php
				foreach ( $boom as $knoop ) {
					hlwr_menu_rij( $knoop );
				}
				?>
			</ul>
			<p><button type="button" class="button" id="hlwr-menu-lijn">Scheidingslijn toevoegen</button></p>
			<p class="submit">
				<?php submit_button( 'Menu opslaan', 'primary', 'hlwr_menu_bewaar', false ); ?>
				<?php submit_button( 'Terug naar standaard', 'secondary', 'hlwr_menu_herstel', false, array( 'id' => 'hlwr-menu-herstel' ) ); ?>
			</p>
		</form>
		<p class="hlwr-voet">Een plugin die later bijkomt, verschijnt vanzelf: een hoofdmenu onderaan, een item achteraan in zijn eigen menu.</p>
	</div>
	<style>
		.hlwr-menuscherm { max-width: 760px; }
		.hlwr-menu-top, .hlwr-menu-sub { margin: 0; padding: 0; list-style: none; }
		.hlwr-mi { margin: 0 0 6px; }
		.hlwr-mi-rij { display: flex; align-items: center; gap: 10px; padding: 6px 10px; background: #fff; border: 1px solid var(--hlwr-rand); border-radius: 4px; }
		.hlwr-greep { flex: none; color: #8c8f94; cursor: grab; }
		/* In- en uitklappen (sinds 1.8.2): standaard dicht, zodat een hoofdmenu verslepen niet over lange lijsten moet. Een
		   leeg menu blijft een plek om een item in te laten vallen. */
		.hlwr-klapknoppen { margin: 0 0 10px; }
		.hlwr-menuscherm .hlwr-klap { flex: none; width: 20px; height: 20px; padding: 0; color: #50575e; text-decoration: none; visibility: hidden; }
		.hlwr-menuscherm .hlwr-menu-top > .hlwr-mi.heeft-items > .hlwr-mi-rij > .hlwr-klap { visibility: visible; }
		.hlwr-menu-sub .hlwr-klap { display: none; }
		.hlwr-klap .dashicons { transition: transform .12s; }
		.hlwr-mi:not(.is-dicht) > .hlwr-mi-rij > .hlwr-klap .dashicons { transform: rotate(90deg); }
		.hlwr-klap:hover, .hlwr-klap:focus { color: var(--hlwr-accent); }
		.hlwr-mi.is-dicht > .hlwr-menu-sub:not(:empty) { display: none; }
		.hlwr-menu-top > .hlwr-mi.is-dicht > .hlwr-menu-sub:not(:empty) { margin: 0; }
		.hlwr-mi-aantal { font-weight: 400; color: #646970; }
		.hlwr-menu-sub .hlwr-mi-aantal { display: none; }
		@media (prefers-reduced-motion: reduce) { .hlwr-klap .dashicons { transition: none; } }
		.hlwr-mi-icoon { flex: none; color: #50575e; }
		.hlwr-menu-top > .hlwr-mi:not(.hlwr-lijn) > .hlwr-mi-rij > .hlwr-klap + .hlwr-mi-naam { padding-left: 30px; } /* een item dat naar het hoofdmenu verhuisde, heeft geen eigen icoon */
		.hlwr-mi-naam { flex: 1 1 140px; min-width: 0; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.hlwr-menu-sub .hlwr-mi-naam { font-weight: 400; }
		.hlwr-mi-titel { flex: 1 1 160px; min-width: 0; }
		.hlwr-mi-verbergen { flex: none; white-space: nowrap; }
		.hlwr-mi-knoppen { flex: none; display: inline-flex; gap: 2px; }
		.hlwr-mi-knoppen .button-link { color: #50575e; text-decoration: none; padding: 2px; border-radius: 2px; }
		.hlwr-mi-knoppen .button-link:hover { color: var(--hlwr-accent); }
		.hlwr-mi.is-verborgen > .hlwr-mi-rij { background: #f6f7f7; }
		.hlwr-mi.is-verborgen > .hlwr-mi-rij .hlwr-mi-naam { color: #8c8f94; text-decoration: line-through; }
		.hlwr-menu-top > .hlwr-mi > .hlwr-menu-sub { margin: 6px 0 12px 34px; min-height: 10px; padding-bottom: 2px; }
		.hlwr-menu-top > .hlwr-mi > .hlwr-menu-sub:empty { min-height: 0; margin-bottom: 0; }
		.hlwr-sleept .hlwr-menu-top > .hlwr-mi > .hlwr-menu-sub:empty { min-height: 30px; margin-bottom: 12px; border: 1px dashed #c3c4c7; border-radius: 4px; }
		.hlwr-menu-sub .hlwr-menu-sub { display: none; }
		.hlwr-lijn .hlwr-mi-rij { background: #f6f7f7; border-style: dashed; }
		.hlwr-lijn .hlwr-mi-naam { font-weight: 400; color: #646970; }
		.hlwr-mi-plek { height: 40px; margin: 0 0 6px; border: 2px dashed #72aee6; border-radius: 4px; background: #f0f6fc; list-style: none; }
		.hlwr-mi.ui-sortable-helper > .hlwr-mi-rij { box-shadow: 0 2px 10px rgba(0, 0, 0, .18); }
		@media (max-width: 782px) { .hlwr-mi-rij { flex-wrap: wrap; } .hlwr-mi-naam { flex-basis: 60%; } .hlwr-mi-titel { flex-basis: 100%; order: 5; } }
	</style>
	<?php
}
