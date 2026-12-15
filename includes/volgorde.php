<?php
/**
 * Volgorde slepen (sinds 1.8.0, in plaats van de plugin Simple Custom Post Order).
 *
 * In elk lijstscherm van inhoud sleep je de rijen aan de greep in de eerste kolom in de volgorde die je wil: berichten, pagina's en eigen berichttypes
 * (hlwr_inhoudstypes()), en categorieën, tags en eigen taxonomieën (hlwr_inhoudstaxonomieen()). Er valt niets te
 * kiezen: de extra staat aan voor alles.
 *
 * Opslag, dezelfde als Simple Custom Post Order, zodat een bestaande volgorde blijft:
 * - items: de kolom menu_order van wp_posts;
 * - termen: de kolom term_order van wp_terms. WordPress heeft die kolom niet zelf; ze komt er bij de eerste keer bij.
 *
 * Een lijst volgt de gesleepte volgorde pas vanaf de eerste keer dat iemand erin sleept (optie hlwr_volgorde): tot dan
 * blijft alles zoals WordPress het sorteert, zodat berichten niet ineens van datum naar een toevallige oude volgorde
 * springen. De types en taxonomieën die in Simple Custom Post Order aangevinkt stonden, tellen als al gesleept.
 *
 * Vanaf dan volgt ook de voorkant: een query zonder eigen sortering krijgt de gesleepte volgorde, een nieuw item komt
 * bovenaan, en de links vorige/volgende volgen de lijst. Wie voor één query de gewone sortering wil, geeft
 * 'hlwr_geen_volgorde' => true mee.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wat al gesleept is: array( 'types' => string[], 'taxonomieen' => string[], 'kolom' => bool ). Kolom zegt of
 * wp_terms.term_order bestaat.
 *
 * @return array{types: string[], taxonomieen: string[], kolom: bool}
 */
function hlwr_volgorde_stand() {
	$stand = get_option( 'hlwr_volgorde', array() );
	$stand = is_array( $stand ) ? $stand : array();
	return array(
		'types'       => isset( $stand['types'] ) ? array_values( array_filter( (array) $stand['types'], 'is_string' ) ) : array(),
		'taxonomieen' => isset( $stand['taxonomieen'] ) ? array_values( array_filter( (array) $stand['taxonomieen'], 'is_string' ) ) : array(),
		'kolom'       => ! empty( $stand['kolom'] ),
	);
}

/**
 * Bestaat de kolom term_order in wp_terms?
 *
 * @return bool
 */
function hlwr_volgorde_kolom_bestaat() {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$wpdb->terms} LIKE %s", 'term_order' ) );
}

/*
 * Overname van Simple Custom Post Order, ook terwijl die plugin nog actief is: bij het verwijderen wist ze haar
 * instellingen, en zonder de vlag scporder_term_order_owner = foreign ook de kolom term_order, en dus de volgorde van
 * alle termen. Loopt bij elk bezoek aan wp-admin, maar schrijft enkel als er iets verandert.
 */
add_action( 'admin_init', function () {
	$scpo = get_option( 'scporder_options' );
	if ( ! is_array( $scpo ) && ! get_option( 'scporder_install' ) ) {
		return;
	}
	if ( 'foreign' !== get_option( 'scporder_term_order_owner' ) ) {
		update_option( 'scporder_term_order_owner', 'foreign', false );
	}
	$stand = hlwr_volgorde_stand();
	$nieuw = $stand;
	if ( is_array( $scpo ) ) {
		$nieuw['types']       = array_values( array_unique( array_merge( $stand['types'], array_filter( isset( $scpo['objects'] ) ? (array) $scpo['objects'] : array(), 'is_string' ) ) ) );
		$nieuw['taxonomieen'] = array_values( array_unique( array_merge( $stand['taxonomieen'], array_filter( isset( $scpo['tags'] ) ? (array) $scpo['tags'] : array(), 'is_string' ) ) ) );
	}
	if ( $nieuw['taxonomieen'] && ! $nieuw['kolom'] ) {
		$nieuw['kolom'] = hlwr_volgorde_kolom_bestaat();
		if ( ! $nieuw['kolom'] ) {
			$nieuw['taxonomieen'] = array(); // zonder kolom is er geen volgorde om over te nemen
		}
	}
	if ( $nieuw !== $stand ) {
		update_option( 'hlwr_volgorde', $nieuw, true );
	}
} );

