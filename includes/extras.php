<?php
/**
 * Extra's (sinds 1.8.0): functies die de plugin toevoegt in plaats van uitschakelt, zodat een site drie aparte plugins
 * minder nodig heeft.
 *
 * - menu:       het menu van wp-admin herschikken (in plaats van Admin Menu Editor), zie includes/menu.php;
 * - volgorde:   items en termen slepen in de lijstschermen (in plaats van Simple Custom Post Order), zie includes/volgorde.php;
 * - dupliceren: een bericht, pagina of item van een eigen berichttype kopiëren (in plaats van Duplicate Page), zie
 *               includes/dupliceren.php.
 *
 * - markdown:   de inhoud van een pagina als Markdown voor wie daarom vraagt (AI-agents), zie includes/markdown.php.
 *
 * Anders dan de rest van de plugin staat een extra aan tot iemand hem uitschakelt. Bewaard wordt enkel wat uit staat
 * (optie hlwr_extra_uit), zodat een extra die later bijkomt meteen werkt. Uitzondering: de extra's in
 * HLWR_EXTRA_STANDAARD_UIT, die iets veranderen aan wat een bezoeker krijgt, blijven uit tot iemand ze bewust aanzet; dat
 * wordt bewaard in de optie hlwr_extra_bewust_aan.
 *
 * Zolang de oude plugin nog actief is, houdt de extra zich stil: twee plugins die hetzelfde doen, zitten elkaar in de
 * weg. De instellingen van de oude plugin worden wel al overgenomen (zie de bestanden hierboven), want bij het
 * verwijderen wist de oude plugin ze.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * De extra's: sleutel => array( titel, uitleg, let op ).
 *
 * @return array<string, array{0: string, 1: string, 2?: string}>
 */
function hlwr_extras() {
	return array(
		'menu'       => array( 'Menu herschikken', 'Het menu van wp-admin ordenen, hernoemen en opruimen: items verslepen, ook naar een ander menu of naar het hoofdmenu, en items verbergen.', 'Een verborgen item is enkel uit het menu weg: wie het adres kent, kan de pagina nog openen.' ),
		'volgorde'   => array( 'Volgorde slepen', 'In elk lijstscherm van inhoud (berichten, pagina\'s, eigen berichttypes, categorieën, tags en eigen taxonomieën) de volgorde bepalen door te slepen. De voorkant volgt die volgorde waar het thema er zelf geen kiest.', 'Een lijst die nog nooit gesleept is, blijft gesorteerd zoals WordPress dat doet: berichten op datum, categorieën op naam.' ),
		'dupliceren' => array( 'Dupliceren', 'Een link Dupliceren bij elk bericht, elke pagina en elk item van een eigen berichttype. De kopie is een concept met dezelfde inhoud, velden, categorieën en uitgelichte afbeelding.' ),
		'markdown'   => array( 'Markdown voor AI-agents', 'Een AI-agent die met Accept: text/markdown om een pagina vraagt, krijgt op hetzelfde adres enkel de inhoud, als Markdown. Ook een 404 heeft dan een korte uitleg in Markdown. Browsers en zoekmachines krijgen de gewone pagina.', 'Staat standaard uit. Gebruikt de site een paginacache (een plugin, de hosting of een CDN), kijk dan na of die rekening houdt met de header Vary: Accept.' ),
	);
}

/** De extra's die uit staan tot iemand ze bewust aanzet. */
const HLWR_EXTRA_STANDAARD_UIT = array( 'markdown' );

/**
 * De plugin die een extra vervangt: sleutel => array( naam, mappen in wp-content/plugins ).
 */
const HLWR_EXTRA_OUD = array(
	'menu'       => array( 'Admin Menu Editor', array( 'admin-menu-editor/', 'admin-menu-editor-pro/' ) ),
	'volgorde'   => array( 'Simple Custom Post Order', array( 'simple-custom-post-order/' ) ),
	'dupliceren' => array( 'Duplicate Page', array( 'duplicate-page/' ) ),
);

/**
 * De naam van de oude plugin als die nog actief is, anders een lege string.
 *
 * @param string $sleutel Sleutel uit hlwr_extras().
 * @return string
 */
