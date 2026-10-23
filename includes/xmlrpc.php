<?php
/**
 * XML-RPC volledig uit (zoals Disable XML-RPC in Admin Site Enhancements): xmlrpc.php geeft een 403, geen methodes,
 * geen X-Pingback-header. De WordPress-app en Jetpack gebruiken XML-RPC; heeft de site die nodig, vink het onderdeel
 * dan uit onder Instellingen › Het Labo WP Reset.
 *
 * (Het onderdeel "Reacties via XML-RPC en REST API" haalt enkel de reactie- en pingbackmethodes weg; dit onderdeel
 * zet het hele endpoint uit.)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'xmlrpc' ) ) {
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', '__return_empty_array' );

	add_filter( 'wp_headers', function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	} );

	// Een aanvraag aan xmlrpc.php (de constante staat er al vóór WordPress laadt) stopt meteen met een 403.
	add_action( 'plugins_loaded', function () {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			exit( 'XML-RPC staat uit.' );
		}
	}, 1 );
}