if ( ! hlwr_extra_aan( 'volgorde' ) ) {
	return;
}

/*
 * Tweede slot op de deur: verdwijnt de kolom term_order toch (een andere plugin, een teruggezette database), dan zou
 * elke query op een gesleepte taxonomie mislukken. Twee keer per dag nakijken en zo nodig het sorteren van termen stilleggen.
 */
add_action( 'admin_init', function () {
	$stand = hlwr_volgorde_stand();
	if ( ! $stand['kolom'] || get_transient( 'hlwr_volgorde_kolom_ok' ) ) {
		return;
	}
	if ( hlwr_volgorde_kolom_bestaat() ) {
		set_transient( 'hlwr_volgorde_kolom_ok', 1, 12 * HOUR_IN_SECONDS );
		return;
	}
	$stand['kolom']       = false;
	$stand['taxonomieen'] = array();
	update_option( 'hlwr_volgorde', $stand, true );
} );

/**
 * De sortering van een gesleept berichttype. Bij gelijke stand: pagina's op titel (zoals WordPress pagina's toont),
 * al de rest nieuwste eerst, zodat een nieuw item (stand 0) bovenaan komt.
 *
 * @param string $type Berichttype.
 * @return array<string, string>
 */
function hlwr_volgorde_orderby( $type ) {
	return is_post_type_hierarchical( $type )
		? array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' )
		: array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' );
}

// Items: een query zonder eigen sortering volgt de gesleepte volgorde. Zelfde regels als Simple Custom Post Order, zodat
// een thema dat daarop rekende hetzelfde blijft tonen.
add_action( 'pre_get_posts', function ( $query ) {
	if ( ! $query instanceof WP_Query || $query->get( 'hlwr_geen_volgorde' ) || $query->get( 'scpo_ignore_custom_order' ) ) {
		return;
	}
	$types = hlwr_volgorde_stand()['types'];
	if ( ! $types ) {
		return;
	}
	$type = isset( $query->query['post_type'] ) ? $query->query['post_type'] : '';

	// In wp-admin: enkel de lijst zelf, en niet bij zoeken of bij een klik op een kolomkop.
	if ( is_admin() && ! wp_doing_ajax() ) {
		if ( is_string( $type ) && in_array( $type, $types, true ) && ! isset( $_GET['orderby'] ) && '' === (string) $query->get( 's' ) && ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', hlwr_volgorde_orderby( $type ) );
		}
		return;
	}

	if ( $query->is_search() || $query->is_feed() ) {
		return;
	}
	if ( '' === $type || null === $type ) {
		$type = 'post'; // een query zonder berichttype vraagt berichten
	}
	if ( ! is_string( $type ) || ! in_array( $type, $types, true ) ) {
		return;
	}

	$orderby = $query->get( 'orderby' );
	if ( isset( $query->query['suppress_filters'] ) ) {
		// get_posts() geeft altijd orderby=date en order=DESC mee: niet te onderscheiden van "niets gevraagd".
		if ( 'date' === $orderby ) {
			$query->set( 'orderby', hlwr_volgorde_orderby( $type ) );
			return;
		}
		$op_datum = is_string( $orderby ) && in_array( strtolower( $orderby ), array( 'post_date', 'modified', 'post_modified' ), true );
		if ( ! $op_datum && 'DESC' === strtoupper( (string) $query->get( 'order' ) ) ) {
			$query->set( 'order', 'ASC' );
		}
		return;
	}
	if ( ! $orderby ) {
		$query->set( 'orderby', hlwr_volgorde_orderby( $type ) );
	}
	if ( ! $query->get( 'order' ) ) {
		$query->set( 'order', 'ASC' );
	}
} );

