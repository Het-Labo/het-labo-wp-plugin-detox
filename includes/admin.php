<?php
/**
 * Admin opruimen (sinds 1.6.0).
 *
 * - dashboard_nieuws: het dashboardblok "WordPress-evenementen en nieuws" (dashboard_primary), dat bij elk bezoek aan
 *   het dashboard nieuws en evenementen ophaalt bij wordpress.org.
 * - welkomstpaneel: het blok "Welkom bij WordPress" bovenaan het dashboard.
 * - beheerder_check: het scherm dat om de zes maanden na het inloggen vraagt of het beheerdersadres nog klopt.
 * - update_mails: geen mail na een geslaagde automatische update van WordPress, plugins of thema's. Een mislukte of
 *   kritieke update geeft nog altijd een mail.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'dashboard_nieuws' ) ) {
	add_action( 'wp_dashboard_setup', function () {
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	} );
}

if ( hlwr_uit( 'welkomstpaneel' ) ) {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	// Zonder inhoud zou het (lege) kader nog verschijnen: WordPress leest dan show_welcome_panel als 0. Niets wordt
	// bewaard; wie het onderdeel terug aanzet, ziet het paneel weer zoals voorheen.
	add_filter( 'get_user_metadata', function ( $waarde, $id, $sleutel ) {
		return 'show_welcome_panel' === $sleutel ? array( '0' ) : $waarde;
	}, 10, 3 );
}

if ( hlwr_uit( 'beheerder_check' ) ) {
	add_filter( 'admin_email_check_interval', '__return_zero' );
}

if ( hlwr_uit( 'update_mails' ) ) {
	// WordPress zelf: enkel de mail na een geslaagde update ('success') valt weg; 'fail', 'critical' en 'manual' blijven.
	add_filter( 'auto_core_update_send_email', function ( $verstuur, $soort ) {
		return 'success' === $soort ? false : $verstuur;
	}, 10, 2 );
	// Plugins en thema's: geen mail als alle updates in de reeks geslaagd zijn.
	$enkel_bij_fout = function ( $verstuur, $resultaten ) {
		foreach ( (array) $resultaten as $resultaat ) {
			if ( ! is_object( $resultaat ) || true !== $resultaat->result ) {
				return $verstuur;
			}
		}
		return false;
	};
	add_filter( 'auto_plugin_update_send_email', $enkel_bij_fout, 10, 2 );
	add_filter( 'auto_theme_update_send_email', $enkel_bij_fout, 10, 2 );
}