function hlwr_oude_plugin( $sleutel ) {
	static $actief = null;
	if ( ! isset( HLWR_EXTRA_OUD[ $sleutel ] ) ) {
		return '';
	}
	if ( null === $actief ) {
		$actief = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$actief = array_merge( $actief, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
	}
	foreach ( $actief as $plugin ) {
		foreach ( HLWR_EXTRA_OUD[ $sleutel ][1] as $map ) {
			if ( 0 === strpos( (string) $plugin, $map ) ) {
				return HLWR_EXTRA_OUD[ $sleutel ][0];
			}
		}
	}
	return '';
}

/**
 * Staat de schakelaar van deze extra aan? Alles wat niet bewust uitgeschakeld is, staat aan, behalve HLWR_EXTRA_STANDAARD_UIT.
 *
 * @param string $sleutel Sleutel uit hlwr_extras().
 * @return bool
 */
function hlwr_extra_gekozen( $sleutel ) {
	static $uit = null;
	if ( in_array( $sleutel, HLWR_EXTRA_STANDAARD_UIT, true ) ) {
		return in_array( $sleutel, (array) get_option( 'hlwr_extra_bewust_aan', array() ), true );
	}
	if ( null === $uit ) {
		$uit = (array) get_option( 'hlwr_extra_uit', array() );
	}
	return ! in_array( $sleutel, $uit, true );
}

/**
 * Werkt deze extra? Enkel als de schakelaar aan staat en de oude plugin niet meer actief is.
 *
 * @param string $sleutel Sleutel uit hlwr_extras().
 * @return bool
 */
function hlwr_extra_aan( $sleutel ) {
	return hlwr_extra_gekozen( $sleutel ) && '' === hlwr_oude_plugin( $sleutel );
}

/**
 * De berichttypes met inhoud: alles met een eigen scherm in wp-admin, behalve media, de interne types van WordPress
 * (wp_block, wp_navigation …), die van ACF (veldgroepen hebben een eigen volgorde en een eigen kopieerfunctie) en die
 * van WooCommerce (producten hebben een eigen sortering en een eigen Dupliceren, bestellingen horen op datum).
 * Pas bruikbaar vanaf init, als de berichttypes geregistreerd zijn.
 *
 * @return string[]
 */
function hlwr_inhoudstypes() {
	$types = array();
	foreach ( get_post_types( array( 'show_ui' => true ), 'names' ) as $type ) {
		if ( 'attachment' === $type || 0 === strpos( $type, 'wp_' ) || 0 === strpos( $type, 'acf-' ) || 0 === strpos( $type, 'shop_' ) || 0 === strpos( $type, 'product' ) ) {
			continue;
		}
		$types[] = $type;
	}
	/**
	 * De berichttypes waarop slepen en dupliceren werken.
	 *
	 * @param string[] $types Namen van berichttypes.
	 */
	return array_values( array_filter( (array) apply_filters( 'hlwr_inhoudstypes', $types ), 'is_string' ) );
}

/**
 * De taxonomieën met inhoud: alles met een eigen scherm in wp-admin, behalve berichtformaten, menu's, de taxonomieën
 * van Polylang (talen en vertaalgroepen) en die van WooCommerce (eigen sortering).
 *
 * @return string[]
 */
function hlwr_inhoudstaxonomieen() {
	$lijst = array();
	foreach ( get_taxonomies( array( 'show_ui' => true ), 'names' ) as $taxonomie ) {
		if ( in_array( $taxonomie, array( 'post_format', 'nav_menu', 'link_category', 'language', 'term_language', 'post_translations', 'term_translations', 'wp_pattern_category' ), true ) || 0 === strpos( $taxonomie, 'product_' ) || 0 === strpos( $taxonomie, 'pa_' ) ) {
			continue;
		}
		$lijst[] = $taxonomie;
	}
	/**
	 * De taxonomieën waarin slepen werkt.
	 *
	 * @param string[] $lijst Namen van taxonomieën.
	 */
	return array_values( array_filter( (array) apply_filters( 'hlwr_inhoudstaxonomieen', $lijst ), 'is_string' ) );
}

add_action( 'admin_init', function () {
	register_setting( 'hlwr', 'hlwr_extra_uit', array(
		'type'              => 'array',
		'default'           => array(),
		// Het formulier stuurt de extra's die aan staan; bewaard wordt de rest. Buiten het formulier blijft de waarde zelf.
		'sanitize_callback' => function ( $waarde ) {
			$alle = array_diff( array_keys( hlwr_extras() ), HLWR_EXTRA_STANDAARD_UIT );
			if ( isset( $_POST['option_page'] ) && 'hlwr' === $_POST['option_page'] ) {
				$aan = isset( $_POST['hlwr_extra'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hlwr_extra'] ) ) : array();
				return array_values( array_diff( $alle, $aan ) );
			}
			return array_values( array_intersect( (array) $waarde, $alle ) );
		},
	) );
	register_setting( 'hlwr', 'hlwr_extra_bewust_aan', array(
		'type'              => 'array',
		'default'           => array(),
		'sanitize_callback' => function ( $waarde ) {
			if ( isset( $_POST['option_page'] ) && 'hlwr' === $_POST['option_page'] ) {
				$waarde = isset( $_POST['hlwr_extra'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hlwr_extra'] ) ) : array();
			}
			return array_values( array_intersect( HLWR_EXTRA_STANDAARD_UIT, (array) $waarde ) );
		},
	) );
} );
