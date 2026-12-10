<?php
/**
 * Plugin Name:       Het Labo WP Detox
 * Description:       Zet WordPress terug tot wat Het Labo nodig heeft: reacties en pingbacks volledig uit, de klassieke editor en klassieke widgets in plaats van de blokeditor, geen overbodige styles, emoji-scripts en links in de &lt;head&gt;, grote uploads onverkleind en SVG voor beheerders. Standaard staat alles uit; per onderdeel terug aan te zetten via Instellingen › WP Detox. Van Het Labo (tot 1.6.0: Het Labo WP Reset).
 * Version:           1.7.3
 * Author:            Nick De Jaeger, <a href="https://www.het-labo.be/">Het Labo</a>
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://github.com/Het-Labo/het-labo-wp-plugin-detox
 * Text Domain:       het-labo-wp-reset
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HLWR_VERSION', '1.7.3' );
define( 'HLWR_PATH', plugin_dir_path( __FILE__ ) );

/*
 * Updates uit de privé-repo Het-Labo/het-labo-wp-reset (Plugin Update Checker, vendor/): een nieuwe release op GitHub
 * verschijnt binnen het uur in Dashboard › Updates (meteen: Plugins › "Controleer op nieuwe versies"). Elke site heeft daarvoor in wp-config.php een GitHub-token met enkel leesrecht
 * op de repo's van Het Labo: define( 'HETLABO_GITHUB_TOKEN', '…' ). Zonder token ziet de site geen updates.
 */
// Enkel waar WordPress naar updates kijkt (wp-admin, WP-Cron, WP-CLI) en enkel met een token (sinds 1.5.0): op de voorkant
// kostte het laden van de bibliotheek elke paginaweergave tijd, en zonder token mislukte elk uur een aanroep naar GitHub.
if ( defined( 'HETLABO_GITHUB_TOKEN' ) && HETLABO_GITHUB_TOKEN && ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
	require_once HLWR_PATH . 'vendor/plugin-update-checker/plugin-update-checker.php';
	$hlwr_updates = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( 'https://github.com/Het-Labo/het-labo-wp-plugin-detox/', __FILE__, 'het-labo-wp-reset', 1 ); // elk uur
	$hlwr_updates->getVcsApi()->enableReleaseAssets( '/het-labo-wp-reset\.zip$/' );
	$hlwr_updates->setAuthentication( HETLABO_GITHUB_TOKEN );
}
// Zonder token: een melding onder de plugin in de lijst Plugins.
add_action( 'after_plugin_row_' . plugin_basename( __FILE__ ), function () {
	if ( defined( 'HETLABO_GITHUB_TOKEN' ) && HETLABO_GITHUB_TOKEN ) {
		return;
	}
	echo '<tr class="plugin-update-tr active"><td colspan="4" class="plugin-update colspanchange"><div class="update-message notice inline notice-warning notice-alt"><p><strong>Geen updates:</strong> deze site heeft geen <code>HETLABO_GITHUB_TOKEN</code> in <code>wp-config.php</code>, dus nieuwe versies verschijnen niet bij Dashboard › Updates. Zie de README van de plugin.</p></div></td></tr>';
} );

require_once HLWR_PATH . 'includes/instellingen.php';
require_once HLWR_PATH . 'includes/reacties.php';
require_once HLWR_PATH . 'includes/editor.php';
require_once HLWR_PATH . 'includes/opruimen.php';
require_once HLWR_PATH . 'includes/media.php';
require_once HLWR_PATH . 'includes/xmlrpc.php';
require_once HLWR_PATH . 'includes/rest.php';
require_once HLWR_PATH . 'includes/gebruikers.php';
require_once HLWR_PATH . 'includes/beveiliging.php';
require_once HLWR_PATH . 'includes/snelheid.php';
require_once HLWR_PATH . 'includes/admin.php';
require_once HLWR_PATH . 'includes/seo.php';
