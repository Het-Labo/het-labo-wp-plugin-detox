<?php
/**
 * Markdown voor AI-agents (extra, sinds 1.9.0): wie met de header "Accept: text/markdown" om een pagina vraagt, krijgt op
 * hetzelfde adres de inhoud als Markdown. Een browser vraagt daar nooit om en krijgt dezelfde HTML als voorheen.
 *
 * - Vary: Accept op beide versies, zodat een cache ze uit elkaar houdt;
 * - een 404 blijft een 404, met een korte uitleg in Markdown en links naar de homepage, de sitemap en llms.txt;
 * - 406 als de aanvrager noch HTML noch Markdown aanvaardt; zonder Accept of met * / * komt gewoon HTML.
 *
 * De Markdown komt uit de pagina zoals het thema ze tekent (<main>), niet uit post_content: veel sites bouwen hun
 * pagina's uit secties en velden. Staat standaard uit (HLWR_EXTRA_STANDAARD_UIT in extras.php).
 * Afspraken: RFC 9110 §12, RFC 7763 en https://acceptmarkdown.com/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! hlwr_extra_aan( 'markdown' ) || ! class_exists( 'DOMDocument' ) ) {
	return;
}

require_once HLWR_PATH . 'includes/markdown-omzetting.php';

/**
 * De versie voor deze aanvraag: 'html', 'markdown' of '' (406).
 *
 * @return string
 */
function hlwr_markdown_versie() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) {
		return 'html';
	}
	$versie = hlwr_markdown_kies( isset( $_SERVER['HTTP_ACCEPT'] ) ? wp_unslash( $_SERVER['HTTP_ACCEPT'] ) : null );
	// Dat de pagina niet bestaat, zegt meer dan dat het formaat niet past.
	return '' === $versie && is_404() ? 'html' : $versie;
}

/**
 * De headers van een versie.
 *
 * @param string $versie Zie hlwr_markdown_versie().
 * @return void
 */
function hlwr_markdown_headers( $versie ) {
	if ( headers_sent() || 'html' === $versie ) {
		return;
	}
	if ( 'markdown' === $versie ) {
		header( 'Content-Type: text/markdown; charset=utf-8' );
		// Veel .htaccess-bestanden geven een type dat ze niet kennen een maand mee (ExpiresDefault), tenzij er al een Expires
		// staat. Wat WordPress of een plugin zelf koos (bijvoorbeeld no-store bij een 404), blijft.
		$al = strtolower( implode( "\n", headers_list() ) ) . "\n";
		if ( ! preg_match( '/^cache-control:/m', $al ) ) {
			header( 'Cache-Control: max-age=0' );
		}
		if ( ! preg_match( '/^expires:/m', $al ) ) {
			header( 'Expires: ' . gmdate( 'D, d M Y H:i:s' ) . ' GMT' );
		}
		return;
	}
	status_header( 406 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: no-store' );
}

/**
 * De tekst van een 404 in Markdown. In het Nederlands op een Nederlandstalige pagina, anders in het Engels.
 *
 * @return string
 */
function hlwr_markdown_404() {
	$nl    = 0 === strpos( determine_locale(), 'nl' );
	$links = array( home_url( '/' ) => 'Homepage' );

	// Rank Math, Yoast en llms.txt-plugins werken met een herschrijfregel, een gewoon bestand staat in de map van de site.
	$regels = implode( ' ', array_keys( (array) get_option( 'rewrite_rules', array() ) ) );
	$regels = str_replace( '\\', '', $regels );
	$map    = isset( $_SERVER['DOCUMENT_ROOT'] ) ? rtrim( $_SERVER['DOCUMENT_ROOT'], '/' ) : '';
	if ( false !== strpos( $regels, 'sitemap_index.xml' ) ) {
		$links[ home_url( '/sitemap_index.xml' ) ] = 'Sitemap';
	} elseif ( get_sitemap_url( 'index' ) && wp_sitemaps_get_server()->sitemaps_enabled() ) {
		$links[ get_sitemap_url( 'index' ) ] = 'Sitemap';
	}
	if ( false !== strpos( $regels, 'llms.txt' ) || ( '' !== $map && file_exists( $map . '/llms.txt' ) ) ) {
		$links[ home_url( '/llms.txt' ) ] = $nl ? 'llms.txt: overzicht van de site' : 'llms.txt: overview of the site';
	}
	/**
	 * De links onder een 404 in Markdown.
	 *
	 * @param array<string, string> $links Adres => tekst.
	 */
	$links = (array) apply_filters( 'hlwr_markdown_404_links', $links );

	$tekst = $nl
		? "# 404: pagina niet gevonden\n\nOp dit adres staat geen pagina. Ze is verplaatst of verwijderd, of er staat een fout in het adres. Zoek verder via:\n\n"
		: "# 404: page not found\n\nThere is no page at this address. It was moved or removed, or the address contains a mistake. Continue from:\n\n";
	foreach ( $links as $adres => $label ) {
		$tekst .= '- [' . $label . '](' . esc_url_raw( $adres ) . ")\n";
	}
	return $tekst;
}

/**
 * De uitvoer van het thema omzetten; het laatste wat er gebeurt voor de pagina naar de bezoeker gaat.
 *
 * @param string $html Wat het thema tekende.
 * @return string
 */
function hlwr_markdown_uitvoer( $html ) {
	$pad      = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$thuis    = preg_match( '#^https?://[^/]+#i', home_url( '/' ), $m ) ? $m[0] : '';
	$markdown = hlwr_html_naar_markdown( $html, $thuis . $pad );
	if ( '' === $markdown || headers_sent() ) {
		return $html; // liever de HTML, met haar eigen Content-Type, dan een leeg antwoord
	}
	hlwr_markdown_headers( 'markdown' );
	return $markdown;
}

// template_include komt pas als WordPress echt een sjabloon van het thema gaat tekenen: feeds, robots.txt, sitemaps,
// doorverwijzingen en alles wat een plugin zelf afhandelt, zijn dan al klaar en blijven zoals ze zijn.
add_filter( 'template_include', function ( $sjabloon ) {
	if ( is_embed() || ! $sjabloon ) {
		return $sjabloon;
	}
	if ( ! headers_sent() ) {
		header( 'Vary: Accept', false );
	}
	$versie = hlwr_markdown_versie();
	if ( 'html' === $versie || headers_sent() ) {
		return $sjabloon;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // een cacheplugin bewaart anders de Markdown voor de volgende browser
	}
	if ( '' === $versie || is_404() ) {
		hlwr_markdown_headers( $versie );
		echo '' === $versie
			? "This resource is available in:\n- text/html\n- text/markdown\n"
			: hlwr_markdown_404(); // phpcs:ignore WordPress.Security.EscapeOutput -- text/markdown, geen HTML
		return HLWR_PATH . 'includes/leeg-sjabloon.php';
	}
	ob_start( 'hlwr_markdown_uitvoer' );
	return $sjabloon;
}, PHP_INT_MAX );

// Bij HEAD stopt WordPress voor template_include. Zelfde headers als bij GET, voor dezelfde soort pagina's.
add_action( 'template_redirect', function () {
	if ( 'HEAD' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || headers_sent() ) {
		return;
	}
	if ( is_robots() || is_favicon() || is_feed() || is_trackback() || is_embed() ) {
		return;
	}
	header( 'Vary: Accept', false );
	hlwr_markdown_headers( hlwr_markdown_versie() );
}, PHP_INT_MAX );
