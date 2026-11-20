<?php
/**
 * Het scherm Het Labo WP Reset (eigen item in het hoofdmenu sinds 1.5.0, vroeger onder Instellingen): per onderdeel
 * een schakelaar. Aan = de plugin schakelt het onderdeel uit (standaard alles).
 *
 * Opgeslagen wordt enkel wat terug aan staat (optie hlwr_terug_aan), zodat een onderdeel dat in een latere versie
 * bijkomt meteen aangevinkt is.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alle onderdelen per groep: sleutel => array( titel, uitleg, let op ). "Let op" is facultatief: wat een site kan
 * missen als het onderdeel uitgeschakeld is; het scherm toont het als waarschuwing bij het onderdeel.
 *
 * @return array<string, array<string, array{0: string, 1: string, 2?: string}>>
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
			'blokstyles'      => array( 'Styles van blokken en theme.json', 'wp-block-library, global styles, classic-theme-styles, wp-components, de SVG-filters en core-block-supports.', 'Ook de styles van WooCommerce-blokken (wc-blocks-style) vallen weg: gebruikt de site het winkelmandje of de kassa als blok, zet dit onderdeel dan terug aan.' ),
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
			'svg_blokkade'    => array( 'Blokkering van SVG-uploads', 'Uitgeschakeld mogen beheerders (manage_options) SVG\'s opladen; andere gebruikers niet.', 'Een SVG kan JavaScript bevatten en wordt niet opgeschoond: laad enkel bestanden op die je vertrouwt.' ),
		),
		'XML-RPC'          => array(
			'xmlrpc'          => array( 'XML-RPC', 'Het hele endpoint xmlrpc.php (403), geen methodes en geen X-Pingback-header.', 'De WordPress-app en Jetpack hebben XML-RPC nodig: gebruikt de site die, zet dit onderdeel dan terug aan.' ),
		),
		'Gebruikersnamen'  => array(
			'rest_gebruikers'  => array( 'Gebruikerslijst in de REST API', 'De routes /wp/v2/users enkel voor ingelogde gebruikers: een bezoeker ziet geen namen en slugs. De rest van de REST API blijft open.' ),
			'auteur_opsomming' => array( 'Auteurs op nummer en in de sitemap', 'Een bezoeker die /?author=1 opvraagt, krijgt een 404 in plaats van de doorverwijzing naar de gebruikersnaam, en de sitemap van WordPress somt geen gebruikers meer op. De auteurspagina\'s zelf blijven werken.' ),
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

const HLWR_PAGINA = 'het-labo-wp-reset';

// Een eigen item in het hoofdmenu (sinds 1.5.0), net onder Het Labo Tracking (81).
add_action( 'admin_menu', function () {
	$haak = add_menu_page( 'Het Labo WP Reset', 'Het Labo WP Reset', 'manage_options', HLWR_PAGINA, 'hlwr_instellingen_pagina', 'dashicons-image-rotate', 82 );
	add_action( 'admin_print_styles-' . $haak, 'hlwr_instellingen_opmaak' );
	add_action( 'admin_print_footer_scripts-' . $haak, 'hlwr_instellingen_script' );
} );

// Tot 1.5.0 stond het scherm onder Instellingen: bladwijzers en oude links sturen door.
add_action( 'admin_init', function () {
	global $pagenow;
	if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && HLWR_PAGINA === $_GET['page'] ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . HLWR_PAGINA ) );
		exit;
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( HLWR_PATH . 'het-labo-wp-reset.php' ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . HLWR_PAGINA ) ) . '">Instellingen</a>' );
	return $links;
} );

/**
 * De opmaak van het scherm, enkel op dat scherm geladen. Volgt het kleurenschema van de gebruiker
 * (--wp-admin-theme-color) en de vormentaal van wp-admin; werkt zonder JavaScript.
 *
 * @return void
 */
