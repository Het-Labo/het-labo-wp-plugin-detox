<?php
/**
 * Het scherm Instellingen › WP Detox (sinds 1.6.0; tot dan heette de plugin Het Labo WP Reset en stond het scherm van 1.5.0
 * tot 1.6.0 in het hoofdmenu). De slug, de map, de repo en de optie hlwr_terug_aan bleven gelijk. Per onderdeel
 * een schakelaar. Aan = de plugin schakelt het onderdeel uit (standaard alles).
 *
 * Opgeslagen wordt enkel wat terug aan staat (optie hlwr_terug_aan), zodat een onderdeel dat in een latere versie
 * bijkomt meteen aangevinkt is.
 * Uitzondering: de onderdelen in HLWR_STANDAARD_AAN (de feeds) blijven aan tot iemand ze bewust uitschakelt; die
 * keuze staat in de optie hlwr_bewust_uit.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alle onderdelen per groep: sleutel => array( titel, uitleg, let op ). "Let op" is facultatief: wat een site kan
 * missen als het onderdeel uitgeschakeld is; het scherm toont het als waarschuwing bij het onderdeel.
 *
 * @return array<string, array<string, array{0: string, 1: string, 2?: string}>>
 */
function hlwr_onderdelen() {
	return array(
		'Reacties'         => array(
			'reacties'        => array( 'Reacties en pingbacks', 'Overal gesloten, bestaande reacties niet meer getoond of geteld, leeg reactiesjabloon, geen script comment-reply.' ),
			'reacties_feeds'  => array( 'Reactiefeeds', 'Geen link in de &lt;head&gt;, de feed zelf geeft 403.' ),
			'reacties_api'    => array( 'Reacties via XML-RPC en REST API', 'Geen X-Pingback-header, geen pingback- en reactiemethodes in XML-RPC, geen route /wp/v2/comments.' ),
			'reacties_admin'  => array( 'Reacties in de admin', 'Menu Reacties en Instellingen › Discussie, de vakken Reacties en Discussie bij het bewerken, widget en dashboardblok Recente reacties, tellers en het ballonnetje in de adminbalk.' ),
		),
		'Editor'           => array(
			'blokeditor'      => array( 'Blokeditor (Gutenberg)', 'De klassieke editor voor alle berichttypes.' ),
			'blokwidgets'     => array( 'Blokwidgets', 'Het klassieke scherm Weergave › Widgets.' ),
		),
		'Frontend en head' => array(
			'blokstyles'      => array( 'Styles van blokken en theme.json', 'wp-block-library, global styles, classic-theme-styles, wp-components, de SVG-filters en core-block-supports.', 'Ook de styles van WooCommerce-blokken (wc-blocks-style) vallen weg: gebruikt de site het winkelmandje of de kassa als blok, zet dit onderdeel dan terug aan.' ),
			'dashicons'       => array( 'Dashicons voor bezoekers', 'De icoonfont enkel nog voor wie ingelogd is (adminbalk).' ),
			'emoji'           => array( 'Emoji-script', 'Het inline script en de CSS, op de frontend, in embeds, in de admin, in feeds, e-mails en TinyMCE.' ),
			'feedlinks'       => array( 'Feedlinks in de head', 'De links naar de RSS-feeds van de site en van categorieën, tags en dergelijke. De feeds zelf blijven werken.' ),
			'headlinks'       => array( 'Overige links in de head', 'RSD, wlwmanifest, de REST-link, oEmbed-discovery en de shortlink.' ),
			'generator'       => array( 'Generator-tag', 'De meta-tag met de versie van WordPress.' ),
			'auto_sizes'      => array( 'Auto-sizes-CSS', 'De inline style voor afbeeldingen met sizes="auto" (WordPress 6.7 en later).' ),
			'jquery_migrate'  => array( 'jQuery Migrate', 'Op de frontend; jQuery zelf blijft.' ),
		),
		'Media'            => array(
			'grote_uploads'   => array( 'Grote uploads verkleinen', 'WordPress verkleint afbeeldingen groter dan 2560 px bij het opladen; uitgeschakeld blijft de afbeelding zoals ze is.' ),
			'svg_blokkade'    => array( 'Blokkering van SVG-uploads', 'Uitgeschakeld mogen beheerders (manage_options) SVG\'s opladen; andere gebruikers niet.', 'Een SVG kan JavaScript bevatten en wordt niet opgeschoond: laad enkel bestanden op die je vertrouwt.' ),
		),
		'XML-RPC'          => array(
			'xmlrpc'          => array( 'XML-RPC', 'Het hele endpoint xmlrpc.php (403), geen methodes en geen X-Pingback-header.', 'De WordPress-app en Jetpack hebben XML-RPC nodig: gebruikt de site die, zet dit onderdeel dan terug aan.' ),
		),
		'Gebruikersnamen'  => array(
			'rest_gebruikers'  => array( 'Gebruikerslijst in de REST API', 'De routes /wp/v2/users enkel voor ingelogde gebruikers: een bezoeker ziet geen namen en slugs. De rest van de REST API blijft open.' ),
			'auteur_opsomming' => array( 'Auteurs op nummer en in de sitemap', 'Een bezoeker die /?author=1 opvraagt, krijgt een 404 in plaats van de doorverwijzing naar de gebruikersnaam, en de sitemap van WordPress somt geen gebruikers meer op. De auteurspagina\'s zelf blijven werken.' ),
		),
		'Beveiliging'      => array(
			'bestanden_bewerken' => array( 'Bestanden bewerken in wp-admin', 'De thema- en plugin-editor, met hetzelfde effect als DISALLOW_FILE_EDIT in wp-config.php: wie in wp-admin binnenraakt, kan geen PHP schrijven. Plugins installeren en bijwerken blijft werken.' ),
			'app_wachtwoorden'   => array( 'Applicatiewachtwoorden', 'Inloggen via de REST API en XML-RPC met een apart wachtwoord, buiten de gewone login en tweestapsverificatie om. Bestaande applicatiewachtwoorden werken dan niet meer.', 'Een koppeling die met een applicatiewachtwoord werkt (bijvoorbeeld een externe tool die berichten plaatst), stopt: zet dit onderdeel dan terug aan.' ),
			'login_fouten'       => array( 'Verraderlijke foutmeldingen bij inloggen', 'Eén algemene melding in plaats van "onbekende gebruikersnaam" of "onjuist wachtwoord voor gebruiker X", waaraan een aanvaller ziet welke namen bestaan.' ),
		),
		'Snelheid'         => array(
			'heartbeat'       => array( 'Heartbeat op volle snelheid', 'Niet meer op de voorkant voor bezoekers, en in wp-admin om de 60 seconden in plaats van om de 15: minder verzoeken naar admin-ajax.php. Automatisch opslaan en de melding dat iemand anders een bericht bewerkt, blijven werken.' ),
			'gravatar'        => array( 'Gravatar', 'Geen avatars van gravatar.com, ook niet in de adminbalk: sneller, en geen hash van het e-mailadres naar een derde partij (AVG).' ),
			'extra_formaten'  => array( 'Extra afbeeldingsformaten', 'Bij een upload niet ook nog 768 px, 1536 px en 2048 px breed aanmaken. Thumbnail, medium, large en het origineel blijven.', 'Gebruikt het thema één van die formaten zelf (bijvoorbeeld medium_large of 1536x1536), dan valt het terug op een ander formaat: zet dit onderdeel dan terug aan. Bestaande afbeeldingen veranderen niet.' ),
			'pdf_voorbeelden' => array( 'Voorbeeldbeelden van PDF\'s', 'Bij een PDF-upload geen afbeeldingen van de eerste pagina aanmaken.' ),
			'revisies'        => array( 'Onbeperkt revisies', 'Hoogstens 5 revisies per bericht of pagina; een lagere waarde uit wp-config.php blijft gelden.', 'Bij de volgende keer opslaan wist WordPress de oudere revisies van dat bericht, ook die van voor deze instelling.' ),
			'eigen_embeds'    => array( 'De eigen pagina\'s insluiten', 'Andere sites kunnen pagina\'s van deze site niet als kaartje insluiten (/embed/ geeft een 404, geen oEmbed-endpoint voor de eigen site). YouTube, Vimeo en andere embeds in de eigen pagina\'s blijven werken.' ),
		),
		'Admin opruimen'   => array(
			'dashboard_nieuws' => array( 'WordPress-evenementen en nieuws', 'Het blok op het dashboard dat nieuws en evenementen van wordpress.org ophaalt: rustiger dashboard, en geen verzoek naar wordpress.org bij elk bezoek.' ),
			'welkomstpaneel'   => array( 'Welkomstpaneel', 'Het grote blok "Welkom bij WordPress" bovenaan het dashboard.' ),
			'beheerder_check'  => array( 'Controle van het beheerdersadres', 'Het scherm dat om de zes maanden na het inloggen vraagt of het e-mailadres van de beheerder nog klopt.' ),
			'update_mails'     => array( 'Mails over geslaagde automatische updates', 'Geen mail meer na elke geslaagde automatische update van WordPress, een plugin of een thema. Mails over een mislukte update blijven komen.' ),
		),
		'SEO'              => array(
			'bijlagepaginas' => array( 'Bijlagepagina\'s', 'Elke upload krijgt in WordPress een eigen, lege pagina die Google kan indexeren. Uitgeschakeld stuurt zo\'n pagina door naar het bestand zelf (301), zoals WordPress dat sinds 6.4 voor nieuwe sites doet.' ),
			'feeds'          => array( 'RSS-feeds', 'De feeds van de site, de berichten, categorieën, tags en auteurs sturen door naar de gewone pagina (301), en de links in de &lt;head&gt; verdwijnen. Staat standaard aan: schakel enkel uit als niemand de feeds gebruikt.', 'Een nieuwsbrief die automatisch nieuwe berichten uit de feed haalt (Mailchimp, MailerLite …), een podcast of een koppeling met een andere site stopt.' ),
		),
	);
}

