/**
 * Het scherm Menu aanpassen (zie includes/menu.php): slepen in twee niveaus, in- en uitklappen, pijltjes voor het toetsenbord,
 * scheidingslijnen, en bij het opslaan de boom als JSON in het formulier.
 */
( function ( $ ) {
	'use strict';
	var $top = $( '#hlwr-menu' );
	var $formulier = $( '#hlwr-menu-formulier' );
	if ( ! $top.length || ! $.fn.sortable ) { return; }
	var gewijzigd = false;
	var bewaart = false;

	var lijnHtml = '<li class="hlwr-mi hlwr-lijn"><div class="hlwr-mi-rij"><span class="hlwr-greep dashicons dashicons-menu" aria-hidden="true"></span><span class="hlwr-mi-naam">Scheidingslijn</span><span class="hlwr-mi-knoppen">' +
		'<button type="button" class="button-link hlwr-op" aria-label="Scheidingslijn omhoog"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>' +
		'<button type="button" class="button-link hlwr-neer" aria-label="Scheidingslijn omlaag"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>' +
		'<button type="button" class="button-link hlwr-weg" aria-label="Scheidingslijn verwijderen"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button></span></div></li>';

	// Onder een hoofditem hoort geen hoofdmenu van WordPress, geen scheidingslijn en geen item dat zelf items heeft.
	function magOnder( $li ) {
		return ! $li.attr( 'data-top' ) && ! $li.hasClass( 'hlwr-lijn' ) && ! $li.children( '.hlwr-menu-sub' ).children().length;
	}

	var opties = {
		items: '> li',
		handle: '> .hlwr-mi-rij > .hlwr-greep',
		placeholder: 'hlwr-mi-plek',
		tolerance: 'pointer',
		distance: 4,
		start: function () { $( document.body ).addClass( 'hlwr-sleept' ); },
		stop: function ( e, ui ) {
			$( document.body ).removeClass( 'hlwr-sleept' );
			gewijzigd = true;
			// Een item dat in een leeg menu valt, mag niet meteen onzichtbaar worden: dat menu klapt open.
			var $ouder = ui.item.parent( '.hlwr-menu-sub' ).closest( '.hlwr-mi' );
			if ( $ouder.length ) { zetOpen( $ouder, true ); }
			telItems();
		},
		receive: function ( e, ui ) {
			if ( $( this ).hasClass( 'hlwr-menu-sub' ) && ! magOnder( ui.item ) ) {
				$( ui.sender ).sortable( 'cancel' );
			}
		}
	};
	$top.sortable( opties );
	$top.find( '.hlwr-menu-sub' ).sortable( opties );

	// Waar een item heen mag, wordt bij het vastnemen bepaald (vóór jQuery UI de lijsten opmeet): enkel naar zichtbare
	// lijsten. Een dichtgeklapt menu is geen doel, anders verdwijnt een gesleept item in een lijst die niemand ziet en
	// draait het slepen terug. Een hoofdmenu van WordPress en een scheidingslijn blijven in het hoofdmenu.
	document.addEventListener( 'mousedown', function ( e ) {
		var greep = e.target.closest && e.target.closest( '#hlwr-menu .hlwr-greep' );
		if ( ! greep ) { return; }
		var $li = $( greep ).closest( '.hlwr-mi' );
		var onder = magOnder( $li ) ? '#hlwr-menu > .hlwr-mi:not(.is-dicht) > .hlwr-menu-sub, #hlwr-menu > .hlwr-mi > .hlwr-menu-sub:empty' : '';
		$top.sortable( 'option', 'connectWith', onder || false );
		$top.find( '.hlwr-menu-sub' ).sortable( 'option', 'connectWith', '#hlwr-menu' + ( onder ? ', ' + onder : '' ) );
	}, true );

	// In- en uitklappen. Standaard is alles dicht; wat open stond bij het opslaan, staat na het herladen weer open.
	var SLEUTEL = 'hlwrMenuOpen';
	function zetOpen( $li, open ) {
		$li.toggleClass( 'is-dicht', ! open );
		$li.children( '.hlwr-mi-rij' ).find( '.hlwr-klap' ).attr( 'aria-expanded', open ? 'true' : 'false' );
	}
	// Na elke wijziging: welk hoofdmenu items heeft, en hoeveel.
	function telItems() {
		$top.children( 'li' ).not( '.hlwr-lijn' ).each( function () {
			var $li = $( this );
			var aantal = $li.children( '.hlwr-menu-sub' ).children( 'li' ).length;
			$li.toggleClass( 'heeft-items', aantal > 0 );
			$li.children( '.hlwr-mi-rij' ).find( '.hlwr-mi-aantal' ).text( aantal ? '(' + aantal + ')' : '' );
		} );
	}
	try {
		var open = JSON.parse( window.sessionStorage.getItem( SLEUTEL ) || '[]' );
		window.sessionStorage.removeItem( SLEUTEL );
		$top.children( 'li' ).each( function () {
			if ( open.indexOf( $( this ).attr( 'data-id' ) ) !== -1 ) { zetOpen( $( this ), true ); }
		} );
	} catch ( e ) {}
	$top.on( 'click', '.hlwr-klap', function () {
		var $li = $( this ).closest( '.hlwr-mi' );
		zetOpen( $li, $li.hasClass( 'is-dicht' ) );
	} );
	$( '#hlwr-menu-open, #hlwr-menu-dicht' ).on( 'click', function () {
		var open = this.id === 'hlwr-menu-open';
		$top.children( 'li' ).not( '.hlwr-lijn' ).each( function () { zetOpen( $( this ), open ); } );
	} );

	$top.on( 'click', '.hlwr-op, .hlwr-neer', function () {
		var $li = $( this ).closest( '.hlwr-mi' );
		var $doel = $( this ).hasClass( 'hlwr-op' ) ? $li.prev( '.hlwr-mi' ) : $li.next( '.hlwr-mi' );
		if ( ! $doel.length ) { return; }
		if ( $( this ).hasClass( 'hlwr-op' ) ) { $doel.before( $li ); } else { $doel.after( $li ); }
		gewijzigd = true;
		$( this ).trigger( 'focus' );
	} );
	$top.on( 'click', '.hlwr-weg', function () {
		$( this ).closest( '.hlwr-mi' ).remove();
		gewijzigd = true;
	} );
	$top.on( 'change', '.hlwr-mi-verberg', function () {
		$( this ).closest( '.hlwr-mi' ).toggleClass( 'is-verborgen', this.checked );
		gewijzigd = true;
	} );
	$top.on( 'input', '.hlwr-mi-titel', function () { gewijzigd = true; } );
	$( '#hlwr-menu-lijn' ).on( 'click', function () {
		$top.append( lijnHtml );
		gewijzigd = true;
	} );

	function lees( $li ) {
		var $rij = $li.children( '.hlwr-mi-rij' );
		return {
			id: $li.attr( 'data-id' ),
			titel: $.trim( $rij.find( '.hlwr-mi-titel' ).val() || '' ),
			verborgen: $rij.find( '.hlwr-mi-verberg' ).prop( 'checked' ) === true
		};
	}
	$formulier.on( 'submit', function ( e ) {
		var knop = e.originalEvent && e.originalEvent.submitter;
		bewaart = true;
		try {
			window.sessionStorage.setItem( SLEUTEL, JSON.stringify( $top.children( 'li' ).not( '.is-dicht' ).map( function () { return $( this ).attr( 'data-id' ); } ).get() ) );
		} catch ( err ) {}
		if ( knop && knop.name === 'hlwr_menu_herstel' ) {
			if ( ! window.confirm( 'Het menu terugzetten zoals WordPress het opbouwt? De volgorde, namen en verborgen items van hier gaan verloren.' ) ) {
				bewaart = false;
				e.preventDefault();
			}
			return;
		}
		var uit = [];
		$top.children( 'li' ).each( function () {
			var $li = $( this );
			if ( $li.hasClass( 'hlwr-lijn' ) ) { uit.push( { lijn: true } ); return; }
			var deel = lees( $li );
			deel.sub = [];
			$li.children( '.hlwr-menu-sub' ).children( 'li' ).each( function () { deel.sub.push( lees( $( this ) ) ); } );
			uit.push( deel );
		} );
		$( '#hlwr-menu-json' ).val( JSON.stringify( uit ) );
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( gewijzigd && ! bewaart ) { e.preventDefault(); e.returnValue = ''; }
	} );
} )( jQuery );
