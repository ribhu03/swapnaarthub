/**
 * Swapna Art Hub – Admin JavaScript
 *
 * Handles Mark as Sold / Restore AJAX, media uploader, inline stock edit,
 * video preview, unsaved-changes warning.
 */
/* global sahAdmin, wp, ajaxurl */
( function ( $ ) {
	'use strict';

	// =========================================================================
	// Mark as Sold
	// =========================================================================

	$( document ).on( 'click', '.sah-btn-sold, .sah-row-mark-sold', function ( e ) {
		e.preventDefault();

		var $btn       = $( this );
		var productId  = $btn.data( 'product-id' );

		if ( ! confirm( sahAdmin.confirmSold ) ) {
			return;
		}

		$btn.prop( 'disabled', true ).text( sahAdmin.i18n.saving );

		$.post(
			sahAdmin.ajaxUrl,
			{
				action     : 'sah_mark_sold',
				nonce      : sahAdmin.nonceSold,
				product_id : productId
			},
			function ( response ) {
				if ( response.success ) {
					// Update availability column badge.
					var $avail = $( '#sah-avail-' + productId );
					if ( $avail.length ) {
						$avail.replaceWith( response.data.badge_html );
					}

					// Swap button to Restore.
					$btn
						.removeClass( 'sah-btn-sold sah-row-mark-sold' )
						.addClass( 'sah-btn-restore sah-row-restore' )
						.text( sahAdmin.i18n.restore )
						.prop( 'disabled', false );

					sahShowInlineNotice( $btn, response.data.message, 'success' );
				} else {
					sahShowInlineNotice( $btn, response.data.message || sahAdmin.i18n.error, 'error' );
					$btn.prop( 'disabled', false ).text( sahAdmin.i18n.markAsSold );
				}
			}
		).fail( function () {
			sahShowInlineNotice( $btn, sahAdmin.i18n.error, 'error' );
			$btn.prop( 'disabled', false );
		} );
	} );

	// =========================================================================
	// Restore to Available
	// =========================================================================

	$( document ).on( 'click', '.sah-btn-restore, .sah-row-restore', function ( e ) {
		e.preventDefault();

		var $btn      = $( this );
		var productId = $btn.data( 'product-id' );

		if ( ! confirm( sahAdmin.confirmRestore ) ) {
			return;
		}

		$btn.prop( 'disabled', true ).text( sahAdmin.i18n.saving );

		$.post(
			sahAdmin.ajaxUrl,
			{
				action     : 'sah_restore_available',
				nonce      : sahAdmin.nonceRestore,
				product_id : productId
			},
			function ( response ) {
				if ( response.success ) {
					// Update availability column badge.
					var $avail = $( '#sah-avail-' + productId );
					if ( $avail.length ) {
						$avail.replaceWith( response.data.badge_html );
					}

					// Swap button back to Mark as Sold.
					$btn
						.removeClass( 'sah-btn-restore sah-row-restore' )
						.addClass( 'sah-btn-sold sah-row-mark-sold' )
						.text( sahAdmin.i18n.markAsSold )
						.prop( 'disabled', false );

					sahShowInlineNotice( $btn, response.data.message, 'success' );
				} else {
					sahShowInlineNotice( $btn, response.data.message || sahAdmin.i18n.error, 'error' );
					$btn.prop( 'disabled', false ).text( sahAdmin.i18n.restore );
				}
			}
		).fail( function () {
			sahShowInlineNotice( $btn, sahAdmin.i18n.error, 'error' );
			$btn.prop( 'disabled', false );
		} );
	} );

	// =========================================================================
	// AJAX form save
	// =========================================================================

	var formDirty = false;

	$( '#sah-artwork-form' ).on( 'change input', 'input, textarea, select', function () {
		formDirty = true;
	} );

	$( '#sah-artwork-form' ).on( 'submit', function ( e ) {
		e.preventDefault();

		var $form   = $( this );
		var $btn    = $( '#sah-save-btn' );
		var $label  = $btn.find( '.sah-btn-label' );
		var $loader = $btn.find( '.sah-btn-loading' );

		$label.hide();
		$loader.show();
		$btn.prop( 'disabled', true );

		var formData = new FormData( this );
		formData.append( 'action', 'sah_save_artwork' );
		formData.append( 'nonce', sahAdmin.nonceSave );

		$.ajax( {
			url         : sahAdmin.ajaxUrl,
			type        : 'POST',
			data        : formData,
			processData : false,
			contentType : false,
			success     : function ( response ) {
				if ( response.success ) {
					formDirty = false;
					sahShowAdminNotice( response.data.message, 'success' );

					// Redirect to edit page if creating a new artwork.
					if ( response.data.edit_url && ! $form.find( 'input[name="product_id"]' ).val() * 1 ) {
						window.location.href = response.data.edit_url;
					}
				} else {
					sahShowAdminNotice( response.data.message || sahAdmin.i18n.error, 'error' );
				}
			},
			error       : function () {
				sahShowAdminNotice( sahAdmin.i18n.error, 'error' );
			},
			complete    : function () {
				$label.show();
				$loader.hide();
				$btn.prop( 'disabled', false );
			}
		} );
	} );

	// Unsaved changes warning.
	$( window ).on( 'beforeunload', function () {
		if ( formDirty ) {
			return sahAdmin.unsavedChanges;
		}
	} );

	// Don't fire for submit.
	$( '#sah-artwork-form' ).on( 'submit', function () {
		formDirty = false;
	} );

	// =========================================================================
	// WP Media uploader – single image
	// =========================================================================

	var mediaFrame = null;

	$( document ).on( 'click', '.sah-upload-image', function ( e ) {
		e.preventDefault();

		var $btn      = $( this );
		var targetId  = $btn.data( 'target' );
		var previewId = $btn.data( 'preview' );

		mediaFrame = wp.media( {
			title    : sahAdmin.i18n.uploading,
			button   : { text : sahAdmin.i18n.useImage },
			multiple : false,
			library  : { type : 'image' }
		} );

		mediaFrame.on( 'select', function () {
			var attachment = mediaFrame.state().get( 'selection' ).first().toJSON();
			$( '#' + targetId ).val( attachment.id );

			var $preview = $( '#' + previewId );
			$preview.attr( 'src', attachment.url ).show();

			formDirty = true;

			// Show remove button.
			$btn.after( function () {
				if ( ! $btn.siblings( '.sah-remove-image' ).length ) {
					return $( '<button>' )
						.attr( 'type', 'button' )
						.addClass( 'button sah-remove-image' )
						.data( 'target', targetId )
						.data( 'preview', previewId )
						.text( 'Remove' );
				}
				return '';
			} );
		} );

		mediaFrame.open();
	} );

	$( document ).on( 'click', '.sah-remove-image', function ( e ) {
		e.preventDefault();

		var $btn      = $( this );
		var targetId  = $btn.data( 'target' );
		var previewId = $btn.data( 'preview' );

		$( '#' + targetId ).val( '' );
		$( '#' + previewId ).attr( 'src', '' ).hide();
		$btn.remove();

		formDirty = true;
	} );

	// =========================================================================
	// WP Media uploader – gallery (multiple images)
	// =========================================================================

	var galleryFrame = null;

	$( document ).on( 'click', '.sah-upload-gallery', function ( e ) {
		e.preventDefault();

		galleryFrame = wp.media( {
			title    : sahAdmin.i18n.selectImages,
			button   : { text : sahAdmin.i18n.useImages },
			multiple : true,
			library  : { type : 'image' }
		} );

		galleryFrame.on( 'select', function () {
			var selection = galleryFrame.state().get( 'selection' );
			var ids       = [];
			var $wrap     = $( '#sah-gallery-wrap' );

			// Preserve existing IDs.
			$wrap.find( '.sah-gallery-thumb' ).each( function () {
				ids.push( $( this ).data( 'id' ) );
			} );

			selection.each( function ( attachment ) {
				var att = attachment.toJSON();

				if ( ids.indexOf( att.id ) === -1 ) {
					ids.push( att.id );

					var $thumb = $( '<div>' )
						.addClass( 'sah-gallery-thumb' )
						.data( 'id', att.id )
						.attr( 'data-id', att.id );

					var imgSrc = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;

					$thumb.html(
						'<img src="' + imgSrc + '" alt="">'
						+ '<button type="button" class="sah-remove-gallery-image" data-id="' + att.id + '" title="Remove">×</button>'
					);

					$wrap.append( $thumb );
				}
			} );

			$( '#sah_gallery_ids' ).val( ids.join( ',' ) );
			formDirty = true;
		} );

		galleryFrame.open();
	} );

	$( document ).on( 'click', '.sah-remove-gallery-image', function ( e ) {
		e.preventDefault();

		var id    = $( this ).data( 'id' );
		var $wrap = $( '#sah-gallery-wrap' );

		$wrap.find( '[data-id="' + id + '"]' ).remove();

		// Rebuild IDs.
		var ids = [];
		$wrap.find( '.sah-gallery-thumb' ).each( function () {
			ids.push( $( this ).data( 'id' ) );
		} );
		$( '#sah_gallery_ids' ).val( ids.join( ',' ) );
		formDirty = true;
	} );

	// =========================================================================
	// Video URL validator + preview thumbnail
	// =========================================================================

	var videoTimer = null;

	$( '#sah_video_url' ).on( 'input', function () {
		clearTimeout( videoTimer );
		var url = $( this ).val().trim();

		videoTimer = setTimeout( function () {
			validateVideoUrl( url );
		}, 600 );
	} );

	function validateVideoUrl( url ) {
		var $preview = $( '#sah-video-preview' );
		$preview.empty();

		if ( ! url ) {
			return;
		}

		var youtubeMatch = url.match(
			/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/
		);

		var vimeoMatch = url.match( /vimeo\.com\/(\d+)/ );

		if ( youtubeMatch ) {
			var ytId  = youtubeMatch[1];
			var thumb = 'https://img.youtube.com/vi/' + ytId + '/mqdefault.jpg';
			$preview.html( '<img src="' + thumb + '" alt="YouTube preview"><span class="description"> YouTube video detected.</span>' );
		} else if ( vimeoMatch ) {
			$preview.html( '<span class="description">✓ Vimeo URL detected.</span>' );
		} else if ( url.length > 5 ) {
			$preview.html( '<span class="description" style="color:#d63638">⚠ URL does not appear to be YouTube or Vimeo.</span>' );
		}
	}

	// Trigger on page load if URL already set.
	if ( $( '#sah_video_url' ).val() ) {
		validateVideoUrl( $( '#sah_video_url' ).val() );
	}

	// =========================================================================
	// Inline stock quantity edit
	// =========================================================================

	$( document ).on( 'click', '.sah-edit-stock', function ( e ) {
		e.preventDefault();

		var pid     = $( this ).data( 'product-id' );
		var $display = $( '.sah-stock-display[data-product-id="' + pid + '"]' );
		var $input   = $( '.sah-inline-stock[data-product-id="' + pid + '"]' );

		$display.hide();
		$input.show().focus();
	} );

	$( document ).on( 'blur change', '.sah-inline-stock', function () {
		var $input  = $( this );
		var pid     = $input.data( 'product-id' );
		var qty     = parseInt( $input.val(), 10 );
		var $display = $( '.sah-stock-display[data-product-id="' + pid + '"]' );

		if ( isNaN( qty ) || qty < 0 ) {
			$input.hide();
			$display.show();
			return;
		}

		$.post(
			sahAdmin.ajaxUrl,
			{
				action     : 'sah_inline_stock',
				nonce      : sahAdmin.nonceStock,
				product_id : pid,
				quantity   : qty
			},
			function ( response ) {
				if ( response.success ) {
					$display.text( response.data.quantity );
				}
			}
		);

		$input.hide();
		$display.text( qty ).show();
	} );

	$( document ).on( 'keydown', '.sah-inline-stock', function ( e ) {
		if ( e.key === 'Enter' ) {
			$( this ).trigger( 'blur' );
		}
		if ( e.key === 'Escape' ) {
			var pid     = $( this ).data( 'product-id' );
			var $display = $( '.sah-stock-display[data-product-id="' + pid + '"]' );
			$( this ).hide();
			$display.show();
		}
	} );

	// =========================================================================
	// Utility functions
	// =========================================================================

	/**
	 * Show an inline notice next to a button.
	 *
	 * @param {jQuery} $el    Element to insert notice after.
	 * @param {string} msg    Notice text.
	 * @param {string} type   'success' or 'error'.
	 */
	function sahShowInlineNotice( $el, msg, type ) {
		var $old = $el.siblings( '.sah-inline-notice' );
		if ( $old.length ) {
			$old.remove();
		}

		var $notice = $( '<span>' )
			.addClass( 'sah-inline-notice sah-inline-notice--' + type )
			.text( msg );

		$el.after( $notice );

		setTimeout( function () {
			$notice.fadeOut( 400, function () { $( this ).remove(); } );
		}, 4000 );
	}

	/**
	 * Show an admin-style notice at the top of the content area.
	 *
	 * @param {string} msg   Notice text.
	 * @param {string} type  'success' or 'error'.
	 */
	function sahShowAdminNotice( msg, type ) {
		var $existing = $( '.sah-admin-ajax-notice' );
		if ( $existing.length ) {
			$existing.remove();
		}

		var noticeClass = 'success' === type ? 'notice-success' : 'notice-error';

		var $notice = $( '<div>' )
			.addClass( 'notice is-dismissible ' + noticeClass + ' sah-admin-ajax-notice' )
			.html( '<p>' + msg + '</p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss</span></button>' );

		$( '.wp-heading-inline, .sah-artwork-wrap h1' ).first().after( $notice );

		$notice.find( '.notice-dismiss' ).on( 'click', function () {
			$notice.fadeOut( 200, function () { $( this ).remove(); } );
		} );

		$( 'html, body' ).animate( { scrollTop: 0 }, 300 );
	}

} )( jQuery );