/**
 * Onderdelen die standaard aan blijven (sinds 1.6.0): de plugin schakelt ze enkel uit als iemand dat op het scherm
 * bewust doet. Die keuze staat in de optie hlwr_bewust_uit, los van hlwr_terug_aan.
 */
const HLWR_STANDAARD_AAN = array( 'feeds' );

/**
 * De tabbladen van het scherm (sinds 1.7.0): slug => array( titel, groepen uit hlwr_onderdelen() ). Een groep die
 * hier niet staat, komt in een extra tabblad Overige, zodat een nieuw onderdeel nooit onzichtbaar wordt.
 *
 * @return array<string, array{0: string, 1: string[]}>
 */
function hlwr_tabbladen() {
	$tabs  = array(
		'inhoud'      => array( 'Inhoud en editor', array( 'Reacties', 'Editor', 'Media' ) ),
		'voorkant'    => array( 'Voorkant en snelheid', array( 'Frontend en head', 'Snelheid' ) ),
		'beveiliging' => array( 'Beveiliging', array( 'Beveiliging', 'XML-RPC', 'Gebruikersnamen' ) ),
		'beheer'      => array( 'Beheer en SEO', array( 'Admin opruimen', 'SEO' ) ),
	);
	$groepen = array_keys( hlwr_onderdelen() );
	$bekend  = array();
	foreach ( $tabs as $slug => $tab ) {
		$tabs[ $slug ][1] = array_values( array_intersect( $tab[1], $groepen ) );
		$bekend           = array_merge( $bekend, $tab[1] );
		if ( ! $tabs[ $slug ][1] ) {
			unset( $tabs[ $slug ] );
		}
	}
	$overig = array_values( array_diff( $groepen, $bekend ) );
	if ( $overig ) {
		$tabs['overig'] = array( 'Overige', $overig );
	}
	// De extra's (sinds 1.8.0) zijn geen groep van uit te schakelen onderdelen: het scherm tekent dit tabblad apart.
	$tabs['extras'] = array( 'Extra\'s', array() );
	return $tabs;
}

