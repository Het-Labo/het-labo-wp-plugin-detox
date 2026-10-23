<?php
/**
 * REST API: de gebruikerslijst (/wp/v2/users en /wp/v2/users/<id>) is er enkel nog voor ingelogde gebruikers.
 *
 * Zonder dit toont WordPress aan iedereen de namen en slugs van de gebruikers, en bij veel sites is dat de inlognaam
 * van een beheerder. De rest van de REST API blijft open, want Contact Form 7, Rank Math en dergelijke hebben die nodig.
 * Zoals ASE's "REST API beperken", maar enkel voor de gebruikers. De blokeditor (ingelogd, met nonce) werkt gewoon.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'rest_gebruikers' ) ) {
	add_filter( 'rest_endpoints', function ( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( '/wp/v2/users' === $route || 0 === strpos( $route, '/wp/v2/users/' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	} );
}