// Vorige en volgende: het item erboven en eronder in de gesleepte lijst, in plaats van ouder en nieuwer.
foreach ( array( 'previous' => true, 'next' => false ) as $hlwr_richting => $hlwr_erboven ) {
	add_filter( "get_{$hlwr_richting}_post_where", function ( $where, $in_same_term = false, $excluded_terms = '', $taxonomy = '', $post = null ) use ( $hlwr_erboven ) {
		$post = $post instanceof WP_Post ? $post : get_post();
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, hlwr_volgorde_stand()['types'], true ) ) {
			return $where;
		}
		$teken     = $hlwr_erboven ? '<' : '>';
		$voorwaarde = sprintf( '(p.menu_order %1$s %2$d OR (p.menu_order = %2$d AND p.ID %1$s %3$d))', $teken, (int) $post->menu_order, (int) $post->ID );
		$where      = preg_replace( "/\s+OR\s+\(\s*p\.post_date = '[^']*'\s+AND\s+p\.ID [<>] \d+\s*\)/i", '', (string) $where );
		return (string) preg_replace( "/p\.post_date [<>] '[^']*'/i", $voorwaarde, (string) $where, 1 );
	}, 10, 5 );
	add_filter( "get_{$hlwr_richting}_post_sort", function ( $sort, $post = null ) use ( $hlwr_erboven ) {
		$post = $post instanceof WP_Post ? $post : get_post();
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, hlwr_volgorde_stand()['types'], true ) ) {
			return $sort;
		}
		$kant = $hlwr_erboven ? 'DESC' : 'ASC';
		return "ORDER BY p.menu_order $kant, p.ID $kant LIMIT 1";
	}, 10, 2 );
}
unset( $hlwr_richting, $hlwr_erboven );

// Termen: een gesleepte taxonomie komt in die volgorde uit elke query die op naam, id of slug sorteert (de gewone gevallen).
add_filter( 'get_terms_orderby', function ( $orderby, $args = array(), $taxonomieen = null ) {
	$stand = hlwr_volgorde_stand();
	if ( ! $stand['kolom'] || ! $stand['taxonomieen'] || ! is_array( $args ) || ! isset( $args['taxonomy'] ) ) {
		return $orderby;
	}
	if ( is_admin() && ! wp_doing_ajax() && isset( $_GET['orderby'] ) ) {
		return $orderby; // een klik op een kolomkop in wp-admin
	}
	$gevraagd = isset( $args['orderby'] ) ? $args['orderby'] : '';
	if ( ! is_string( $gevraagd ) || ! in_array( strtolower( trim( $gevraagd ) ), array( '', 'name', 'id', 'term_id', 'slug', 'term_group', 'description', 'term_order', 'menu_order' ), true ) ) {
		return $orderby;
	}
	if ( ! array_intersect( array_map( 'strval', (array) $args['taxonomy'] ), $stand['taxonomieen'] ) ) {
		return $orderby;
	}
	$orderby = (string) $orderby;
	return '' !== $orderby ? 't.term_order, ' . $orderby : 't.term_order';
}, 10, 3 );

// De termen van één bericht (get_the_terms) komen uit een cache die de volgorde van toen bewaart: hier opnieuw sorteren.
add_filter( 'get_the_terms', function ( $termen ) {
	if ( ! is_array( $termen ) || count( $termen ) < 2 ) {
		return $termen;
	}
	$stand = hlwr_volgorde_stand();
	$eerste = reset( $termen );
	if ( ! $stand['kolom'] || ! $eerste instanceof WP_Term || ! in_array( $eerste->taxonomy, $stand['taxonomieen'], true ) ) {
		return $termen;
	}
	usort( $termen, function ( $a, $b ) {
		$va = isset( $a->term_order ) ? (int) $a->term_order : 0;
		$vb = isset( $b->term_order ) ? (int) $b->term_order : 0;
		return $va === $vb ? strcasecmp( $a->name, $b->name ) : ( $va < $vb ? -1 : 1 );
	} );
	return $termen;
} );