/**
 * Staat dit onderdeel uit (aangevinkt)? Alles wat niet bewust terug aangezet is, staat uit.
 *
 * @param string $sleutel Sleutel uit hlwr_onderdelen().
 * @return bool
 */
function hlwr_uit( $sleutel ) {
	static $terug_aan = null, $bewust_uit = null;
	if ( in_array( $sleutel, HLWR_STANDAARD_AAN, true ) ) {
		if ( $bewust_uit === null ) {
			$bewust_uit = (array) get_option( 'hlwr_bewust_uit', array() );
		}
		return in_array( $sleutel, $bewust_uit, true );
	}
	if ( $terug_aan === null ) {
		$terug_aan = (array) get_option( 'hlwr_terug_aan', array() );
	}
	return ! in_array( $sleutel, $terug_aan, true );
}

/**
 * De aangevinkte onderdelen uit het formulier, of null als de opslag niet van het scherm komt (wp-cli, code).
 *
 * @return string[]|null
 */
function hlwr_formulier_uit() {
	if ( ! isset( $_POST['option_page'] ) || $_POST['option_page'] !== 'hlwr' ) {
		return null;
	}
	return isset( $_POST['hlwr_uit'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hlwr_uit'] ) ) : array();
}

add_action( 'admin_init', function () {
	register_setting( 'hlwr', 'hlwr_terug_aan', array(
		'type'              => 'array',
		'default'           => array(),
		// Het formulier stuurt de aangevinkte onderdelen; bewaard wordt de rest. Buiten het formulier (wp-cli, code) blijft de waarde zelf.
		'sanitize_callback' => function ( $waarde ) {
			$alle = array();
			foreach ( hlwr_onderdelen() as $onderdelen ) {
				$alle = array_merge( $alle, array_keys( $onderdelen ) );
			}
			$alle = array_diff( $alle, HLWR_STANDAARD_AAN );
			$uit  = hlwr_formulier_uit();
			if ( $uit !== null ) {
				return array_values( array_diff( $alle, $uit ) );
			}
			return array_values( array_intersect( (array) $waarde, $alle ) );
		},
	) );
	// De onderdelen die standaard aan staan: hier wordt bewaard wat bewust uitgeschakeld is.
	register_setting( 'hlwr', 'hlwr_bewust_uit', array(
		'type'              => 'array',
		'default'           => array(),
		'sanitize_callback' => function ( $waarde ) {
			$uit = hlwr_formulier_uit();
			return array_values( array_intersect( HLWR_STANDAARD_AAN, $uit !== null ? $uit : (array) $waarde ) );
		},
	) );
} );

const HLWR_PAGINA = 'het-labo-wp-reset';

// Onder Instellingen (sinds 1.6.0; van 1.5.0 tot 1.6.0 een eigen item in het hoofdmenu).
add_action( 'admin_menu', function () {
	$haak = add_options_page( 'WP Detox', 'WP Detox', 'manage_options', HLWR_PAGINA, 'hlwr_instellingen_pagina' );
	add_action( 'admin_print_styles-' . $haak, 'hlwr_instellingen_opmaak' );
	add_action( 'admin_print_footer_scripts-' . $haak, 'hlwr_instellingen_script' );
} );

// Van 1.5.0 tot 1.6.0 stond het scherm in het hoofdmenu (admin.php?page=…): bladwijzers en oude links sturen door.
add_action( 'admin_init', function () {
	global $pagenow;
	if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) && HLWR_PAGINA === $_GET['page'] ) {
		wp_safe_redirect( admin_url( 'options-general.php?page=' . HLWR_PAGINA ) );
		exit;
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( HLWR_PATH . 'het-labo-wp-reset.php' ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . HLWR_PAGINA ) ) . '">Instellingen</a>' );
	return $links;
} );

