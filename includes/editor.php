<?php
/**
 * Klassieke editor en klassieke widgets in plaats van de blokeditor (vroeger de plugin Disable Gutenberg, standaardinstellingen).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'blokeditor' ) ) {
	add_filter( 'use_block_editor_for_post_type', '__return_false', 100 );
	add_filter( 'use_block_editor_for_post', '__return_false', 100 );

	// De melding over de privacyverklaring staat in de blokeditor bovenaan; in de klassieke editor onder de titel.
	add_action( 'admin_init', function () {
		global $pagenow;
		if ( $pagenow === 'post.php' ) {
			remove_action( 'admin_notices', array( 'WP_Privacy_Policy_Content', 'notice' ) );
			add_action( 'edit_form_after_title', array( 'WP_Privacy_Policy_Content', 'notice' ) );
		}
	} );

	/*
	 * Tijdelijke oplossing uit de plugin Classic Editor voor Safari 18 (negatieve marge bij floats op het bewerkscherm).
	 * Zie https://core.trac.wordpress.org/ticket/62082. Weghalen zodra Safari het zelf goed doet.
	 */
	add_action( 'admin_print_styles', function () {
		$screen = get_current_screen();
		if ( $screen && $screen->base === 'post' ) {
			$clear = is_rtl() ? 'right' : 'left';
			echo '<style id="classic-editor-safari-18-temp-fix">_::-webkit-full-page-media, _:future, :root #post-body #postbox-container-2 { clear: ' . $clear . '; }</style>';
		}
	} );
}

if ( hlwr_uit( 'blokwidgets' ) ) {
	add_filter( 'use_widgets_block_editor', '__return_false' );
}
