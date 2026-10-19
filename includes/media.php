<?php
/**
 * Media: grote uploads niet verkleinen en SVG voor beheerders (vroeger het blok "Uploads" in functions/thema.php van het thema).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'grote_uploads' ) ) {
	// WordPress verkleint uploads groter dan 2560 px standaard (en bewaart het origineel apart); dat staat uit.
	add_filter( 'big_image_size_threshold', '__return_false' );
}

if ( hlwr_uit( 'svg_blokkade' ) ) {
	// SVG kan JavaScript bevatten: enkel wie de site beheert, mag ze opladen.
	add_filter( 'upload_mimes', function ( $mimes ) {
		if ( current_user_can( 'manage_options' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	} );

	// SVG's in de mediabibliotheek en als uitgelichte afbeelding op ware grootte tonen (ze hebben geen afmetingen).
	add_action( 'admin_head', function () {
		echo '<style>td.media-icon img[src$=".svg"], img[src$=".svg"].attachment-post-thumbnail { width: 100% !important; height: auto !important; }</style>';
	} );
}
