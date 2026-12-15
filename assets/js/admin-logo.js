/* Výběr loga poskytovatele / sponzora přes knihovnu médií (wp.media). */
( function ( $ ) {
	'use strict';

	var ramec = null;

	function nastav( $pole, id, url ) {
		$pole.find( '.pp-logo-id' ).val( id || '' );
		var $nahled = $pole.find( '.pp-logo-nahled' ).empty();
		if ( url ) {
			$( '<img>', { src: url, alt: '' } ).appendTo( $nahled );
		}
		$pole.find( '.pp-logo-odebrat' ).prop( 'hidden', ! url );
	}

	$( document ).on( 'click', '.pp-logo-vybrat', function ( e ) {
		e.preventDefault();
		var $pole = $( this ).closest( '.pp-logo-pole' );

		ramec = wp.media( {
			title: ppLogo.titulek,
			button: { text: ppLogo.tlacitko },
			library: { type: 'image' },
			multiple: false
		} );

		ramec.on( 'select', function () {
			var priloha = ramec.state().get( 'selection' ).first().toJSON();
			// SVG (Safe SVG) nemá mezivelikosti — vzít přímo URL souboru.
			var url = ( priloha.sizes && priloha.sizes.medium ) ? priloha.sizes.medium.url : priloha.url;
			nastav( $pole, priloha.id, url );
		} );

		ramec.open();
	} );

	$( document ).on( 'click', '.pp-logo-odebrat', function ( e ) {
		e.preventDefault();
		nastav( $( this ).closest( '.pp-logo-pole' ), '', '' );
	} );

	// Formulář „Přidat“ se odesílá přes AJAX a WP pak vyčistí jen textová
	// pole — náhled loga a skryté ID je potřeba vyčistit ručně.
	$( document ).ajaxSuccess( function ( udalost, xhr, nastaveni ) {
		if ( nastaveni && typeof nastaveni.data === 'string' && nastaveni.data.indexOf( 'action=add-tag' ) !== -1 ) {
			$( '#addtag .pp-logo-pole' ).each( function () {
				nastav( $( this ), '', '' );
			} );
			$( '#addtag #pp-term-typ' ).val( 'dotace' );
		}
	} );
}( jQuery ) );
