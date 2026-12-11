/**
 * Banner and popup edit screen: the link field (link dialog), tabs, rule
 * rows with page search, color pickers with the theme palette, the popup
 * image picker and the CSS editor.
 */
( function ( $ ) {
	'use strict';

	var config = window.bapAdmin || {};
	var i18n = config.i18n || {};
	var codeMirror = null;

	function debounce( fn, wait ) {
		var timer;
		return function () {
			var args = arguments;
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				fn.apply( null, args );
			}, wait );
		};
	}

	function decodeEntities( text ) {
		var el = document.createElement( 'textarea' );
		el.innerHTML = text;
		return el.value;
	}

	/* -------------------------------------------------------------------------
	 * Tabs
	 * ---------------------------------------------------------------------- */

	function initTabs( root ) {
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '.bap-tabs__tab' ) );
		var storageKey = root.getAttribute( 'data-storage-key' );

		function activate( tab, focus ) {
			tabs.forEach( function ( other ) {
				var selected = other === tab;
				var panel = document.getElementById( other.getAttribute( 'aria-controls' ) );
				other.classList.toggle( 'nav-tab-active', selected );
				other.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
				other.tabIndex = selected ? 0 : -1;
				panel.hidden = ! selected;
			} );
			if ( focus ) {
				tab.focus();
			}
			try {
				window.sessionStorage.setItem( storageKey, tab.getAttribute( 'data-tab' ) );
			} catch ( e ) {}
			// CodeMirror can't measure itself while hidden.
			if ( codeMirror && tab.getAttribute( 'data-tab' ) === 'style' ) {
				codeMirror.refresh();
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function () {
				activate( tab, false );
			} );
			tab.addEventListener( 'keydown', function ( event ) {
				var next = null;
				if ( event.key === 'ArrowRight' ) {
					next = tabs[ ( index + 1 ) % tabs.length ];
				} else if ( event.key === 'ArrowLeft' ) {
					next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
				}
				if ( next ) {
					event.preventDefault();
					activate( next, true );
				}
			} );
		} );

		// If the browser blocks saving because a field in a hidden tab is invalid, show that tab.
		var form = root.closest( 'form' );
		if ( form ) {
			form.addEventListener( 'invalid', function ( event ) {
				var panel = event.target.closest( '.bap-tabs__panel' );
				if ( panel && panel.hidden ) {
					activate( document.getElementById( panel.getAttribute( 'aria-labelledby' ) ), false );
				}
			}, true );
		}

		var saved = null;
		try {
			saved = window.sessionStorage.getItem( storageKey );
		} catch ( e ) {}
		var initial = tabs.filter( function ( tab ) {
			return tab.getAttribute( 'data-tab' ) === saved;
		} )[ 0 ] || tabs[ 0 ];
		activate( initial, false );
	}

	/* -------------------------------------------------------------------------
	 * Style: color pickers, image, custom CSS
	 * ---------------------------------------------------------------------- */

	function initColorPickers() {
		var palette = Array.isArray( config.palette ) && config.palette.length ? config.palette : false;
		$( '.bap-color-field' ).wpColorPicker( { palettes: palette } );
	}

	function initImageField() {
		var field = document.querySelector( '.bap-image-field' );
		if ( ! field || ! window.wp || ! window.wp.media ) {
			return;
		}

		var input = field.querySelector( '.bap-image-field__id' );
		var preview = field.querySelector( '.bap-image-field__preview' );
		var select = field.querySelector( '.bap-image-field__select' );
		var remove = field.querySelector( '.bap-image-field__remove' );
		var frame = null;

		function sync() {
			var has = !! input.value;
			select.textContent = select.getAttribute( has ? 'data-label-replace' : 'data-label-add' );
			remove.hidden = ! has;
		}

		select.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: i18n.chooseImage,
					button: { text: i18n.useImage },
					library: { type: 'image' },
					multiple: false,
				} );
				frame.on( 'select', function () {
					var image = frame.state().get( 'selection' ).first().toJSON();
					var size = image.sizes && ( image.sizes.medium || image.sizes.full );
					var img = document.createElement( 'img' );
					img.src = size ? size.url : image.url;
					img.alt = '';
					input.value = image.id;
					preview.innerHTML = '';
					preview.appendChild( img );
					sync();
				} );
			}
			frame.open();
		} );

		remove.addEventListener( 'click', function () {
			input.value = '';
			preview.innerHTML = '';
			sync();
			select.focus();
		} );
	}

	function initCodeEditor() {
		var textarea = document.getElementById( 'bap-style-custom-css' );
		if ( ! textarea || ! config.codeEditor || ! window.wp || ! window.wp.codeEditor ) {
			return;
		}
		codeMirror = window.wp.codeEditor.initialize( textarea, config.codeEditor ).codemirror;
	}

	/* -------------------------------------------------------------------------
	 * Link field (popup button or banner link): edited in the core
	 * "Insert/edit link" dialog, like ACF's link field. The dialog writes an <a>
	 * into a hidden textarea; we read the dialog's own fields back into ours.
	 * ---------------------------------------------------------------------- */

	function initLinkField() {
		var field = document.getElementById( 'bap-link-field' );
		if ( ! field || ! window.wpLink || ! document.getElementById( 'wp-link-wrap' ) ) {
			return; // Without the dialog, the plain inputs stay visible.
		}

		// Popups have button text; banners only have a link.
		var hasText = field.getAttribute( 'data-has-text' ) === '1';
		var textInput = field.querySelector( '.bap-link-field__text-input' );
		var urlInput = field.querySelector( '.bap-link-field__url-input' );
		var newTabInput = field.querySelector( '.bap-link-field__new-tab-input' );
		var textarea = document.getElementById( 'bap-link-textarea' );
		var summary = field.querySelector( '.bap-link-field__summary' );
		var preview = field.querySelector( '.bap-link-field__preview' );
		var editButton = field.querySelector( '.bap-link-field__edit' );
		var removeButton = field.querySelector( '.bap-link-field__remove' );

		function render() {
			var text = hasText ? textInput.value.trim() : '';
			var url = urlInput.value.trim();
			var has = !! ( text || url );
			var link = preview.querySelector( '.bap-link-field__url' );

			preview.hidden = ! has;
			if ( hasText ) {
				preview.querySelector( '.bap-link-field__text' ).textContent = text || i18n.noText;
			}
			link.textContent = url || i18n.noLink;
			if ( url ) {
				link.setAttribute( 'href', url );
			} else {
				link.removeAttribute( 'href' );
			}
			preview.querySelector( '.bap-link-field__new-tab' ).hidden = ! ( url && newTabInput.checked );
			editButton.textContent = editButton.getAttribute( has ? 'data-label-edit' : 'data-label-add' );
			removeButton.hidden = ! has;
		}

		editButton.addEventListener( 'click', function () {
			var previousEditor = window.wpActiveEditor;
			var wrap = $( '#wp-link-wrap' );

			textarea.value = '';
			window.wpLink.open( textarea.id, urlInput.value, hasText ? textInput.value : '' );

			// The dialog resets its fields for plain textareas, so fill them after opening.
			$( '#wp-link-url' ).val( urlInput.value );
			$( '#wp-link-text' ).val( hasText ? textInput.value : '' );
			$( '#wp-link-target' ).prop( 'checked', newTabInput.checked );
			if ( urlInput.value && window.wpLinkL10n ) {
				$( '#wp-link-submit' ).val( window.wpLinkL10n.update );
			}
			// Banners don't need link text: hide the dialog's text field.
			if ( ! hasText ) {
				wrap.removeClass( 'has-text-field' );
			}

			$( document ).one( 'wplink-close', function () {
				// An empty textarea means the dialog was cancelled.
				if ( textarea.value ) {
					urlInput.value = $( '#wp-link-url' ).val().trim();
					if ( hasText ) {
						textInput.value = $( '#wp-link-text' ).val().trim();
					}
					newTabInput.checked = $( '#wp-link-target' ).prop( 'checked' );
					textarea.value = '';
					render();
				}
				window.wpActiveEditor = previousEditor;
				window.setTimeout( function () {
					editButton.focus();
				} );
			} );
		} );

		removeButton.addEventListener( 'click', function () {
			if ( hasText ) {
				textInput.value = '';
			}
			urlInput.value = '';
			newTabInput.checked = false;
			render();
			editButton.focus();
		} );

		field.classList.add( 'has-dialog' );
		summary.hidden = false;
		render();
	}

	/* -------------------------------------------------------------------------
	 * Rules: rule rows
	 * ---------------------------------------------------------------------- */

	var rowCounter = 0;

	function initRules( box ) {
		var template = document.getElementById( 'bap-rule-template' );

		box.querySelectorAll( '.bap-rules' ).forEach( function ( group ) {
			var list = group.querySelector( '.bap-rules__list' );
			var empty = group.querySelector( '.bap-rules__empty' );

			function syncEmpty() {
				empty.hidden = list.children.length > 0;
			}

			group.querySelector( '.bap-rules__add' ).addEventListener( 'click', function () {
				var html = template.innerHTML
					.split( '__NAME__' ).join( group.getAttribute( 'data-name' ) )
					.split( '__INDEX__' ).join( 'new' + ( rowCounter++ ) );
				var holder = document.createElement( 'ul' );
				holder.innerHTML = html.trim();

				var row = holder.firstElementChild;
				list.appendChild( row );
				initRow( row );
				syncEmpty();
				row.querySelector( '.bap-rule__search' ).focus();
			} );

			list.addEventListener( 'click', function ( event ) {
				var button = event.target.closest( '.bap-rule__remove' );
				if ( button ) {
					button.closest( '.bap-rule' ).remove();
					syncEmpty();
				}
			} );

			list.querySelectorAll( '.bap-rule' ).forEach( initRow );
			syncEmpty();
		} );
	}

	function initRow( row ) {
		var type = row.querySelector( '.bap-rule__type' );
		var pageField = row.querySelector( '.bap-rule__page' );
		var prefixField = row.querySelector( '.bap-rule__prefix' );

		function syncType() {
			var isPrefix = type.value === 'prefix';
			pageField.hidden = isPrefix;
			prefixField.hidden = ! isPrefix;
		}

		type.addEventListener( 'change', function () {
			syncType();
			( type.value === 'prefix' ? prefixField.querySelector( 'input' ) : row.querySelector( '.bap-rule__search' ) ).focus();
		} );
		syncType();
		initSearch( row );
	}

	function initSearch( row ) {
		var input = row.querySelector( '.bap-rule__search' );
		var idField = row.querySelector( '.bap-rule__page-id' );
		var results = row.querySelector( '.bap-rule__results' );
		var request = 0;
		var items = [];
		var active = -1;

		function close() {
			results.hidden = true;
			results.innerHTML = '';
			input.setAttribute( 'aria-expanded', 'false' );
			items = [];
			active = -1;
		}

		function choose( item ) {
			idField.value = item.id;
			input.value = item.title;
			input.setAttribute( 'data-selected-id', item.id );
			input.setAttribute( 'data-selected-title', item.title );
			close();
		}

		function highlight( index ) {
			var options = results.querySelectorAll( '[role="option"]' );
			options.forEach( function ( option, i ) {
				option.classList.toggle( 'is-active', i === index );
			} );
			active = index;
			if ( options[ index ] ) {
				options[ index ].scrollIntoView( { block: 'nearest' } );
			}
		}

		function render() {
			results.innerHTML = '';

			if ( ! items.length ) {
				var none = document.createElement( 'li' );
				none.className = 'is-empty';
				none.textContent = i18n.noResults || 'No matching pages.';
				results.appendChild( none );
			}

			items.forEach( function ( item ) {
				var li = document.createElement( 'li' );
				var meta = document.createElement( 'span' );
				var path = '';
				try {
					path = new URL( item.url ).pathname;
				} catch ( e ) {
					path = item.url;
				}

				li.setAttribute( 'role', 'option' );
				li.textContent = item.title;
				meta.className = 'bap-rule__result-meta';
				meta.textContent = item.subtype + ' · ' + path;
				li.appendChild( meta );

				// mousedown, not click, so it fires before the input's blur.
				li.addEventListener( 'mousedown', function ( event ) {
					event.preventDefault();
					choose( item );
				} );
				results.appendChild( li );
			} );

			results.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			active = -1;
		}

		var search = debounce( function () {
			var term = input.value.trim();
			var current = ++request;

			if ( term.length < 2 ) {
				close();
				return;
			}

			window.wp.apiFetch( {
				path: '/wp/v2/search?type=post&per_page=10&search=' + encodeURIComponent( term ),
			} ).then( function ( found ) {
				if ( current !== request ) {
					return;
				}
				items = found.map( function ( item ) {
					return {
						id: item.id,
						title: decodeEntities( item.title ) || i18n.untitled || '(no title)',
						url: item.url,
						subtype: item.subtype,
					};
				} );
				render();
			} ).catch( close );
		}, 250 );

		input.addEventListener( 'input', function () {
			idField.value = '';
			search();
		} );

		input.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Enter' ) {
				// Never submit the post form from the search box.
				event.preventDefault();
				if ( items.length ) {
					choose( items[ active >= 0 ? active : 0 ] );
				}
			} else if ( event.key === 'ArrowDown' && items.length ) {
				event.preventDefault();
				highlight( Math.min( active + 1, items.length - 1 ) );
			} else if ( event.key === 'ArrowUp' && items.length ) {
				event.preventDefault();
				highlight( Math.max( active - 1, 0 ) );
			} else if ( event.key === 'Escape' ) {
				close();
			}
		} );

		// Leaving the box without choosing keeps the previous page.
		input.addEventListener( 'blur', function () {
			close();
			if ( ! idField.value ) {
				idField.value = input.getAttribute( 'data-selected-id' ) || '';
				input.value = input.getAttribute( 'data-selected-title' ) || '';
			}
		} );
	}

	/* -------------------------------------------------------------------------
	 * Init
	 * ---------------------------------------------------------------------- */

	$( function () {
		initLinkField();

		var box = document.getElementById( 'bap_settings' );
		if ( ! box ) {
			return;
		}
		initColorPickers();
		initImageField();
		initCodeEditor();
		initRules( box );
		box.querySelectorAll( '.bap-tabs' ).forEach( initTabs );
	} );
}( jQuery ) );