/**
 * Schrijft een reeks standen in één of enkele queries.
 *
 * @param string          $tabel   Tabel (wp_posts of wp_terms).
 * @param string          $sleutel Kolom met het ID.
 * @param string          $kolom   Kolom met de stand.
 * @param array<int, int> $standen ID => stand.
 * @return void
 */
function hlwr_volgorde_schrijf( $tabel, $sleutel, $kolom, array $standen ) {
	global $wpdb;
	foreach ( array_chunk( $standen, 200, true ) as $deel ) {
		$gevallen = '';
		foreach ( $deel as $id => $stand ) {
			$gevallen .= sprintf( ' WHEN %d THEN %d', $id, $stand );
		}
		$wpdb->query( "UPDATE {$tabel} SET {$kolom} = CASE {$sleutel}{$gevallen} END WHERE {$sleutel} IN (" . implode( ',', array_map( 'intval', array_keys( $deel ) ) ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL -- enkel eigen tabel- en kolomnamen en gehele getallen
	}
}

/**
 * Bewaart de volgorde van de gesleepte items.
 *
 * De rijen op het scherm ruilen onderling van stand: de standen die ze samen hadden, worden in de nieuwe volgorde
 * opnieuw uitgedeeld. Zo blijven de items op andere pagina's van de lijst waar ze stonden. Dat kan enkel als elk item
 * een eigen stand heeft; is dat niet zo (de eerste keer, of na nieuwe items op stand 0), dan krijgt eerst het hele
 * type een doorlopende nummering in de volgorde die het scherm toonde.
 *
 * @param string $type Berichttype.
 * @param int[]  $ids  ID's in de nieuwe volgorde.
 * @return true|WP_Error
 */
function hlwr_volgorde_bewaar_items( $type, array $ids ) {
	global $wpdb;
	$soort = get_post_type_object( $type );
	if ( ! $soort || ! in_array( $type, hlwr_inhoudstypes(), true ) ) {
		return new WP_Error( 'hlwr_type', 'Dit berichttype kan niet gesleept worden.' );
	}
	if ( ! current_user_can( $soort->cap->edit_others_posts ) ) {
		return new WP_Error( 'hlwr_recht', 'Je mag de volgorde van deze lijst niet wijzigen.' );
	}
	$in    = implode( ',', array_map( 'intval', $ids ) );
	$juist = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND ID IN ($in)", $type ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( $juist !== count( $ids ) ) {
		return new WP_Error( 'hlwr_ids', 'De lijst is intussen veranderd. Herlaad de pagina en probeer opnieuw.' );
	}

	$stand  = hlwr_volgorde_stand();
	$eerste = ! in_array( $type, $stand['types'], true );
	$telling = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS aantal, COUNT(DISTINCT menu_order) AS uniek FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit')", $type ) );
	if ( $eerste || ! $telling || (int) $telling->aantal !== (int) $telling->uniek ) {
		if ( is_post_type_hierarchical( $type ) ) {
			$sortering = 'menu_order ASC, post_title ASC, ID ASC';
		} else {
			$sortering = $eerste ? 'post_date DESC, ID DESC' : 'menu_order ASC, post_date DESC, ID DESC';
		}
		$alle = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY $sortering", $type ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$alle = array_map( 'intval', $alle );
		if ( $alle ) {
			hlwr_volgorde_schrijf( $wpdb->posts, 'ID', 'menu_order', array_combine( $alle, range( 1, count( $alle ) ) ) );
			if ( function_exists( 'wp_cache_delete_multiple' ) ) {
				wp_cache_delete_multiple( $alle, 'posts' );
			}
		}
	}

	$nu = $wpdb->get_results( "SELECT ID, menu_order FROM {$wpdb->posts} WHERE ID IN ($in)", OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL
	$standen = array();
	foreach ( $ids as $id ) {
		$standen[] = isset( $nu[ $id ] ) ? (int) $nu[ $id ]->menu_order : 0;
	}
	sort( $standen, SORT_NUMERIC );
	hlwr_volgorde_schrijf( $wpdb->posts, 'ID', 'menu_order', array_combine( $ids, $standen ) );
	foreach ( $ids as $id ) {
		clean_post_cache( $id );
	}
	wp_cache_set( 'last_changed', microtime(), 'posts' );

	if ( $eerste ) {
		$stand['types'][] = $type;
		update_option( 'hlwr_volgorde', $stand, true );
	}
	return true;
}

/**
 * Bewaart de volgorde van de gesleepte termen. Zelfde werkwijze als bij items, per taxonomie.
 *
 * @param string $taxonomie Taxonomie.
 * @param int[]  $ids       Term-ID's in de nieuwe volgorde.
 * @return true|WP_Error
 */
function hlwr_volgorde_bewaar_termen( $taxonomie, array $ids ) {
	global $wpdb;
	$soort = get_taxonomy( $taxonomie );
	if ( ! $soort || ! in_array( $taxonomie, hlwr_inhoudstaxonomieen(), true ) ) {
		return new WP_Error( 'hlwr_type', 'Deze taxonomie kan niet gesleept worden.' );
	}
	if ( ! current_user_can( $soort->cap->manage_terms ) ) {
		return new WP_Error( 'hlwr_recht', 'Je mag de volgorde van deze lijst niet wijzigen.' );
	}
	$in    = implode( ',', array_map( 'intval', $ids ) );
	$juist = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s AND term_id IN ($in)", $taxonomie ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( $juist !== count( $ids ) ) {
		return new WP_Error( 'hlwr_ids', 'De lijst is intussen veranderd. Herlaad de pagina en probeer opnieuw.' );
	}

	$stand = hlwr_volgorde_stand();
	if ( ! $stand['kolom'] ) {
		if ( ! hlwr_volgorde_kolom_bestaat() ) {
			$wpdb->query( "ALTER TABLE {$wpdb->terms} ADD `term_order` INT(4) NULL DEFAULT '0'" );
		}
		if ( ! hlwr_volgorde_kolom_bestaat() ) {
			return new WP_Error( 'hlwr_kolom', 'De database liet niet toe om de volgorde van termen te bewaren.' );
		}
		$stand['kolom'] = true;
		update_option( 'hlwr_volgorde', $stand, true );
	}

	$eerste  = ! in_array( $taxonomie, $stand['taxonomieen'], true );
	$telling = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS aantal, COUNT(DISTINCT t.term_order) AS uniek, SUM(t.term_order IS NULL) AS leeg FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = %s", $taxonomie ) );
	if ( $eerste || ! $telling || (int) $telling->aantal !== (int) $telling->uniek || (int) $telling->leeg > 0 ) {
		$sortering = $eerste ? 't.name ASC, t.term_id ASC' : 't.term_order ASC, t.name ASC, t.term_id ASC';
		$alle      = $wpdb->get_col( $wpdb->prepare( "SELECT t.term_id FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = %s ORDER BY $sortering", $taxonomie ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$alle      = array_map( 'intval', $alle );
		if ( $alle ) {
			hlwr_volgorde_schrijf( $wpdb->terms, 'term_id', 'term_order', array_combine( $alle, range( 1, count( $alle ) ) ) );
		}
	}

	$nu      = $wpdb->get_results( "SELECT term_id, term_order FROM {$wpdb->terms} WHERE term_id IN ($in)", OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL
	$standen = array();
	foreach ( $ids as $id ) {
		$standen[] = isset( $nu[ $id ] ) ? (int) $nu[ $id ]->term_order : 0;
	}
	sort( $standen, SORT_NUMERIC );
	hlwr_volgorde_schrijf( $wpdb->terms, 'term_id', 'term_order', array_combine( $ids, $standen ) );
	clean_term_cache( isset( $alle ) && $alle ? $alle : $ids, $taxonomie );

	if ( $eerste ) {
		$stand['taxonomieen'][] = $taxonomie;
		update_option( 'hlwr_volgorde', $stand, true );
	}
	return true;
}

// Het verzoek van het script na het loslaten van een rij.
add_action( 'wp_ajax_hlwr_volgorde', function () {
	check_ajax_referer( 'hlwr_volgorde', 'nonce' );
	$soort = isset( $_POST['soort'] ) ? sanitize_key( wp_unslash( $_POST['soort'] ) ) : '';
	$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$ids   = isset( $_POST['ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) ) ) : array();
	if ( count( $ids ) < 2 || count( $ids ) > 5000 ) {
		wp_send_json_error( array( 'melding' => 'Niets om te bewaren.' ), 400 );
	}
	$klaar = 'term' === $soort ? hlwr_volgorde_bewaar_termen( $type, $ids ) : hlwr_volgorde_bewaar_items( $type, $ids );
	if ( is_wp_error( $klaar ) ) {
		wp_send_json_error( array( 'melding' => $klaar->get_error_message() ), 'hlwr_recht' === $klaar->get_error_code() ? 403 : 400 );
	}
	wp_send_json_success();
} );

/**
 * Kan er in deze lijst gesleept worden? Niet bij zoeken, bij een sortering op een kolom of in de prullenbak: daar
 * klopt de volgorde op het scherm niet met de bewaarde. Bij een rij die na Snel bewerken opnieuw getekend wordt
 * (admin-ajax), telt het adres van de lijst waar het verzoek vandaan komt.
 *
 * @return bool
 */
function hlwr_volgorde_lijst_sleepbaar() {
	$vraag = $_GET;
	if ( wp_doing_ajax() ) {
		$vraag = array();
		parse_str( (string) wp_parse_url( (string) wp_get_referer(), PHP_URL_QUERY ), $vraag );
	}
	return ! isset( $vraag['orderby'] )
		&& ( ! isset( $vraag['s'] ) || '' === $vraag['s'] )
		&& ( ! isset( $vraag['post_status'] ) || 'trash' !== $vraag['post_status'] );
}

/** De greep in de sleepkolom. Zonder script (of in een lijst met één rij) blijft hij onzichtbaar. */
const HLWR_VOLGORDE_GREEP = '<span class="hlwr-greep dashicons dashicons-menu" title="Sleep om de volgorde te wijzigen" aria-hidden="true"></span>';

/*
 * De sleepkolom (sinds 1.8.1): een smalle eerste kolom, zo breed als die van de selectievakjes, met een greep per rij.
 * Slepen kan enkel aan die greep, zodat duidelijk is waar je de rij vastneemt en tekst selecteren in de rij blijft
 * werken. De kop is leeg, dus de kolom staat niet bij de Scherminstellingen en is niet te verbergen.
 */
add_action( 'admin_init', function () {
	$kolom = function ( $kolommen ) {
		return hlwr_volgorde_lijst_sleepbaar() ? array_merge( array( 'hlwr_sleep' => '' ), (array) $kolommen ) : $kolommen;
	};
	foreach ( hlwr_inhoudstypes() as $type ) {
		$soort = get_post_type_object( $type );
		if ( ! $soort || ! current_user_can( $soort->cap->edit_others_posts ) ) {
			continue;
		}
		add_filter( "manage_{$type}_posts_columns", $kolom, 999 );
		add_action( "manage_{$type}_posts_custom_column", function ( $naam ) {
			if ( 'hlwr_sleep' === $naam ) {
				echo HLWR_VOLGORDE_GREEP; // phpcs:ignore WordPress.Security.EscapeOutput -- vaste HTML
			}
		} );
	}
	foreach ( hlwr_inhoudstaxonomieen() as $taxonomie ) {
		$soort = get_taxonomy( $taxonomie );
		if ( ! $soort || ! current_user_can( $soort->cap->manage_terms ) ) {
			continue;
		}
		add_filter( "manage_edit-{$taxonomie}_columns", $kolom, 999 );
		add_filter( "manage_{$taxonomie}_custom_column", function ( $inhoud, $naam ) {
			return 'hlwr_sleep' === $naam ? HLWR_VOLGORDE_GREEP : $inhoud;
		}, 10, 2 );
	}
} );

// Het script en de opmaak in de lijstschermen.
add_action( 'admin_enqueue_scripts', function ( $haak ) {
	if ( ( 'edit.php' !== $haak && 'edit-tags.php' !== $haak ) || ! hlwr_volgorde_lijst_sleepbaar() ) {
		return;
	}
	$scherm = get_current_screen();
	if ( ! $scherm ) {
		return;
	}
	if ( 'edit.php' === $haak ) {
		$type  = $scherm->post_type;
		$soort = get_post_type_object( $type );
		if ( ! $soort || ! in_array( $type, hlwr_inhoudstypes(), true ) || ! current_user_can( $soort->cap->edit_others_posts ) ) {
			return;
		}
		$gegevens = array( 'soort' => 'post', 'type' => $type, 'voorvoegsel' => 'post-' );
	} else {
		$type  = $scherm->taxonomy;
		$soort = get_taxonomy( $type );
		if ( ! $soort || ! in_array( $type, hlwr_inhoudstaxonomieen(), true ) || ! current_user_can( $soort->cap->manage_terms ) ) {
			return;
		}
		$gegevens = array( 'soort' => 'term', 'type' => $type, 'voorvoegsel' => 'tag-' );
	}
	$gegevens['nonce'] = wp_create_nonce( 'hlwr_volgorde' );
	wp_enqueue_script( 'hlwr-volgorde', HLWR_URL . 'assets/volgorde.js', array( 'jquery', 'jquery-ui-sortable', 'wp-a11y' ), HLWR_VERSION, true );
	wp_localize_script( 'hlwr-volgorde', 'hlwrVolgorde', $gegevens );
	wp_add_inline_style( 'common',
		'.wp-list-table .column-hlwr_sleep { width: 2.2em; padding: 9px 0 0 8px; vertical-align: top; }'
		. ' .wp-list-table .hlwr-greep { visibility: hidden; color: #8c8f94; cursor: grab; }'
		. ' .hlwr-sleepbaar .wp-list-table .hlwr-greep { visibility: visible; }'
		. ' .hlwr-sleepbaar .wp-list-table .hlwr-greep:hover { color: #1d2327; }'
		. ' .hlwr-sleepbaar #the-list > tr.ui-sortable-helper { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.18); display: table; }'
		. ' .hlwr-sleepbaar #the-list > tr.ui-sortable-helper .hlwr-greep { cursor: grabbing; color: #1d2327; }'
		. ' .hlwr-sleepbaar #the-list > tr.hlwr-plek td, .hlwr-sleepbaar #the-list > tr.hlwr-plek th { background: #f0f6fc; border-top: 2px dashed #72aee6; border-bottom: 2px dashed #72aee6; }'
		. ' .hlwr-sleepbaar #the-list.hlwr-bezig { opacity: .6; }'
		. ' .hlwr-sleepuitleg { color: #646970; margin: 6px 0 0; }'
		// Op een smal scherm toont WordPress enkel de titelkolom, en slepen met de vinger kan niet: de kolom valt weg.
		. ' @media screen and (max-width: 782px) { .wp-list-table .column-hlwr_sleep { display: none !important; } .hlwr-sleepuitleg { display: none; } }'
	);
} );
