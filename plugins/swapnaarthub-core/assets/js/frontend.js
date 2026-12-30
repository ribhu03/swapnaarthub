/**
 * Swapna Art Hub – Frontend JavaScript
 *
 * Handles gallery filtering, Load More (AJAX), contact form submission,
 * and smooth scroll within gallery pages.
 */
/* global sahFrontend, jQuery */
( function ( $ ) {
	'use strict';

	// =========================================================================
	// Gallery – category / status filter
	// =========================================================================

	var $gallery      = $( '.sah-gallery' );
	var activeFilter  = 'all';
	var activeStatus  = 'all';

	function applyFilters() {
		var $items = $gallery.find( '.sah-gallery__item' );

		$items.each( function () {
			var $item   = $( this );
			var catData = $item.data( 'category' ) || '';
			var status  = $item.data( 'status' ) || 'available';

			var catMatch = ( 'all' === activeFilter ) || ( catData.indexOf( activeFilter ) !== -1 );
			var statusMatch = ( 'all' === activeStatus ) || ( status === activeStatus );

			if ( catMatch && statusMatch ) {
				$item.removeClass( 'sah-hidden' );
			} else {
				$item.addClass( 'sah-hidden' );
			}
		} );
	}

	// Category filter buttons.
	$( document ).on( 'click', '.sah-filter-btn[data-filter]', function () {
		var $btn = $( this );
		activeFilter = $btn.data( 'filter' );

		$( '.sah-filter-btn[data-filter]' )
			.removeClass( 'sah-filter-btn--active' )
			.attr( 'aria-pressed', 'false' );

		$btn.addClass( 'sah-filter-btn--active' ).attr( 'aria-pressed', 'true' );

		applyFilters();
	} );

	// Status filter buttons.
	$( document ).on( 'click', '.sah-filter-status-btn[data-status-filter]', function () {
		var $btn      = $( this );
		var newStatus = $btn.data( 'status-filter' );

		if ( activeStatus === newStatus ) {
			// Toggle off.
			activeStatus = 'all';
			$( '.sah-filter-status-btn' )
				.removeClass( 'sah-filter-btn--active' )
				.attr( 'aria-pressed', 'false' );
		} else {
			activeStatus = newStatus;
			$( '.sah-filter-status-btn' )
				.removeClass( 'sah-filter-btn--active' )
				.attr( 'aria-pressed', 'false' );
			$btn.addClass( 'sah-filter-btn--active' ).attr( 'aria-pressed', 'true' );
		}

		applyFilters();
	} );

	// =========================================================================
	// Gallery – Load More (AJAX via REST API)
	// =========================================================================

	$( document ).on( 'click', '.sah-load-more', function () {
		var $btn      = $( this );
		var page      = parseInt( $btn.data( 'page' ), 10 );
		var category  = $btn.data( 'category' ) || '';
		var status    = $btn.data( 'status' ) || 'all';
		var limit     = parseInt( $btn.data( 'limit' ), 10 ) || 24;
		var orderby   = $btn.data( 'orderby' ) || 'date';
		var showPrice = $btn.data( 'show-price' ) || 'yes';

		$btn.prop( 'disabled', true ).text( sahFrontend.i18n.loading );

		var params = {
			page      : page,
			limit     : limit,
			orderby   : orderby,
			status    : status,
			show_price: showPrice
		};

		if ( category ) {
			params.category = category;
		}

		$.ajax( {
			url     : sahFrontend.restUrl,
			method  : 'GET',
			data    : params,
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', sahFrontend.restNonce );
			},
			success : function ( response ) {
				if ( response && response.artworks && response.artworks.length ) {
					var $grid = $( '#sah-gallery-grid' );
					var html  = '';

					response.artworks.forEach( function ( art ) {
						var soldBadge = art.is_sold
							? '<span class="sah-sold-badge" aria-label="Sold">SOLD</span>'
							: '';

						var pricePart = '';
						if ( 'yes' === showPrice ) {
							pricePart = art.is_sold
								? '<p class="sah-gallery__item-price"><span class="sah-price-sold">SOLD</span></p>'
								: '<p class="sah-gallery__item-price">' + art.price_html + '</p>';
						}

						var catStr = ( art.categories || [] ).join( ' ' );

						html += '<article class="sah-gallery__item' + ( art.is_sold ? ' sah-gallery__item--sold' : '' ) + '"'
							+ ' data-category="' + sahEscape( catStr ) + '"'
							+ ' data-status="' + sahEscape( art.status ) + '">'
							+ '<a href="' + sahEscape( art.permalink ) + '" class="sah-gallery__item-link">'
							+ '<div class="sah-gallery__item-image">'
							+ ( art.image_url ? '<img src="' + sahEscape( art.image_url ) + '" alt="' + sahEscape( art.title ) + '" class="sah-gallery__item-img">' : '' )
							+ soldBadge
							+ '</div>'
							+ '<div class="sah-gallery__item-info">'
							+ '<h3 class="sah-gallery__item-title">' + sahEscapeHtml( art.title ) + '</h3>'
							+ pricePart
							+ '</div>'
							+ '</a>'
							+ '</article>';
					} );

					$grid.append( html );

					// Update page number.
					$btn.data( 'page', page + 1 );

					if ( ! response.has_more ) {
						$btn.closest( '.sah-gallery__pagination' ).html(
							'<p class="sah-gallery__no-more">' + sahFrontend.i18n.noMore + '</p>'
						);
					} else {
						$btn.prop( 'disabled', false ).text( sahFrontend.i18n.loadMore );
					}
				} else {
					$btn.closest( '.sah-gallery__pagination' ).html(
						'<p class="sah-gallery__no-more">' + sahFrontend.i18n.noMore + '</p>'
					);
				}
			},
			error   : function () {
				$btn.prop( 'disabled', false ).text( sahFrontend.i18n.loadMore );
				sahShowFrontendNotice( sahFrontend.i18n.error, 'error' );
			}
		} );
	} );

	// =========================================================================
	// Contact form – AJAX submission
	// =========================================================================

	$( document ).on( 'submit', '#sah-contact-form', function ( e ) {
		e.preventDefault();

		var $form   = $( this );
		var $btn    = $form.find( '.sah-submit-btn' );
		var $label  = $btn.find( '.sah-btn-label' );
		var $loader = $btn.find( '.sah-btn-loading' );
		var $notice = $form.find( '.sah-form-notice' );

		$label.hide();
		$loader.show();
		$btn.prop( 'disabled', true );
		$notice.hide().removeClass( 'sah-form-notice--success sah-form-notice--error' );

		var data = {
			action            : 'sah_contact_form',
			sah_contact_nonce : $form.find( 'input[name="sah_contact_nonce"]' ).val(),
			sah_hp            : $form.find( 'input[name="sah_hp"]' ).val(),
			sah_name          : $form.find( '#sah_name' ).val(),
			sah_email         : $form.find( '#sah_email' ).val(),
			sah_subject       : $form.find( '#sah_subject' ).val(),
			sah_message       : $form.find( '#sah_message' ).val()
		};

		$.post( sahFrontend.ajaxUrl, data, function ( response ) {
			if ( response.success ) {
				$notice
					.addClass( 'sah-form-notice--success' )
					.text( response.data.message )
					.show();
				$form.find( 'input[type="text"], input[type="email"], textarea' ).val( '' );
			} else {
				$notice
					.addClass( 'sah-form-notice--error' )
					.text( response.data.message || sahFrontend.i18n.error )
					.show();
			}
		} )
		.fail( function () {
			$notice
				.addClass( 'sah-form-notice--error' )
				.text( sahFrontend.i18n.error )
				.show();
		} )
		.always( function () {
			$label.show();
			$loader.hide();
			$btn.prop( 'disabled', false );
		} );
	} );

	// =========================================================================
	// Smooth scroll
	// =========================================================================

	$( document ).on( 'click', 'a[href^="#sah-"]', function ( e ) {
		var target = $( this ).attr( 'href' );
		var $target = $( target );

		if ( $target.length ) {
			e.preventDefault();
			$( 'html, body' ).animate(
				{ scrollTop: $target.offset().top - 80 },
				400
			);
		}
	} );

	// =========================================================================
	// Lightbox init (if library present)
	// =========================================================================

	if ( typeof window.GLightbox !== 'undefined' ) {
		window.GLightbox( {
			selector : '.sah-gallery__item-link'
		} );
	}

	// =========================================================================
	// Utility
	// =========================================================================

	function sahEscape( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	function sahEscapeHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function sahShowFrontendNotice( msg, type ) {
		var $gallery = $( '.sah-gallery' );
		if ( ! $gallery.length ) {
			return;
		}

		var $notice = $( '<div>' )
			.addClass( 'sah-form-notice sah-form-notice--' + type )
			.text( msg )
			.css( { margin: '12px 0' } );

		$gallery.prepend( $notice );

		setTimeout( function () {
			$notice.fadeOut( 400, function () { $( this ).remove(); } );
		}, 5000 );
	}

} )( jQuery );
