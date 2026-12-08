<?php
/**
 * Snelheid en minder verkeer (sinds 1.6.0).
 *
 * - heartbeat: de Heartbeat API vraagt in elk open tabblad van wp-admin om de 15 tot 60 seconden iets aan
 *   admin-ajax.php. Op een gedeelde hosting telt dat op. Uitgeschakeld: niet meer op de voorkant, en in wp-admin om
 *   de 60 seconden. Automatisch opslaan en de melding "iemand anders bewerkt dit bericht" blijven werken.
 * - gravatar: geen avatars van gravatar.com (ook niet in de adminbalk). Sneller, en geen hash van het e-mailadres
 *   meer naar een derde partij (AVG).
 * - extra_formaten: bij een upload niet ook nog 768 px, 1536 px en 2048 px aanmaken. De formaten thumbnail, medium
 *   en large en het origineel blijven.
 * - pdf_voorbeelden: bij een PDF-upload geen afbeeldingen van de eerste pagina aanmaken.
 * - revisies: hoogstens 5 revisies per bericht of pagina.
 * - eigen_embeds: andere sites kunnen de pagina's van deze site niet insluiten (de route /embed/ en het
 *   oEmbed-endpoint voor de eigen site). YouTube, Vimeo en andere embeds in de eigen pagina's blijven werken.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'heartbeat' ) ) {
	// Voorkant: weg, behalve voor wie ingelogd is (sommige paginabouwers gebruiken hem daar).
	add_action( 'wp_enqueue_scripts', function () {
		if ( ! is_user_logged_in() ) {
			wp_deregister_script( 'heartbeat' );
		}
	}, 100 );
	// wp-admin: om de 60 seconden (het maximum van WordPress zelf is 120).
	add_filter( 'heartbeat_settings', function ( $instellingen ) {
		$instellingen['interval'] = 60;
		return $instellingen;
	} );
}

if ( hlwr_uit( 'gravatar' ) ) {
	// Hetzelfde als Instellingen › Discussie › Avatars tonen uit (dat scherm is weg als de reacties uitstaan).
	add_filter( 'pre_option_show_avatars', '__return_zero' );
}

if ( hlwr_uit( 'extra_formaten' ) ) {
	add_filter( 'intermediate_image_sizes_advanced', function ( $formaten ) {
		unset( $formaten['medium_large'], $formaten['1536x1536'], $formaten['2048x2048'] );
		return $formaten;
	} );
}

if ( hlwr_uit( 'pdf_voorbeelden' ) ) {
	add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array' );
}

if ( hlwr_uit( 'revisies' ) ) {
	// Een lager getal uit wp-config.php (WP_POST_REVISIONS) of 0 (geen revisies) blijft gelden.
	add_filter( 'wp_revisions_to_keep', function ( $aantal ) {
		// true (onbeperkt) zet WordPress zelf al om naar -1, maar een andere filter kan het nog teruggeven.
		return ( true === $aantal || $aantal < 0 || $aantal > 5 ) ? 5 : (int) $aantal;
	} );
}

if ( hlwr_uit( 'eigen_embeds' ) ) {
	// Het script dat ingesloten pagina's van deze site op hoogte brengt.
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	// /<pagina>/embed/ geeft een 404.
	add_action( 'template_redirect', function () {
		if ( is_embed() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}, 1 );
	// Het oEmbed-endpoint voor de eigen pagina's weg; /oembed/1.0/proxy (embeds van andere sites in de editor) blijft.
	add_filter( 'rest_endpoints', function ( $routes ) {
		unset( $routes['/oembed/1.0/embed'] );
		return $routes;
	} );
}
