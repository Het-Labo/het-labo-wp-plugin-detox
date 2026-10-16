<?php
/**
 * Reacties, pingbacks en trackbacks overal uit (vroeger de plugin Disable Comments met "Overal uitschakelen").
 *
 * Bestaande reacties blijven in de database staan, maar worden nergens meer getoond of geteld.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'reacties' ) ) {
	// Geen ondersteuning meer voor reacties en trackbacks op eender welk berichttype (ook CPT's die later registreren).
	add_action( 'wp_loaded', function () {
		foreach ( get_post_types() as $type ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	} );

	// Altijd gesloten, nooit iets te tonen of te tellen.
	add_filter( 'comments_open', '__return_false', 20 );
	add_filter( 'pings_open', '__return_false', 20 );
	add_filter( 'comments_array', '__return_empty_array', 20 );
	add_filter( 'get_comments_number', '__return_zero', 20 );
	add_filter( 'pre_option_default_pingback_flag', '__return_zero' );

	// Een thema dat toch comments_template() aanroept, krijgt een leeg sjabloon; ook het script voor "Beantwoorden" weg.
	add_filter( 'comments_template', function () {
		return HLWR_PATH . 'includes/leeg-reactiesjabloon.php';
	}, 20 );
	add_action( 'wp_enqueue_scripts', function () {
		wp_deregister_script( 'comment-reply' );
	}, 100 );
}

if ( hlwr_uit( 'reacties_feeds' ) ) {
	// Geen reactiefeeds: niet in de <head> en de feed zelf geeft 403 (vóór redirect_canonical).
	add_filter( 'feed_links_show_comments_feed', '__return_false' );
	add_action( 'template_redirect', function () {
		if ( is_comment_feed() ) {
			wp_die( esc_html__( 'Reacties staan uit.', 'het-labo-wp-reset' ), '', array( 'response' => 403 ) );
		}
	}, 9 );
}

if ( hlwr_uit( 'reacties_api' ) ) {
	// Geen pingback-header, geen reacties via XML-RPC of de REST API.
	add_filter( 'wp_headers', function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	} );
	add_filter( 'xmlrpc_methods', function ( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		foreach ( array_keys( $methods ) as $method ) {
			if ( stripos( $method, 'comment' ) !== false ) {
				unset( $methods[ $method ] );
			}
		}
		return $methods;
	} );
	add_filter( 'rest_endpoints', function ( $endpoints ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( strpos( $route, '/wp/v2/comments' ) === 0 ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	} );
}

if ( hlwr_uit( 'reacties_admin' ) ) {
	// Widget "Recente reacties" weg, ook zijn inline style die al bij het aanmaken van de widget werd ingepland.
	add_action( 'widgets_init', function () {
		unregister_widget( 'WP_Widget_Recent_Comments' );
		add_filter( 'show_recent_comments_widget_style', '__return_false' );
	} );

	// Adminbalk: het ballonnetje met reacties weg.
	add_action( 'admin_bar_menu', function ( $bar ) {
		$bar->remove_node( 'comments' );
	}, 999 );

	// Admin: menu Reacties en Instellingen › Discussie weg, en ook rechtstreeks niet meer bereikbaar.
	add_action( 'admin_menu', function () {
		global $pagenow;
		if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php', 'options-discussion.php' ), true ) ) {
			wp_die( esc_html__( 'Reacties staan uit.', 'het-labo-wp-reset' ), '', array( 'response' => 403 ) );
		}
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}, 9999 );

	// Bewerkscherm: de vakken Reacties en Discussie weg (WordPress toont Reacties nog zolang een bericht oude reacties heeft).
	add_action( 'add_meta_boxes', function () {
		foreach ( get_post_types() as $type ) {
			remove_meta_box( 'commentsdiv', $type, 'normal' );
			remove_meta_box( 'commentstatusdiv', $type, 'normal' );
		}
	}, 99 );

	// Dashboard en profiel: blok "Recente reacties" en de tellers en sneltoetsen voor reacties weg.
	add_action( 'wp_dashboard_setup', function () {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	} );
	$hlwr_reacties_css = function () {
		echo '<style>#dashboard_right_now .comment-count,#dashboard_right_now .comment-mod-count,#latest-comments,#welcome-panel .welcome-comments,.user-comment-shortcuts-wrap{display:none!important}</style>';
	};
	add_action( 'admin_print_styles-index.php', $hlwr_reacties_css );
	add_action( 'admin_print_styles-profile.php', $hlwr_reacties_css );
}
