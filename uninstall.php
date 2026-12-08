<?php
/**
 * Ruimt op wanneer de plugin via wp-admin verwijderd wordt: de eigen instelling en wat Plugin Update Checker bewaarde.
 * De plugin wijzigt verder niets in de database (bestaande reacties bleven altijd staan), dus meer valt er niet te wissen.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'hlwr_terug_aan' );
delete_option( 'hlwr_bewust_uit' );
delete_site_option( 'external_updates-het-labo-wp-reset' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-het-labo-wp-reset' );
