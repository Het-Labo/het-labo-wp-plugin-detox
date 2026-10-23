<?php
/**
 * Instellingen › Het Labo WP Reset: per onderdeel een vinkje. Aangevinkt = de plugin schakelt het uit (standaard alles).
 *
 * Opgeslagen wordt enkel wat terug aan staat (optie hlwr_terug_aan), zodat een onderdeel dat in een latere versie
 * bijkomt meteen aangevinkt is.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alle onderdelen per groep: sleutel => array( titel, uitleg ).
 *
 * @return array<string, array<string, array{0: string, 1: string}>>
 */
function hlwr_onderdelen() {
	return array(
		'Reacties'         => array(
			'reacties'        => array( 'Reacties en pingbacks', 'Overal gesloten, bestaande reacties niet meer getoond of geteld, leeg reactiesjabloon, geen script comment-reply.' ),
			'reacties_feeds'  => array( 'Reactiefeeds', 'Geen link in de &lt;head&gt;, de feed zelf geeft 403.' ),
			'reacties_api'    => array( 'Reacties via XML-RPC en REST API', 'Geen X-Pingback-header, geen pingback- en reactiemethodes in XML-RPC, geen route /wp/v2/comments.' ),
			'reacties_admin'  => array( 'Reacties in de admin', 'Menu Reacties en Instellingen › Discussie, de vakken Reacties en Discussie bij het bewerken, widget en dashboardblok Recente reacties, tellers en het ballonnetje in de adminbalk.' ),
		),
		'Editor'           => array(
			'blokeditor'      => array( 'Blokeditor (Gutenberg)', 'De klassieke editor voor alle berichttypes.' ),
			'blokwidgets'     => array( 'Blokwidgets', 'Het klassieke scherm Weergave › Widgets.' ),
		),
		'Frontend en head' => array(
			'blokstyles'      => array( 'Styles van blokken en theme.json', 'wp-block-library, global styles, classic-theme-styles, wp-components, de SVG-filters en core-block-supports.' ),
			'dashicons'       => array( 'Dashicons voor bezoekers', 'De icoonfont enkel nog voor wie ingelogd is (adminbalk).' ),
			'emoji'           => array( 'Emoji-script', 'Het inline script en de CSS, op de frontend, in embeds, in de admin, in feeds, e-mails en TinyMCE.' ),
			'feedlinks'       => array( 'Feedlinks in de head', 'De links naar de RSS-feeds van de site en van categorieën, tags en dergelijke. De feeds zelf blijven werken.' ),
			'headlinks'       => array( 'Overige links in de head', 'RSD, wlwmanifest, de REST-link, oEmbed-discovery en de shortlink.' ),
			'generator'       => array( 'Generator-tag', 'De meta-tag met de versie van WordPress.' ),
			'auto_sizes'      => array( 'Auto-sizes-CSS', 'De inline style voor afbeeldingen met sizes="auto" (WordPress 6.7 en later).' ),
			'jquery_migrate'  => array( 'jQuery Migrate', 'Op de frontend; jQuery zelf blijft.' ),
		),
		'Media'            => array(
			'grote_uploads'   => array( 'Grote uploads verkleinen', 'WordPress verkleint afbeeldingen groter dan 2560 px bij het opladen; uitgeschakeld blijft de afbeelding zoals ze is.' ),
			'svg_blokkade'    => array( 'Blokkering van SVG-uploads', 'Uitgeschakeld mogen beheerders (manage_options) SVG\'s opladen; andere gebruikers niet, want een SVG kan JavaScript bevatten.' ),
		),
		'XML-RPC'          => array(
			'xmlrpc'          => array( 'XML-RPC', 'Het hele endpoint xmlrpc.php (403), geen methodes en geen X-Pingback-header. Nodig voor de WordPress-app en Jetpack.' ),
		),
		'REST API'         => array(
			'rest_gebruikers' => array( 'Gebruikerslijst in de REST API', 'De routes /wp/v2/users enkel voor ingelogde gebruikers: een bezoeker ziet geen namen en slugs. De rest van de REST API blijft open.' ),
		),
	);
}

/**
 * Staat dit onderdeel uit (aangevinkt)? Alles wat niet bewust terug aangezet is, staat uit.
 *
 * @param string $sleutel Sleutel uit hlwr_onderdelen().
 * @return bool
 */
function hlwr_uit( $sleutel ) {
	static $terug_aan = null;
	if ( $terug_aan === null ) {
		$terug_aan = (array) get_option( 'hlwr_terug_aan', array() );
	}
	return ! in_array( $sleutel, $terug_aan, true );
}

add_action( 'admin_init', function () {
	register_setting( 'hlwr', 'hlwr_terug_aan', array(
		'type'              => 'array',
		'default'           => array(),
		// Het formulier stuurt de aangevinkte onderdelen; bewaard wordt de rest. Buiten het formulier (wp-cli, code) blijft de waarde zelf.
		'sanitize_callback' => function ( $waarde ) {
			$alle = array();
			foreach ( hlwr_onderdelen() as $onderdelen ) {
				$alle = array_merge( $alle, array_keys( $onderdelen ) );
			}
			if ( isset( $_POST['option_page'] ) && $_POST['option_page'] === 'hlwr' ) {
				$uit = isset( $_POST['hlwr_uit'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hlwr_uit'] ) ) : array();
				return array_values( array_diff( $alle, $uit ) );
			}
			return array_values( array_intersect( (array) $waarde, $alle ) );
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Het Labo WP Reset', 'Het Labo WP Reset', 'manage_options', 'het-labo-wp-reset', 'hlwr_instellingen_pagina' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( HLWR_PATH . 'het-labo-wp-reset.php' ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=het-labo-wp-reset' ) ) . '">Instellingen</a>' );
	return $links;
} );

/**
 * De pagina Instellingen › Het Labo WP Reset.
 *
 * @return void
 */
function hlwr_instellingen_pagina() {
	?>
	<div class="wrap">
		<h1>Het Labo WP Reset</h1>
		<p>Aangevinkt = uitgeschakeld door deze plugin. Vink een onderdeel uit om het terug aan te zetten zoals WordPress het standaard doet.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'hlwr' ); ?>
			<?php foreach ( hlwr_onderdelen() as $groep => $onderdelen ) : ?>
				<h2><?php echo esc_html( $groep ); ?></h2>
				<table class="form-table" role="presentation">
					<?php foreach ( $onderdelen as $sleutel => list( $titel, $uitleg ) ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $titel ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="hlwr_uit[]" value="<?php echo esc_attr( $sleutel ); ?>" <?php checked( hlwr_uit( $sleutel ) ); ?>>
									Uitschakelen
								</label>
								<p class="description"><?php echo wp_kses( $uitleg, array() ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
