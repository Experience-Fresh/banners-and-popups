( function () {
	'use strict';

	function moveBanner() {
		var banner = document.getElementById( 'bap-banner' );
		if ( ! banner ) {
			return;
		}

		var target = null;
		var custom = window.bapAnnouncements && window.bapAnnouncements.bannerTarget;
		if ( custom ) {
			try {
				target = document.querySelector( custom );
			} catch ( e ) {
				target = null; // invalid selector: fall through to defaults
			}
		}
		target = target
			|| document.querySelector( '.site-header' )
			|| document.querySelector( 'header' )
			|| document.querySelector( 'main' )
			|| document.body.firstElementChild;
		if ( target && target.parentNode && target !== banner ) {
			target.parentNode.insertBefore( banner, target );
		}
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
		moveBanner();
		setupPopups();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
