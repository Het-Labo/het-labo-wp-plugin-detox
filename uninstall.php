<?php
/**
 * Ruimt op wanneer de plugin via wp-admin verwijderd wordt: de eigen instelling en wat Plugin Update Checker bewaarde.
 * Bestaande reacties bleven altijd staan, en de gesleepte volgorde van items en termen blijft bij de inhoud.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'hlwr_terug_aan' );
delete_option( 'hlwr_bewust_uit' );
// De extra's (sinds 1.8.0). De gesleepte volgorde zelf (menu_order, term_order) blijft staan: ze hoort bij de inhoud.
delete_option( 'hlwr_extra_uit' );
delete_option( 'hlwr_extra_bewust_aan' );
delete_option( 'hlwr_menu' );
delete_option( 'hlwr_volgorde' );
delete_transient( 'hlwr_volgorde_kolom_ok' );
delete_site_option( 'external_updates-het-labo-wp-reset' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-het-labo-wp-reset' );
