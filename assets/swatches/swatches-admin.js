/**
 * Swatch image field on the attribute term screens: choose a picture from the
 * media library, or remove it.
 */
( function ( $ ) {
	'use strict';

	var text = window.imagintSwatchesAdmin || {};
	var frame = null;

	function box( el ) {
		return $( el ).closest( '.imagint-sw-field' );
	}

	$( document ).on( 'click', '.imagint-sw-field__choose', function ( e ) {
		e.preventDefault();
		var $box = box( this );

		frame = window.wp.media( {
			title: text.title || 'Choose the swatch picture',
			button: { text: text.button || 'Use this picture' },
			library: { type: 'image' },
			multiple: false
		} );

		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var url  = ( file.sizes && file.sizes.thumbnail ) ? file.sizes.thumbnail.url : file.url;
			$box.find( 'input[name="imagint_swatch_image"]' ).val( file.id );
			$box.find( '.imagint-sw-field__preview' ).empty().append( $( '<img>', { src: url, alt: '' } ).css( { width: '100%', height: '100%', objectFit: 'cover' } ) );
			$box.find( '.imagint-sw-field__remove' ).show();
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.imagint-sw-field__remove', function ( e ) {
		e.preventDefault();
		var $box = box( this );
		$box.find( 'input[name="imagint_swatch_image"]' ).val( '' );
		$box.find( '.imagint-sw-field__preview' ).empty();
		$( this ).hide();
	} );

	// After "Add new term" the form is cleared by WordPress: clear the picture too.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings && settings.data && String( settings.data ).indexOf( 'action=add-tag' ) > -1 ) {
			$( '.imagint-sw-field input[name="imagint_swatch_image"]' ).val( '' );
			$( '.imagint-sw-field__preview' ).empty();
			$( '.imagint-sw-field__remove' ).hide();
		}
	} );
}( window.jQuery ) );
