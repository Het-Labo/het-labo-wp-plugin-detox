<?php
/**
 * Gebruikersnamen niet op te sommen voor bezoekers (sinds 1.5.0). Het onderdeel rest_gebruikers (includes/rest.php)
 * sluit de gebruikerslijst in de REST API af, maar WordPress geeft dezelfde namen ook langs twee andere wegen prijs:
 *
 * - /?author=1, /?author=2, …: WordPress stuurt door naar /author/<gebruikersnaam>/, dus wie de nummers afloopt, krijgt
 *   de slug van elke gebruiker (bij veel sites de inlognaam van een beheerder);
 * - /wp-sitemap-users-1.xml: de sitemap van WordPress zelf somt alle auteurspagina's op.
 *
 * De auteurspagina's zelf (/author/<naam>/) blijven werken: een thema dat naar de auteur linkt, breekt niet.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( hlwr_uit( 'auteur_opsomming' ) ) {
	// Een bezoeker die een auteur op nummer opvraagt, krijgt een 404 in plaats van de doorverwijzing naar de slug.
	// Vóór redirect_canonical (template_redirect 10). In wp-admin (de lijst Berichten gefilterd op auteur) geldt dit niet.
	add_action( 'template_redirect', function () {
		if ( is_user_logged_in() || ! isset( $_GET['author'] ) ) {
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}, 1 );
	add_filter( 'redirect_canonical', function ( $doel ) {
		return ( ! is_user_logged_in() && isset( $_GET['author'] ) ) ? false : $doel;
	} );

	// Geen gebruikers in de sitemap van WordPress.
	add_filter( 'wp_sitemaps_add_provider', function ( $provider, $naam ) {
		return 'users' === $naam ? false : $provider;
	}, 10, 2 );
}