function hlwr_instellingen_opmaak() {
	?>
	<style id="hlwr-opmaak">
		.hlwr { --hlwr-accent: var(--wp-admin-theme-color, #2271b1); --hlwr-uit: #d63638; --hlwr-rand: #dcdcde; --hlwr-zacht: #646970; max-width: 960px; }
		.hlwr-kop { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; margin: 12px 0 4px; }
		.hlwr-kop h1 { padding: 0; margin: 0; }
		.hlwr-versie { color: var(--hlwr-zacht); font-size: 13px; }
		.hlwr-intro { max-width: 720px; margin: 4px 0 16px; color: #3c434a; font-size: 14px; }
		.hlwr-samenvatting { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; padding: 14px 18px; margin: 0 0 20px; background: #fff; border: 1px solid var(--hlwr-rand); border-left: 4px solid var(--hlwr-accent); border-radius: 4px; }
		.hlwr-samenvatting strong { font-size: 15px; }
		.hlwr-samenvatting .hlwr-acties { margin-left: auto; display: flex; flex-wrap: wrap; gap: 8px; }
		.hlwr-groep { margin: 0 0 20px; background: #fff; border: 1px solid var(--hlwr-rand); border-radius: 4px; }
		.hlwr-groepkop { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; padding: 12px 18px; border-bottom: 1px solid var(--hlwr-rand); background: #f6f7f7; border-radius: 4px 4px 0 0; }
		.hlwr-groepkop h2 { margin: 0; padding: 0; font-size: 14px; }
		.hlwr-groepstand { color: var(--hlwr-zacht); font-size: 12px; }
		.hlwr-groepkop .hlwr-acties { margin-left: auto; display: flex; gap: 12px; }
		.hlwr-groepkop .button-link { font-size: 12px; }
		.hlwr-rij { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: start; gap: 6px 18px; padding: 14px 18px; border-top: 1px solid #f0f0f1; }
		.hlwr-rij:first-of-type { border-top: 0; }
		.hlwr-rij.is-aan { background: #fcf9e8; }
		.hlwr-titel { display: block; margin: 0 0 2px; font-size: 14px; font-weight: 600; color: #1d2327; }
		.hlwr-uitleg { margin: 0; color: #50575e; }
		.hlwr-let { margin: 6px 0 0; padding-left: 10px; border-left: 3px solid #dba617; color: #50575e; }
		/* De stand staat enkel in beeld bij een onderdeel dat terug aan staat; bij een uitgeschakeld onderdeel zegt de rode
		   schakelaar het al (sinds 1.5.1). Voor schermlezers blijft de tekst er altijd. */
		.hlwr-stand { align-self: center; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.5; text-align: center; white-space: nowrap; background: #fcf0c8; color: #6e4b00; }
		.hlwr-rij:not(.is-aan) .hlwr-stand { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
		.hlwr-schakel { position: relative; align-self: center; display: inline-flex; flex: none; width: 40px; height: 22px; cursor: pointer; }
		.hlwr-schakel input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
		.hlwr-spoor { width: 100%; height: 100%; border-radius: 999px; background: #8c8f94; transition: background-color .15s; }
		.hlwr-spoor::after { content: ""; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .3); transition: transform .15s; }
		.hlwr-schakel input:checked + .hlwr-spoor { background: var(--hlwr-uit); }
		.hlwr-schakel input:checked + .hlwr-spoor::after { transform: translateX(18px); }
		.hlwr-schakel input:focus-visible + .hlwr-spoor { outline: 2px solid #1d2327; outline-offset: 2px; }
		.hlwr-balk { position: sticky; bottom: 0; z-index: 5; display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; padding: 12px 18px; margin: 0 0 20px; background: #fff; border: 1px solid var(--hlwr-rand); border-radius: 4px; box-shadow: 0 -2px 8px rgba(0, 0, 0, .06); }
		.hlwr-balk .hlwr-gewijzigd { color: #6e4b00; font-weight: 600; }
		.hlwr-balk .hlwr-gewijzigd[hidden] { display: none; }
		.hlwr-voet { color: var(--hlwr-zacht); font-size: 12px; }
		@media (prefers-reduced-motion: reduce) { .hlwr-spoor, .hlwr-spoor::after { transition: none; } }
		@media (max-width: 782px) {
			.hlwr-rij { grid-template-columns: minmax(0, 1fr) auto; }
			.hlwr-tekst { grid-column: 1 / -1; }
			.hlwr-stand { justify-self: start; }
			.hlwr-schakel { width: 48px; height: 26px; justify-self: end; }
			.hlwr-spoor::after { width: 20px; height: 20px; }
			.hlwr-schakel input:checked + .hlwr-spoor::after { transform: translateX(22px); }
			.hlwr-samenvatting .hlwr-acties, .hlwr-groepkop .hlwr-acties { margin-left: 0; }
		}
	</style>
	<?php
}

/**
 * Het script van het scherm: de stand per onderdeel en de tellers volgen de schakelaars meteen, "alles" per groep of
 * voor het hele scherm, en een waarschuwing bij wegklikken met onbewaarde wijzigingen. Zonder script werkt het
 * formulier ook: de schakelaars zijn gewone selectievakjes.
 *
 * @return void
 */
function hlwr_instellingen_script() {
	?>
	<script id="hlwr-script">
	( function () {
		var formulier = document.querySelector( '.hlwr form' );
		if ( ! formulier ) { return; }
		var vakken = Array.prototype.slice.call( formulier.querySelectorAll( 'input[name="hlwr_uit[]"]' ) );
		var begin = vakken.map( function ( v ) { return v.checked; } );
		var gewijzigd = formulier.querySelector( '.hlwr-gewijzigd' );
		var bewaard = false;

		function werkBij() {
			vakken.forEach( function ( vak ) {
				var rij = vak.closest( '.hlwr-rij' );
				rij.classList.toggle( 'is-aan', ! vak.checked );
				rij.querySelector( '.hlwr-stand' ).textContent = vak.checked ? 'Uitgeschakeld' : 'Staat aan (WordPress)';
			} );
			Array.prototype.forEach.call( formulier.querySelectorAll( '.hlwr-groep' ), function ( groep ) {
				var eigen = groep.querySelectorAll( 'input[name="hlwr_uit[]"]' );
				var uit = groep.querySelectorAll( 'input[name="hlwr_uit[]"]:checked' ).length;
				groep.querySelector( '.hlwr-groepstand' ).textContent = uit + ' van ' + eigen.length + ' uitgeschakeld';
			} );
			var totaal = vakken.filter( function ( v ) { return v.checked; } ).length;
			document.querySelector( '.hlwr-totaal' ).textContent = totaal + ' van ' + vakken.length + ' onderdelen uitgeschakeld';
			var anders = vakken.filter( function ( v, i ) { return v.checked !== begin[ i ]; } ).length;
			gewijzigd.hidden = anders === 0;
			gewijzigd.textContent = anders === 1 ? '1 wijziging nog niet bewaard' : anders + ' wijzigingen nog niet bewaard';
		}

		formulier.addEventListener( 'change', werkBij );
		formulier.addEventListener( 'click', function ( e ) {
			var knop = e.target.closest( '[data-hlwr-alles]' );
			if ( ! knop ) { return; }
			var bereik = knop.closest( '.hlwr-groep' ) || formulier;
			Array.prototype.forEach.call( bereik.querySelectorAll( 'input[name="hlwr_uit[]"]' ), function ( vak ) {
				vak.checked = knop.getAttribute( 'data-hlwr-alles' ) === 'uit';
			} );
			werkBij();
		} );
		formulier.addEventListener( 'submit', function () { bewaard = true; } );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( ! bewaard && ! gewijzigd.hidden ) { e.preventDefault(); e.returnValue = ''; }
		} );
		werkBij();
	} )();
	</script>
	<?php
}

/**
 * Het scherm Het Labo WP Reset.
 *
 * @return void
 */
function hlwr_instellingen_pagina() {
	$groepen = hlwr_onderdelen();
	$totaal  = 0;
	$uit     = 0;
	foreach ( $groepen as $onderdelen ) {
		foreach ( array_keys( $onderdelen ) as $sleutel ) {
			$totaal++;
			$uit += hlwr_uit( $sleutel ) ? 1 : 0;
		}
	}
	?>
	<div class="wrap hlwr">
		<div class="hlwr-kop">
			<h1>Het Labo WP Reset</h1>
			<span class="hlwr-versie">versie <?php echo esc_html( HLWR_VERSION ); ?></span>
		</div>
		<hr class="wp-header-end"><?php // hierna zet wp-admin de meldingen; anders belanden ze midden in de kop ?>
		<p class="hlwr-intro">Deze plugin schakelt onderdelen van WordPress uit die een site van Het Labo niet nodig heeft. Een rode schakelaar betekent dat het onderdeel <strong>uitgeschakeld</strong> is. Zet de schakelaar uit (grijs) om het onderdeel terug te laten werken zoals WordPress het standaard doet.</p>
		<?php settings_errors(); // buiten Instellingen toont WordPress "Instellingen opgeslagen" niet vanzelf ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'hlwr' ); ?>

			<div class="hlwr-samenvatting">
				<strong class="hlwr-totaal" aria-live="polite"><?php echo esc_html( $uit . ' van ' . $totaal . ' onderdelen uitgeschakeld' ); ?></strong>
				<span class="hlwr-acties">
					<button type="button" class="button" data-hlwr-alles="uit">Alles uitschakelen</button>
					<button type="button" class="button" data-hlwr-alles="aan">Alles terug aanzetten</button>
				</span>
			</div>

			<?php foreach ( $groepen as $groep => $onderdelen ) : ?>
				<?php
				$groep_uit = 0;
				foreach ( array_keys( $onderdelen ) as $sleutel ) {
					$groep_uit += hlwr_uit( $sleutel ) ? 1 : 0;
				}
				$groep_id = 'hlwr-groep-' . sanitize_title( $groep );
				?>
				<section class="hlwr-groep" aria-labelledby="<?php echo esc_attr( $groep_id ); ?>">
					<div class="hlwr-groepkop">
						<h2 id="<?php echo esc_attr( $groep_id ); ?>"><?php echo esc_html( $groep ); ?></h2>
						<span class="hlwr-groepstand"><?php echo esc_html( $groep_uit . ' van ' . count( $onderdelen ) . ' uitgeschakeld' ); ?></span>
						<?php if ( count( $onderdelen ) > 1 ) : ?>
							<span class="hlwr-acties">
								<button type="button" class="button-link" data-hlwr-alles="uit">Alles uit</button>
								<button type="button" class="button-link" data-hlwr-alles="aan">Alles aan</button>
							</span>
						<?php endif; ?>
					</div>
					<?php foreach ( $onderdelen as $sleutel => $onderdeel ) : ?>
						<?php
						$is_uit = hlwr_uit( $sleutel );
						$id     = 'hlwr-' . $sleutel;
						?>
						<div class="hlwr-rij<?php echo $is_uit ? '' : ' is-aan'; ?>">
							<div class="hlwr-tekst">
								<label class="hlwr-titel" for="<?php echo esc_attr( $id ); ?>" id="<?php echo esc_attr( $id ); ?>-titel"><?php echo esc_html( $onderdeel[0] ); ?></label>
								<p class="hlwr-uitleg" id="<?php echo esc_attr( $id ); ?>-uitleg"><?php echo wp_kses( $onderdeel[1], array() ); ?></p>
								<?php if ( ! empty( $onderdeel[2] ) ) : ?>
									<p class="hlwr-let"><strong>Let op:</strong> <?php echo wp_kses( $onderdeel[2], array() ); ?></p>
								<?php endif; ?>
							</div>
							<span class="hlwr-stand" id="<?php echo esc_attr( $id ); ?>-stand"><?php echo $is_uit ? 'Uitgeschakeld' : 'Staat aan (WordPress)'; ?></span>
							<span class="hlwr-schakel">
								<input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="hlwr_uit[]" value="<?php echo esc_attr( $sleutel ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-uitleg <?php echo esc_attr( $id ); ?>-stand" <?php checked( $is_uit ); ?>>
								<span class="hlwr-spoor" aria-hidden="true"></span>
							</span>
						</div>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>

			<div class="hlwr-balk">
				<?php submit_button( 'Wijzigingen bewaren', 'primary', 'submit', false ); ?>
				<span class="hlwr-gewijzigd" role="status" hidden></span>
			</div>
		</form>
		<p class="hlwr-voet">De plugin wist niets: bestaande reacties blijven in de database, en een onderdeel dat je terug aanzet, werkt meteen weer zoals voorheen.</p>
	</div>
	<?php
}
