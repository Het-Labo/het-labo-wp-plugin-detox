<?php
/**
 * SEO (sinds 1.6.0).
 *
 * - bijlagepaginas: de pagina die WordPress voor elke upload maakt (?attachment_id=… of /bericht/bestand/), stuurt
 *   door naar het bestand zelf. Vanaf WordPress 6.4 via de optie wp_attachment_pages_enabled, die ook de links naar
 *   die pagina's vervangt; daarnaast een eigen doorverwijzing, voor oudere versies en als een plugin de optie overschrijft.
 * - feeds (staat standaard aan, zie HLWR_STANDAARD_AAN): elke feed stuurt met een 301 door naar de gewone pagina
 *   (bericht, categorie, tag, auteur, anders de homepage), en de feedlinks in de <head> verdwijnen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'bijlagepaginas' ) ) {
	add_filter( 'pre_option_wp_attachment_pages_enabled', function () {
		return '0';
	} );
	add_action( 'template_redirect', function () {
		if ( ! is_attachment() ) {
			return;
		}
		$bestand = wp_get_attachment_url( get_queried_object_id() );
		if ( $bestand ) {
			wp_safe_redirect( $bestand, 301 );
			exit;
		}
	}, 1 );
}

if ( hlwr_uit( 'feeds' ) ) {
	remove_action( 'wp_head', 'feed_links', 2 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	// Na de 403 van de reactiefeeds (reacties.php, ook prioriteit 9) en vóór redirect_canonical (10).
	add_action( 'template_redirect', function () {
		if ( ! is_feed() ) {
			return;
		}
		$doel = '';
		if ( is_singular() ) {
			$doel = get_permalink( get_queried_object_id() );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_term_link( get_queried_object() );
			$doel = is_wp_error( $term ) ? '' : $term;
		} elseif ( is_author() ) {
			$doel = get_author_posts_url( get_queried_object_id() );
		} elseif ( is_post_type_archive() ) {
			$doel = get_post_type_archive_link( get_query_var( 'post_type' ) );
		}
		wp_safe_redirect( $doel ? $doel : home_url( '/' ), 301 );
		exit;
	}, 9 );
}
