<?php
/**
 * Overbodige styles, emoji-scripts en links in de <head> weg (vroeger het blok "Opruimen" in functions/thema.php van het
 * thema, aangevuld met de frontend-opkuis van Disable Gutenberg).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'blokstyles' ) ) {
	// Styles van blokken, theme.json en WordPress-componenten: zonder blokeditor zijn ze niet nodig. Laat, om ook plugins te overrulen.
	add_action( 'wp_enqueue_scripts', function () {
		$styles = array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'wc-blocks-style', 'wp-components' );
		foreach ( $styles as $style ) {
			wp_dequeue_style( $style );
			wp_deregister_style( $style );
		}
	}, 100 );

	// Global styles en de SVG-filters van theme.json, en de inline style voor block supports onderaan de pagina.
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	add_action( 'wp_footer', function () {
		wp_dequeue_style( 'core-block-supports' );
	}, 5 );
}

if ( hlwr_uit( 'dashicons' ) ) {
	add_action( 'wp_enqueue_scripts', function () {
		if ( ! is_user_logged_in() ) {
			wp_dequeue_style( 'dashicons' );
		}
	}, 100 );
}

if ( hlwr_uit( 'emoji' ) ) {
	// Emoji: het lange inline script en zijn CSS, ook in embeds, feeds, e-mails en TinyMCE.
	add_action( 'init', function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'embed_head', 'print_emoji_detection_script' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter( 'tiny_mce_plugins', fn( $p ) => is_array( $p ) ? array_diff( $p, array( 'wpemoji' ) ) : array() );
	} );
	// In de admin pas op admin_init: WordPress haakt de admin-emoji pas na init in (wp-admin/includes/admin-filters.php).
	add_action( 'admin_init', function () {
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	} );
	add_filter( 'wp_resource_hints', function ( $urls, $rel ) {
		return $rel === 'dns-prefetch' ? array_diff( $urls, array( 'https://s.w.org' ) ) : $urls;
	}, 10, 2 );
}

// wp_head(): feeds, discovery, REST/oEmbed, shortlink, generator en de auto-sizes-CSS van WP 6.7+.
add_action( 'init', function () {
	if ( hlwr_uit( 'feedlinks' ) ) {
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
	}
	if ( hlwr_uit( 'headlinks' ) ) {
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	}
	if ( hlwr_uit( 'generator' ) ) {
		remove_action( 'wp_head', 'wp_generator' );
	}
	if ( hlwr_uit( 'auto_sizes' ) ) {
		remove_action( 'wp_head', 'wp_enqueue_img_auto_sizes_contain_css_fix', 0 ); // WP 6.9+
		remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );        // WP 6.7–6.8
	}
} );

if ( hlwr_uit( 'jquery_migrate' ) ) {
	// jQuery zonder jquery-migrate op de frontend (jQuery zelf blijft).
	add_action( 'wp_default_scripts', function ( $scripts ) {
		if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps ?? array(), array( 'jquery-migrate' ) );
		}
	} );
}
