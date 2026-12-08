<?php
/**
 * Beveiliging (sinds 1.6.0): drie deuren die een site van Het Labo niet nodig heeft.
 *
 * - bestanden_bewerken: de thema- en plugin-editor in wp-admin, zoals DISALLOW_FILE_EDIT in wp-config.php. Wie in
 *   wp-admin binnenraakt, kan anders meteen PHP schrijven. Installeren en bijwerken van plugins blijft werken.
 * - app_wachtwoorden: applicatiewachtwoorden (sinds WordPress 5.6), een tweede manier om in te loggen via de REST API
 *   en XML-RPC, buiten de gewone login en buiten tweestapsverificatie om.
 * - login_fouten: één algemene foutmelding bij een mislukte login, in plaats van "onbekende gebruikersnaam" of "het
 *   wachtwoord voor gebruiker X is onjuist", waaraan een aanvaller ziet welke namen bestaan.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'bestanden_bewerken' ) ) {
	// Hetzelfde effect als DISALLOW_FILE_EDIT: map_meta_cap weigert de drie rechten, dus ook beheerders zien de menu's
	// Weergave › Thema-editor en Plugins › Plugin-editor niet meer. Werkt ook als wp-config.php niets zegt.
	add_filter( 'map_meta_cap', function ( $caps, $cap ) {
		return in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ? array( 'do_not_allow' ) : $caps;
	}, 10, 2 );
}

if ( hlwr_uit( 'app_wachtwoorden' ) ) {
	// Ook bestaande applicatiewachtwoorden werken dan niet meer; ze blijven wel bewaard bij de gebruiker.
	add_filter( 'wp_is_application_passwords_available', '__return_false' );
}

if ( hlwr_uit( 'login_fouten' ) ) {
	// Na alle andere controles (prioriteit 99): enkel de fouten die verraden of een naam of adres bestaat, worden één
	// melding. Andere fouten (leeg veld, tweestapsverificatie, een geblokkeerd IP-adres) blijven zoals ze zijn.
	add_filter( 'authenticate', function ( $gebruiker ) {
		if ( is_wp_error( $gebruiker ) && array_intersect( $gebruiker->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new WP_Error( 'hlwr_login_mislukt', '<strong>Fout:</strong> de gebruikersnaam, het e-mailadres of het wachtwoord klopt niet.' );
		}
		return $gebruiker;
	}, 99 );
}
