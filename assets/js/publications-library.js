/**
 * Publications Library Manager — JavaScript
 *
 * Responsibilities:
 *   1. Admin: WP Media uploader for the PDF field (jQuery, wp-admin only).
 *   2. Frontend: AJAX live search + AJAX pagination + list/grid view toggle.
 *
 * The frontend progressively enhances the server-rendered markup: with JS off,
 * the form submits normally and pagination links work as plain links.
 */

( function () {
	'use strict';

	/* ==================================================================
	   1. Admin — WP Media uploader for the PDF field.
	   ================================================================== */
	if ( typeof jQuery !== 'undefined' && typeof wp !== 'undefined' && wp.media ) {

		jQuery( function ( $ ) {

			var $urlInput  = $( '#plm_pdf_url' );
			var $idInput   = $( '#plm_pdf_id' );
			var $uploadBtn = $( '#plm_upload_pdf_button' );
			var $removeBtn = $( '#plm_remove_pdf_button' );
			var $preview   = $( '#plm_pdf_preview' );
			var frame;

			if ( ! $uploadBtn.length ) {
				return;
			}

			$uploadBtn.on( 'click', function ( e ) {
				e.preventDefault();

				if ( frame ) {
					frame.open();
					return;
				}

				frame = wp.media( {
					title:    'Select or Upload a PDF',
					button:   { text: 'Use this PDF' },
					library:  { type: 'application/pdf' },
					multiple: false
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					$urlInput.val( attachment.url );
					$idInput.val( attachment.id );
					$preview.show().find( 'a' ).attr( 'href', attachment.url ).text( attachment.url );
					$removeBtn.show();
				} );

				frame.open();
			} );

			$removeBtn.on( 'click', function ( e ) {
				e.preventDefault();
				$urlInput.val( '' );
				$idInput.val( '' );
				$preview.hide();
				$removeBtn.hide();
			} );
		} );
	}

	/* ==================================================================
	   2. Frontend — AJAX archive.
	   ================================================================== */
	document.addEventListener( 'DOMContentLoaded', function () {

		// Single publication: load the inline PDF iframe on wide screens ONLY.
		// Mobile browsers render PDFs inside an iframe inconsistently (some show
		// a placeholder "Open" button, some render it), so on phones we leave the
		// iframe unloaded and show the tap-to-read panel (see .plm-pdf-mobile).
		( function () {
			var frame = document.querySelector( '.plm-pdf-frame[data-src]' );
			if ( ! frame ) { return; }
			function loadFrame() {
				if ( window.matchMedia && window.matchMedia( '(min-width: 721px)' ).matches && ! frame.getAttribute( 'src' ) ) {
					frame.setAttribute( 'src', frame.getAttribute( 'data-src' ) );
				}
			}
			loadFrame();
			window.addEventListener( 'resize', loadFrame );
		} )();

		var wrappers = document.querySelectorAll( '.plm-wrapper' );
		Array.prototype.forEach.call( wrappers, initWrapper );

		function initWrapper( wrapper ) {

			var restUrl = wrapper.getAttribute( 'data-plm-rest' );
			if ( ! restUrl ) {
				return;
			}

			var cfg = {
				rest:       restUrl,
				nonce:      wrapper.getAttribute( 'data-plm-nonce' ) || '',
				category:   wrapper.getAttribute( 'data-plm-category' ) || '',
				perPage:    wrapper.getAttribute( 'data-plm-per-page' ) || '',
				orderby:    wrapper.getAttribute( 'data-plm-orderby' ) || 'menu_order date',
				order:      wrapper.getAttribute( 'data-plm-order' ) || 'ASC',
				pagination: wrapper.getAttribute( 'data-plm-pagination' ) || 'yes'
			};

			var results = wrapper.querySelector( '.plm-results' );
			var form    = wrapper.querySelector( '.plm-search-form' );
			var input   = wrapper.querySelector( '.plm-search-input' );
			var clearBt = wrapper.querySelector( '.plm-search-clear' );

			var state = {
				search: input ? input.value : '',
				paged:  1,
				req:    0        // request token to ignore stale responses
			};

			/* ---- View toggle (instant, CSS-only, remembered) ---- */
			var viewBtns = wrapper.querySelectorAll( '.plm-view-btn' );
			var STORE_KEY = 'plmView';

			function applyView( view, persist ) {
				view = ( view === 'grid' ) ? 'grid' : 'list';
				wrapper.classList.remove( 'plm-view-list', 'plm-view-grid' );
				wrapper.classList.add( 'plm-view-' + view );
				Array.prototype.forEach.call( viewBtns, function ( b ) {
					var active = b.getAttribute( 'data-view' ) === view;
					b.classList.toggle( 'is-active', active );
					b.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
				} );
				if ( persist ) {
					try { window.localStorage.setItem( STORE_KEY, view ); } catch ( e ) {}
				}
			}

			// Honour a stored preference on load.
			try {
				var stored = window.localStorage.getItem( STORE_KEY );
				if ( stored ) { applyView( stored, false ); }
			} catch ( e ) {}

			Array.prototype.forEach.call( viewBtns, function ( btn ) {
				btn.addEventListener( 'click', function () {
					applyView( btn.getAttribute( 'data-view' ), true );
				} );
			} );

			/* ---- AJAX fetch + render ---- */
			function setBusy( busy ) {
				if ( results ) {
					results.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
				}
				wrapper.classList.toggle( 'plm-is-loading', busy );
			}

			// Skeleton placeholders shown in the results area during a fetch
			// (search or pagination) — never a spinner in the search bar.
			function showSkeleton() {
				if ( ! results ) { return; }
				var n = wrapper.querySelectorAll( '.plm-card' ).length;
				if ( ! n ) { n = parseInt( cfg.perPage, 10 ) || 6; }
				n = Math.max( 1, Math.min( n, 12 ) );

				var card = '<article class="plm-card plm-skeleton" aria-hidden="true">'
					+ '<div class="plm-card-image"><div class="plm-sk plm-sk-cover"></div></div>'
					+ '<div class="plm-card-body">'
					+ '<div class="plm-sk plm-sk-line plm-sk-title"></div>'
					+ '<div class="plm-sk plm-sk-line"></div>'
					+ '<div class="plm-sk plm-sk-line short"></div>'
					+ '<div class="plm-sk plm-sk-btn"></div>'
					+ '</div></article>';

				var html = '<div class="plm-items">';
				for ( var i = 0; i < n; i++ ) { html += card; }
				html += '</div>';
				results.innerHTML = html;
			}

			function syncUrl() {
				if ( ! window.history || ! window.history.replaceState ) {
					return;
				}
				var params = new URLSearchParams( window.location.search );
				if ( state.search ) { params.set( 'plm_search', state.search ); } else { params.delete( 'plm_search' ); }
				if ( state.paged > 1 ) { params.set( 'plm_paged', state.paged ); } else { params.delete( 'plm_paged' ); }
				var qs = params.toString();
				window.history.replaceState( null, '', window.location.pathname + ( qs ? '?' + qs : '' ) + window.location.hash );
			}

			function fetchList( scrollTop ) {
				var token = ++state.req;
				setBusy( true );
				showSkeleton();

				var url = new URL( cfg.rest, window.location.origin );
				url.searchParams.set( 'search', state.search );
				url.searchParams.set( 'paged', state.paged );
				url.searchParams.set( 'category', cfg.category );
				if ( cfg.perPage ) { url.searchParams.set( 'per_page', cfg.perPage ); }
				url.searchParams.set( 'orderby', cfg.orderby );
				url.searchParams.set( 'order', cfg.order );
				url.searchParams.set( 'pagination', cfg.pagination );
				url.searchParams.set( 'base', window.location.origin + window.location.pathname );

				fetch( url.toString(), {
					headers: { 'X-WP-Nonce': cfg.nonce },
					credentials: 'same-origin'
				} )
					.then( function ( r ) { return r.json(); } )
					.then( function ( data ) {
						if ( token !== state.req ) { return; } // stale
						if ( data && typeof data.html === 'string' ) {
							results.innerHTML = data.html;
						}
						setBusy( false );
						syncUrl();
						if ( scrollTop ) {
							var top = wrapper.getBoundingClientRect().top + window.pageYOffset - 20;
							window.scrollTo( { top: top, behavior: 'smooth' } );
						}
					} )
					.catch( function () {
						if ( token !== state.req ) { return; }
						setBusy( false );
					} );
			}

			/* ---- Search input (debounced) ---- */
			var debounce;
			function onSearch() {
				state.search = input.value;
				state.paged  = 1;
				if ( clearBt ) { clearBt.classList.toggle( 'is-hidden', ! state.search ); }
				window.clearTimeout( debounce );
				debounce = window.setTimeout( function () { fetchList( false ); }, 280 );
			}

			if ( input ) {
				input.addEventListener( 'input', onSearch );
			}

			if ( form ) {
				// Enter should search via AJAX, not reload the page.
				form.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					window.clearTimeout( debounce );
					state.search = input ? input.value : '';
					state.paged  = 1;
					fetchList( false );
				} );
			}

			if ( clearBt ) {
				clearBt.addEventListener( 'click', function () {
					if ( input ) { input.value = ''; input.focus(); }
					state.search = '';
					state.paged  = 1;
					clearBt.classList.add( 'is-hidden' );
					fetchList( false );
				} );
			}

			/* ---- Delegated clicks inside the results region ---- */
			if ( results ) {
				results.addEventListener( 'click', function ( e ) {

					// On phones, "Read" opens the PDF directly (the detail
					// page inline reader does not work on mobile). On desktop
					// the link falls through to the detail page as normal.
					var readLink = e.target.closest ? e.target.closest( ".plm-btn-read[data-plm-read]" ) : null;
					if ( readLink && results.contains( readLink ) ) {
						if ( window.matchMedia && window.matchMedia( "(max-width: 720px)" ).matches ) {
							e.preventDefault();
							window.open( readLink.getAttribute( "data-plm-read" ), "_blank" );
						}
					return;
					}

					// Pagination.
					var pageLink = e.target.closest ? e.target.closest( '.plm-page[data-page]' ) : null;
					if ( pageLink && results.contains( pageLink ) ) {
						e.preventDefault();
						var p = parseInt( pageLink.getAttribute( 'data-page' ), 10 );
						if ( p && p !== state.paged ) {
							state.paged = p;
							fetchList( true );
						}
						return;
					}

					// "View all publications" button in the empty state.
					var clearInEmpty = e.target.closest ? e.target.closest( '.plm-clear-search' ) : null;
					if ( clearInEmpty && results.contains( clearInEmpty ) ) {
						e.preventDefault();
						if ( input ) { input.value = ''; }
						if ( clearBt ) { clearBt.classList.add( 'is-hidden' ); }
						state.search = '';
						state.paged  = 1;
						fetchList( false );
					}
				} );
			}
		}
	} );

} )();
