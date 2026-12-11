( function () {
	'use strict';

	var config = window.bapAnnouncements || {};

	/* -------------------------------------------------------------------------
	 * Banner placement
	 *
	 * Positions (data-position on #bap-banner):
	 *   top    Above the header; scrolls away with the page.
	 *   pinned Fixed to the top of the screen.
	 *   bottom Fixed to the bottom of the screen.
	 *
	 * The banner is taken out of the page flow and an invisible spacer keeps
	 * its room, so a theme that pads the page when its header turns fixed
	 * moves the spacer, not the banner. For top and pinned, fixed or sticky
	 * headers are moved down by the visible banner height. The live values
	 * are also on <html> as --bap-banner-height and --bap-banner-offset.
	 * ---------------------------------------------------------------------- */

	function findInsertTarget( banner ) {
		var target = null;
		if ( config.bannerTarget ) {
			try {
				target = document.querySelector( config.bannerTarget );
			} catch ( e ) {
				target = null; // invalid selector: fall through to defaults
			}
		}
		target = target
			|| document.querySelector( '.site-header' )
			|| document.querySelector( 'header' )
			|| document.querySelector( 'main' )
			|| document.body.firstElementChild;
		return target && target.parentNode && target !== banner ? target : null;
	}

	function placeBanner() {
		var banner = document.getElementById( 'bap-banner' );
		if ( ! banner ) {
			return;
		}

		var position = banner.getAttribute( 'data-position' ) || 'top';
		var spacer = document.createElement( 'div' );
		spacer.className = 'bap-banner-spacer';
		spacer.setAttribute( 'aria-hidden', 'true' );

		if ( position === 'bottom' ) {
			document.body.appendChild( banner );
			document.body.appendChild( spacer );
		} else {
			var target = findInsertTarget( banner );
			if ( target ) {
				target.parentNode.insertBefore( banner, target );
			}
			banner.parentNode.insertBefore( spacer, banner );
		}

		banner.classList.add( 'bap-banner--' + position );
		initLayout( banner, position, spacer );
	}

	// Theme headers are only moved if the theme anchors them at the top of the
	// screen (below the admin bar, if any), within this many pixels.
	var TOP_TOLERANCE = 2;
	var HEADER_SELECTOR = 'header, [role="banner"], .site-header, #masthead, #main-header, #brx-header, .elementor-location-header, .fl-theme-builder-header, [class*="sticky"], [class*="fixed"]';
	var MAX_CANDIDATES = 60;

	function initLayout( banner, position, spacer ) {
		var root = document.documentElement;
		var records = [];
		var frame = 0;
		var needsCollect = true;
		var anchor = null; // top position only: where the banner sits in the page

		function adminBarBottom() {
			var bar = document.getElementById( 'wpadminbar' );
			return bar ? Math.max( 0, bar.getBoundingClientRect().bottom ) : 0;
		}

		function isFixedish( style ) {
			return style.position === 'fixed' || style.position === 'sticky';
		}

		function recordFor( el ) {
			for ( var i = 0; i < records.length; i++ ) {
				if ( records[ i ].el === el ) {
					return records[ i ];
				}
			}
			return null;
		}

		function setTop( rec, value ) {
			if ( rec.el.style.top !== value ) {
				rec.el.style.top = value;
			}
			rec.ownStyle = rec.el.getAttribute( 'style' );
		}

		function restore( rec ) {
			if ( rec.written ) {
				setTop( rec, rec.inline );
				rec.written = '';
			}
		}

		function skip( el ) {
			return el === banner || el === spacer || banner.contains( el ) || el.contains( banner )
				|| el.closest( '#wpadminbar, dialog, .bap-no-offset' );
		}

		// Header candidates: header-like elements, and anything fixed or sticky
		// near the top of the document tree.
		function collect() {
			var found = [];
			function add( el ) {
				if ( found.length < MAX_CANDIDATES && found.indexOf( el ) === -1 && ! skip( el ) ) {
					found.push( el );
				}
			}
			try {
				document.querySelectorAll( HEADER_SELECTOR ).forEach( add );
			} catch ( e ) {}
			( function walk( parent, depth ) {
				for ( var child = parent.firstElementChild; child; child = child.nextElementSibling ) {
					if ( isFixedish( window.getComputedStyle( child ) ) ) {
						add( child );
					}
					if ( depth < 4 ) {
						walk( child, depth + 1 );
					}
				}
			}( document.body, 0 ) );

			records.forEach( function ( rec ) {
				if ( found.indexOf( rec.el ) === -1 ) {
					restore( rec );
				}
			} );
			records = found.map( function ( el ) {
				return recordFor( el ) || { el: el, inline: el.style.top, written: '', ownStyle: null, dirty: true, base: null, fixed: false, after: false, auto: false, shift: 0 };
			} );
			needsCollect = false;
		}

		// The theme's own top for an element (without ours), or null if it isn't
		// a fixed/sticky element anchored by its top.
		function readBase( rec ) {
			restore( rec );
			// Only headers after the banner in the page are "below" it.
			rec.after = !! ( banner.compareDocumentPosition( rec.el ) & 4 ); // Node.DOCUMENT_POSITION_FOLLOWING
			var style = window.getComputedStyle( rec.el );
			rec.fixed = style.position === 'fixed';
			rec.base = isFixedish( style ) && /px$/.test( style.top ) ? parseFloat( style.top ) : null;
			rec.auto = false;
			rec.shift = 0;
			if ( rec.fixed && rec.after && rec.base !== null && ! rec.el.style.top ) {
				readAutoTop( rec );
			}
			rec.dirty = false;
		}

		// Some builders (Beaver Themer, for one) fix the header without giving it
		// a top: it stays where it would sit in the page, which is below the
		// spacer, and a transform lifts it into place. Collapse the spacer for a
		// moment to see where the header sits without the banner.
		function readAutoTop( rec ) {
			var saved = spacer.style.height;
			spacer.style.height = '0px';
			var top = parseFloat( window.getComputedStyle( rec.el ).top );
			var shown = rec.el.getBoundingClientRect().top;
			spacer.style.height = saved;
			if ( Math.abs( top - rec.base ) > 0.5 ) {
				rec.auto = true;
				rec.base = top;
				rec.shift = shown - top; // what the theme's transform adds
			}
		}

		function qualifies( rec ) {
			var rect = rec.el.getBoundingClientRect();
			return rect.width >= window.innerWidth * 0.5
				&& rect.height > 0
				&& rect.height < window.innerHeight * 0.9; // not a full-screen menu or overlay
		}

		// Top of the banner's containing block, in page coordinates.
		function containerTop() {
			var parent = banner.offsetParent;
			if ( ! parent || ( parent === document.body && window.getComputedStyle( parent ).position === 'static' ) ) {
				return 0;
			}
			return parent.getBoundingClientRect().top + window.scrollY + parent.clientTop;
		}

		// Where the banner belongs (top position), measured at the top of the
		// page, where headers are in their starting state: the spacer's spot, or
		// the very top of the page if an always-fixed header covers that spot or
		// sits right on it (the theme pads the page for it).
		function measureAnchor() {
			var spot = spacer.getBoundingClientRect().top + window.scrollY;
			var covered = records.some( function ( rec ) {
				readBase( rec );
				return rec.after && rec.fixed && rec.base !== null && qualifies( rec )
					&& spot <= rec.el.getBoundingClientRect().bottom + TOP_TOLERANCE;
			} );
			anchor = covered ? ( parseFloat( window.getComputedStyle( root ).marginTop ) || 0 ) : spot;
		}

		function update() {
			frame = 0;
			if ( needsCollect ) {
				collect();
			}

			var height = banner.offsetHeight;
			var margins = window.getComputedStyle( banner );
			spacer.style.height = ( height + ( parseFloat( margins.marginTop ) || 0 ) + ( parseFloat( margins.marginBottom ) || 0 ) ) + 'px';
			root.style.setProperty( '--bap-banner-height', height + 'px' );

			if ( position === 'bottom' ) {
				root.style.setProperty( '--bap-banner-offset', '0px' );
				return;
			}

			var admin = adminBarBottom();
			var visible;

			if ( position === 'pinned' ) {
				banner.style.top = admin + 'px';
				visible = height;
			} else {
				// At the top of the page, (re)measure; further down, keep the last spot.
				if ( anchor === null || window.scrollY <= 1 ) {
					measureAnchor();
				}
				banner.style.top = ( anchor - containerTop() ) + 'px';
				visible = Math.max( 0, Math.min( height, banner.getBoundingClientRect().bottom - admin ) );
			}
			root.style.setProperty( '--bap-banner-offset', visible + 'px' );

			if ( config.offsetHeaders === false ) {
				return;
			}

			// Read everything first, then write.
			records.forEach( function ( rec ) {
				if ( rec.dirty ) {
					readBase( rec );
				}
			} );

			var wants = records.map( function ( rec ) {
				if ( ! rec.after || rec.base === null || ! qualifies( rec ) ) {
					return null;
				}
				var base = rec.base + rec.shift; // where the theme shows it
				if ( Math.abs( base - ( admin + height ) ) < TOP_TOLERANCE ) {
					// The theme already pushed it below the banner it measured on load
					// (and would leave a gap once the banner scrolls away).
					base = admin;
				} else if ( base > admin + TOP_TOLERANCE ) {
					return null; // anchored lower down: not a header at the top
				}
				return { top: base + visible - rec.shift };
			} );

			records.forEach( function ( rec, i ) {
				var want = wants[ i ];
				// If a parent is being moved, moving this too would double the offset.
				var parentMoved = records.some( function ( other, j ) {
					return j !== i && wants[ j ] && other.el.contains( rec.el );
				} );
				// A header without a top always needs one, or it drops below the spacer.
				if ( ! want || parentMoved || ( want.top === rec.base && ! rec.auto ) ) {
					restore( rec );
					return;
				}
				if ( ! rec.written ) {
					rec.inline = rec.el.style.top;
				}
				rec.written = want.top + 'px';
				setTop( rec, rec.written );
			} );
		}

		function schedule() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( update );
			}
		}

		function refresh() {
			needsCollect = true;
			records.forEach( function ( rec ) {
				rec.dirty = true;
			} );
			schedule();
		}

		// Themes switch headers to fixed with classes or inline styles as you
		// scroll; watch for that so the offset follows immediately.
		if ( window.MutationObserver && position !== 'bottom' ) {
			new window.MutationObserver( function ( mutations ) {
				mutations.forEach( function ( mutation ) {
					var el = mutation.target;
					var rec = recordFor( el );
					if ( rec ) {
						if ( mutation.attributeName === 'style' && el.getAttribute( 'style' ) === rec.ownStyle ) {
							return; // our own change
						}
						if ( rec.written && el.style.top !== rec.written ) {
							rec.inline = el.style.top; // the theme set its own top
							rec.written = '';
						}
						rec.dirty = true;
						schedule();
					} else if ( el !== spacer && ! banner.contains( el ) && /fixed|sticky/.test( el.getAttribute( mutation.attributeName ) || '' ) ) {
						needsCollect = true;
						schedule();
					}
				} );
			} ).observe( document.body, { attributes: true, attributeFilter: [ 'class', 'style' ], subtree: true } );
		}

		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', refresh );
		window.addEventListener( 'load', refresh );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( schedule ).observe( banner );
		}

		update();
	}

	function getCookie( name ) {
		var encodedName = encodeURIComponent( name ) + '=';
		var parts = document.cookie.split( ';' );
		for ( var i = 0; i < parts.length; i++ ) {
			var cookie = parts[ i ].trim();
			if ( cookie.indexOf( encodedName ) === 0 ) {
				return decodeURIComponent( cookie.substring( encodedName.length ) );
			}
		}
		return '';
	}

	function setCookie( name, value, minutes ) {
		var expires = '';
		if ( typeof minutes === 'number' && minutes > 0 ) {
			var date = new Date();
			date.setTime( date.getTime() + ( minutes * 60 * 1000 ) );
			expires = '; expires=' + date.toUTCString();
		}
		document.cookie = encodeURIComponent( name ) + '=' + encodeURIComponent( value ) + expires + '; path=/; SameSite=Lax';
	}

	/**
	 * Wire up one popup dialog. Returns null if it was dismissed recently,
	 * otherwise { delay, open }. onClosed runs once the dialog has closed.
	 */
	function preparePopup( popup, onClosed ) {
		var popupKey = popup.getAttribute( 'data-popup-key' );
		var dismissCookieKey = popupKey ? 'bap_popup_dismissed_' + popupKey : 'bap_popup_dismissed_default';
		var cookieMinutesAttr = parseInt( popup.getAttribute( 'data-cookie-minutes' ), 10 );
		var dismissCookieMinutes = ! isNaN( cookieMinutesAttr ) ? cookieMinutesAttr : 1440;

		if ( dismissCookieMinutes > 0 && getCookie( dismissCookieKey ) === '1' ) {
			return null;
		}

		var delay = parseInt( popup.getAttribute( 'data-popup-delay' ), 10 );
		delay = isNaN( delay ) ? 0 : delay;

		function openPopup() {
			if ( popup.open ) {
				return;
			}
			popup.showModal();
			document.body.classList.add( 'bap-popup-open' );
		}

		function closePopup() {
			if ( ! popup.open || popup.classList.contains( 'is-closing' ) ) {
				return;
			}

			var done = false;
			function finish() {
				if ( done ) {
					return;
				}
				done = true;
				popup.removeEventListener( 'transitionend', onTransitionEnd );
				/* Close the dialog before stripping .is-closing. Removing the class first
				   restores opacity/transform while [open] is still set — that caused a flash
				   after the exit animation. */
				popup.close();
				popup.classList.remove( 'is-closing' );
			}
			function onTransitionEnd( e ) {
				/* Dialog animates opacity + transform; wait until either has settled. */
				if ( e.target !== popup ) {
					return;
				}
				if ( e.propertyName !== 'opacity' && e.propertyName !== 'transform' ) {
					return;
				}
				finish();
			}

			popup.classList.add( 'is-closing' );
			popup.addEventListener( 'transitionend', onTransitionEnd );
			window.setTimeout( finish, 350 ); // fallback if transition doesn't fire
		}

		popup.addEventListener( 'close', function () {
			document.body.classList.remove( 'bap-popup-open' );
			if ( dismissCookieMinutes > 0 ) {
				setCookie( dismissCookieKey, '1', dismissCookieMinutes );
			}
			onClosed();
		} );

		/* Escape fires "cancel" and the browser closes the dialog instantly.
		   Take it over so Escape gets the same exit animation as the close button. */
		popup.addEventListener( 'cancel', function ( event ) {
			event.preventDefault();
			closePopup();
		} );

		popup.querySelectorAll( '[data-bap-close]' ).forEach( function ( trigger ) {
			trigger.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				closePopup();
			} );
		} );

		popup.addEventListener( 'click', function ( event ) {
			if ( event.target === popup ) {
				closePopup();
			}
		} );

		return { delay: delay, open: openPopup };
	}

	/**
	 * Show eligible popups one at a time: the next waits until the previous is closed.
	 */
	function setupPopups() {
		var queue = [];

		function next() {
			var item = queue.shift();
			if ( item ) {
				window.setTimeout( item.open, item.delay );
			}
		}

		document.querySelectorAll( 'dialog.bap-popup' ).forEach( function ( popup ) {
			var item = preparePopup( popup, next );
			if ( item ) {
				queue.push( item );
			}
		} );

		next();
	}

	function init() {
		placeBanner();
		setupPopups();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