/**
 * De opmaak van het scherm, enkel op dat scherm geladen. Volgt het kleurenschema van de gebruiker
 * (--wp-admin-theme-color) en de vormentaal van wp-admin; werkt zonder JavaScript.
 *
 * @return void
 */
function hlwr_instellingen_opmaak() {
	?>
	<style id="hlwr-opmaak">
		.hlwr { --hlwr-accent: var(--wp-admin-theme-color, #2271b1); --hlwr-uit: #d63638; --hlwr-rand: #dcdcde; --hlwr-zacht: #646970; max-width: 960px; }
		.hlwr-kop { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; margin: 12px 0 4px; }
		.hlwr-kop h1 { padding: 0; margin: 0; }
		.hlwr-versie { color: var(--hlwr-zacht); font-size: 13px; }
		.hlwr-intro { max-width: 720px; margin: 4px 0 16px; color: #3c434a; font-size: 14px; }
		.hlwr .hlwr-tabs { margin: 0; }
		.hlwr-paneel { padding-top: 20px; }
		.hlwr-tabs .nav-tab:focus-visible { outline: 2px solid var(--hlwr-accent); outline-offset: -2px; box-shadow: none; }
		.hlwr-paneel[hidden] { display: none; }
		.hlwr-groep { margin: 0 0 20px; background: #fff; border: 1px solid var(--hlwr-rand); border-radius: 4px; }
		.hlwr-groepkop { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; padding: 12px 18px; border-bottom: 1px solid var(--hlwr-rand); background: #f6f7f7; border-radius: 4px 4px 0 0; }
		.hlwr-groepkop h2 { margin: 0; padding: 0; font-size: 14px; }
		.hlwr-rij { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: start; gap: 6px 18px; padding: 14px 18px; border-top: 1px solid #f0f0f1; }
		.hlwr-rij:first-of-type { border-top: 0; }
		.hlwr-rij.is-aan { background: #fcf9e8; }
		.hlwr-titel { display: block; margin: 0 0 2px; font-size: 14px; font-weight: 600; color: #1d2327; }
		.hlwr-uitleg { margin: 0; color: #50575e; }
		.hlwr-let { margin: 6px 0 0; padding-left: 10px; border-left: 3px solid #dba617; color: #50575e; }
		/* De stand staat enkel in beeld bij een onderdeel dat terug aan staat; bij een uitgeschakeld onderdeel zegt de rode
		   schakelaar het al (sinds 1.5.1). Voor schermlezers blijft de tekst er altijd. */
		.hlwr-stand { align-self: center; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.5; text-align: center; white-space: nowrap; background: #fcf0c8; color: #6e4b00; }
		.hlwr-rij:not(.is-aan) .hlwr-stand { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
		.hlwr-schakel { position: relative; align-self: center; display: inline-flex; flex: none; width: 40px; height: 22px; cursor: pointer; }
		.hlwr-schakel input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
		.hlwr-spoor { width: 100%; height: 100%; border-radius: 999px; background: #8c8f94; transition: background-color .15s; }
		.hlwr-spoor::after { content: ""; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .3); transition: transform .15s; }
		.hlwr-schakel input:checked + .hlwr-spoor { background: var(--hlwr-uit); }
		.hlwr-schakel input:checked + .hlwr-spoor::after { transform: translateX(18px); }
		.hlwr-schakel input:focus-visible + .hlwr-spoor { outline: 2px solid #1d2327; outline-offset: 2px; }
		/* Extra's: de schakelaar is groen als de functie aan staat, en de stand staat enkel in beeld als ze uit staat of wacht. */
		.hlwr-groepuitleg { color: var(--hlwr-zacht); }
		.hlwr-schakel-extra input:checked + .hlwr-spoor { background: #00a32a; }
		.hlwr-extras .hlwr-rij .hlwr-stand { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip-path: inset(50%); }
		.hlwr-extras .hlwr-rij.is-extra-uit .hlwr-stand { position: static; width: auto; height: auto; padding: 3px 10px; margin: 0; overflow: visible; clip-path: none; background: #f0f0f1; color: #50575e; }
		.hlwr-wacht { border-left-color: #72aee6; }
		.hlwr-actie { margin: 8px 0 0; }
		.hlwr .submit { margin: 0 0 12px; padding: 0; }
		.hlwr-voet { color: var(--hlwr-zacht); font-size: 12px; }
		@media (prefers-reduced-motion: reduce) { .hlwr-spoor, .hlwr-spoor::after { transition: none; } }
		@media (max-width: 782px) {
			.hlwr-rij { grid-template-columns: minmax(0, 1fr) auto; }
			.hlwr-tekst { grid-column: 1 / -1; }
			.hlwr-stand { justify-self: start; }
			.hlwr-schakel { width: 48px; height: 26px; justify-self: end; }
			.hlwr-spoor::after { width: 20px; height: 20px; }
			.hlwr-schakel input:checked + .hlwr-spoor::after { transform: translateX(22px); }
		}
	</style>
	<?php
}

/**
 * Het script van het scherm: de tabbladen, de stand per onderdeel volgt de schakelaar meteen, en wie wegklikt met wijzigingen die
 * nog niet opgeslagen zijn, krijgt de gewone waarschuwing van de browser. Zonder script werkt het formulier ook: de
 * schakelaars zijn gewone selectievakjes.
 *
 * @return void
 */
function hlwr_instellingen_script() {
	?>
	<script id="hlwr-script">
	( function () {
		var formulier = document.querySelector( '.hlwr form' );
		if ( ! formulier ) { return; }
		var vakken = Array.prototype.slice.call( formulier.querySelectorAll( 'input[name="hlwr_uit[]"], input[name="hlwr_extra[]"]' ) );
		var begin = vakken.map( function ( v ) { return v.checked; } );
		var opgeslagen = false;

		// Tabbladen: wisselen zonder herladen. Na opslaan stuurt options.php terug naar _wp_http_referer; daar zet het
		// script het actieve tabblad in, zodat je op hetzelfde tabblad terugkomt.
		var verwijzer = formulier.querySelector( 'input[name="_wp_http_referer"]' );
		function toonTab( slug, inAdres ) {
			Array.prototype.forEach.call( document.querySelectorAll( '[data-hlwr-tab]' ), function ( a ) {
				var actief = a.getAttribute( 'data-hlwr-tab' ) === slug;
				a.classList.toggle( 'nav-tab-active', actief );
				if ( actief ) { a.setAttribute( 'aria-current', 'page' ); } else { a.removeAttribute( 'aria-current' ); }
			} );
			Array.prototype.forEach.call( formulier.querySelectorAll( '[data-hlwr-paneel]' ), function ( p ) {
				p.hidden = p.getAttribute( 'data-hlwr-paneel' ) !== slug;
			} );
			if ( verwijzer ) {
				var v = new URL( verwijzer.value, window.location.href );
				v.searchParams.set( 'tab', slug );
				v.searchParams.delete( 'settings-updated' );
				verwijzer.value = v.pathname + v.search;
			}
			if ( inAdres && window.history.replaceState ) {
				var u = new URL( window.location.href );
				u.searchParams.set( 'tab', slug );
				window.history.replaceState( null, '', u.toString() );
			}
		}
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '[data-hlwr-tab]' );
			if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey ) { return; }
			e.preventDefault();
			toonTab( a.getAttribute( 'data-hlwr-tab' ), true );
		} );
		var start = document.querySelector( '[data-hlwr-tab].nav-tab-active' );
		if ( start ) { toonTab( start.getAttribute( 'data-hlwr-tab' ), false ); }

		formulier.addEventListener( 'change', function ( e ) {
			var vak = e.target;
			if ( vak.name === 'hlwr_extra[]' ) {
				vak.closest( '.hlwr-rij' ).classList.toggle( 'is-extra-uit', ! vak.checked );
				vak.closest( '.hlwr-rij' ).querySelector( '.hlwr-stand' ).textContent = vak.checked ? 'Aan' : 'Uit';
				return;
			}
			if ( vak.name !== 'hlwr_uit[]' ) { return; }
			var rij = vak.closest( '.hlwr-rij' );
			rij.classList.toggle( 'is-aan', ! vak.checked );
			rij.querySelector( '.hlwr-stand' ).textContent = vak.checked ? 'Uitgeschakeld' : 'Staat aan (WordPress)';
		} );
		formulier.addEventListener( 'submit', function () { opgeslagen = true; } );
		window.addEventListener( 'beforeunload', function ( e ) {
			var gewijzigd = vakken.some( function ( v, i ) { return v.checked !== begin[ i ]; } );
			if ( ! opgeslagen && gewijzigd ) { e.preventDefault(); e.returnValue = ''; }
		} );
	} )();
	</script>
	<?php
}

/**
 * Het tabblad Extra's: per extra een schakelaar, standaard aan behalve HLWR_EXTRA_STANDAARD_UIT (groen = de functie werkt).
 *
 * @return void
 */
function hlwr_extras_paneel() {
	?>
	<section class="hlwr-groep hlwr-extras" aria-labelledby="hlwr-groep-extras">
		<div class="hlwr-groepkop">
			<h2 id="hlwr-groep-extras">Extra's</h2>
			<span class="hlwr-groepuitleg">Functies die de plugin toevoegt. Hier betekent een groene schakelaar dat de functie <strong>aan</strong> staat.</span>
		</div>
		<?php foreach ( hlwr_extras() as $sleutel => $extra ) : ?>
			<?php
			$gekozen = hlwr_extra_gekozen( $sleutel );
			$oud     = hlwr_oude_plugin( $sleutel );
			$id      = 'hlwr-extra-' . $sleutel;
			?>
			<div class="hlwr-rij<?php echo $gekozen ? '' : ' is-extra-uit'; ?>">
				<div class="hlwr-tekst">
					<label class="hlwr-titel" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $extra[0] ); ?></label>
					<p class="hlwr-uitleg" id="<?php echo esc_attr( $id ); ?>-uitleg"><?php echo esc_html( $extra[1] ); ?></p>
					<?php if ( ! empty( $extra[2] ) ) : ?>
						<p class="hlwr-let"><strong>Let op:</strong> <?php echo esc_html( $extra[2] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $oud ) : ?>
						<p class="hlwr-let hlwr-wacht"><strong>Wacht op <?php echo esc_html( $oud ); ?>:</strong> die plugin is nog actief en doet hetzelfde, dus deze functie houdt zich stil. De instellingen van <?php echo esc_html( $oud ); ?> zijn al overgenomen: schakel de plugin uit bij Plugins en deze functie neemt het over.</p>
					<?php elseif ( 'menu' === $sleutel && $gekozen ) : ?>
						<p class="hlwr-actie"><a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . HLWR_PAGINA . '&scherm=menu' ) ); ?>">Menu aanpassen</a></p>
					<?php endif; ?>
				</div>
				<span class="hlwr-stand" id="<?php echo esc_attr( $id ); ?>-stand"><?php echo $gekozen ? ( '' !== $oud ? 'Wacht' : 'Aan' ) : 'Uit'; ?></span>
				<span class="hlwr-schakel hlwr-schakel-extra">
					<input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="hlwr_extra[]" value="<?php echo esc_attr( $sleutel ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-uitleg" <?php checked( $gekozen ); ?>>
					<span class="hlwr-spoor" aria-hidden="true"></span>
				</span>
			</div>
		<?php endforeach; ?>
	</section>
	<?php
}

/**
 * Het scherm Instellingen › WP Detox.
 *
 * @return void
 */
function hlwr_instellingen_pagina() {
	// Het scherm Menu aanpassen hangt onder hetzelfde menu-item (includes/menu.php).
	if ( isset( $_GET['scherm'] ) && 'menu' === $_GET['scherm'] && function_exists( 'hlwr_menu_scherm' ) ) {
		hlwr_menu_scherm();
		return;
	}
	$groepen = hlwr_onderdelen();
	$tabs    = hlwr_tabbladen();
	$actief  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	if ( ! isset( $tabs[ $actief ] ) ) {
		$actief = (string) key( $tabs );
	}
	$basis = admin_url( 'options-general.php?page=' . HLWR_PAGINA );
	?>
	<div class="wrap hlwr">
		<div class="hlwr-kop">
			<h1>WP Detox</h1>
			<span class="hlwr-versie">versie <?php echo esc_html( HLWR_VERSION ); ?></span>
		</div>
		<hr class="wp-header-end"><?php // hierna zet wp-admin de meldingen; anders belanden ze midden in de kop ?>
		<p class="hlwr-intro">Deze plugin schakelt onderdelen van WordPress uit die een site van Het Labo niet nodig heeft. Een rode schakelaar betekent dat het onderdeel <strong>uitgeschakeld</strong> is. Zet de schakelaar uit (grijs) om het onderdeel terug te laten werken zoals WordPress het standaard doet. Het tabblad Extra's werkt andersom: daar staan functies die de plugin toevoegt.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'hlwr' ); ?>

			<nav class="nav-tab-wrapper hlwr-tabs" aria-label="Onderdelen">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $slug, $basis ) ); ?>" class="nav-tab<?php echo $slug === $actief ? ' nav-tab-active' : ''; ?>" data-hlwr-tab="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $actief ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab[0] ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<?php // Alle tabbladen staan in het formulier (verborgen of niet): opslaan bewaart dus altijd alles. ?>
				<div class="hlwr-paneel" id="hlwr-tab-<?php echo esc_attr( $slug ); ?>" data-hlwr-paneel="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $actief ? '' : ' hidden'; ?>>
				<?php if ( 'extras' === $slug ) : ?>
					<?php hlwr_extras_paneel(); ?>
				<?php endif; ?>
				<?php foreach ( $tab[1] as $groep ) : ?>
					<?php $onderdelen = $groepen[ $groep ]; ?>
					<?php $groep_id = 'hlwr-groep-' . sanitize_title( $groep ); ?>
					<section class="hlwr-groep" aria-labelledby="<?php echo esc_attr( $groep_id ); ?>">
						<div class="hlwr-groepkop">
							<h2 id="<?php echo esc_attr( $groep_id ); ?>"><?php echo esc_html( $groep ); ?></h2>
						</div>
						<?php foreach ( $onderdelen as $sleutel => $onderdeel ) : ?>
							<?php
							$is_uit = hlwr_uit( $sleutel );
							$id     = 'hlwr-' . $sleutel;
							?>
							<div class="hlwr-rij<?php echo $is_uit ? '' : ' is-aan'; ?>">
								<div class="hlwr-tekst">
									<label class="hlwr-titel" for="<?php echo esc_attr( $id ); ?>" id="<?php echo esc_attr( $id ); ?>-titel"><?php echo esc_html( $onderdeel[0] ); ?></label>
									<p class="hlwr-uitleg" id="<?php echo esc_attr( $id ); ?>-uitleg"><?php echo wp_kses( $onderdeel[1], array() ); ?></p>
									<?php if ( ! empty( $onderdeel[2] ) ) : ?>
										<p class="hlwr-let"><strong>Let op:</strong> <?php echo wp_kses( $onderdeel[2], array() ); ?></p>
									<?php endif; ?>
								</div>
								<span class="hlwr-stand" id="<?php echo esc_attr( $id ); ?>-stand"><?php echo $is_uit ? 'Uitgeschakeld' : 'Staat aan (WordPress)'; ?></span>
								<span class="hlwr-schakel">
									<input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="hlwr_uit[]" value="<?php echo esc_attr( $sleutel ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-uitleg <?php echo esc_attr( $id ); ?>-stand" <?php checked( $is_uit ); ?>>
									<span class="hlwr-spoor" aria-hidden="true"></span>
								</span>
							</div>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php submit_button( 'Wijzigingen opslaan' ); // bewaart alle tabbladen in één keer ?>
		</form>
		<p class="hlwr-voet">De plugin wist niets: bestaande reacties blijven in de database, en een onderdeel dat je terug aanzet, werkt meteen weer zoals voorheen.</p>
	</div>
	<?php
}
