/**
 * Volgorde slepen in de lijstschermen van wp-admin (zie includes/volgorde.php).
 * Een rij aan de greep in de eerste kolom vastnemen en verslepen; na het loslaten gaat de nieuwe volgorde van de rijen op het scherm naar de server.
 */
( function ( $ ) {
	'use strict';
	var gegevens = window.hlwrVolgorde;
	var $lijst = $( '#the-list' );
	if ( ! gegevens || ! $lijst.length || ! $.fn.sortable ) { return; }

	function rijen() {
		return $lijst.children( 'tr' ).filter( function () {
			return this.id && this.id.indexOf( gegevens.voorvoegsel ) === 0;
		} );
	}
	if ( rijen().length < 2 ) { return; }

	$( document.body ).addClass( 'hlwr-sleepbaar' );
	$( '.tablenav.top' ).first().after( '<p class="hlwr-sleepuitleg">Sleep een rij aan het icoon <span class="dashicons dashicons-menu" aria-hidden="true"></span> om de volgorde te wijzigen.</p>' );

	function ids() {
		return rijen().map( function () {
			return parseInt( this.id.slice( gegevens.voorvoegsel.length ), 10 );
		} ).get();
	}
	function zeg( tekst, fout ) {
		if ( window.wp && wp.a11y && wp.a11y.speak ) { wp.a11y.speak( tekst, fout ? 'assertive' : 'polite' ); }
		$( '.hlwr-sleepmelding' ).remove();
		if ( fout ) {
			$( '.wp-header-end' ).first().after( $( '<div class="notice notice-error hlwr-sleepmelding"><p></p></div>' ).find( 'p' ).text( tekst ).end() );
		}
	}

	var vorige = ids();
	$lijst.sortable( {
		items: '> tr:not(.inline-edit-row):not(.no-items):not(.hidden)',
		axis: 'y',
		containment: 'parent',
		distance: 6,
		tolerance: 'pointer',
		handle: '.hlwr-greep',
		placeholder: 'hlwr-plek',
		helper: function ( e, $rij ) {
			// De cellen hun breedte laten houden terwijl de rij los van de tabel zweeft.
			var $kloon = $rij.clone();
			$rij.children().each( function ( i ) {
				$kloon.children().eq( i ).width( $( this ).width() );
			} );
			return $kloon.width( $rij.width() );
		},
		start: function ( e, ui ) {
			ui.placeholder.height( ui.item.height() ).html( '<td colspan="' + ui.item.children().length + '"></td>' );
			vorige = ids();
		},
		update: function () {
			var nieuw = ids();
			$lijst.addClass( 'hlwr-bezig' );
			$.post( window.ajaxurl, { action: 'hlwr_volgorde', nonce: gegevens.nonce, soort: gegevens.soort, type: gegevens.type, ids: nieuw } )
				.done( function ( antwoord ) {
					if ( ! antwoord || ! antwoord.success ) {
						terug( antwoord && antwoord.data && antwoord.data.melding );
						return;
					}
					zeg( 'De volgorde is bewaard.' );
					// Een lijst met onderliggende items (pagina's onder een pagina, subcategorieën): herladen, zodat
					// elk item weer onder zijn bovenliggende staat.
					if ( $lijst.find( '> tr[class*="level-"]:not(.level-0)' ).length ) { window.location.reload(); }
				} )
				.fail( function ( xhr ) {
					terug( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.melding );
				} )
				.always( function () { $lijst.removeClass( 'hlwr-bezig' ); } );
		}
	} );

	// Mislukt het bewaren, dan gaan de rijen terug naar waar ze stonden: het scherm mag niets tonen wat niet bewaard is.
	function terug( melding ) {
		$.each( vorige, function ( i, id ) { $lijst.append( $( '#' + gegevens.voorvoegsel + id ) ); } );
		zeg( melding || 'De volgorde kon niet bewaard worden. Probeer opnieuw.', true );
	}
} )( jQuery );
