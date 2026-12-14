/**
 * HTML Page Publisher — admin screens.
 *
 * Everything here is an enhancement: without JavaScript every form still
 * posts and every tab is a link.
 *
 *  - Help button, copy buttons, confirm dialogs, row menus, notices
 *  - Pages list: filter, search, drop a file anywhere to publish it
 *  - New page: read the file, address from its title, files check, preview
 *  - Editor: tabs without reloading, one Save, CodeMirror, live link preview
 *  - AI assistants: app picker and application password
 */
( function () {
	'use strict';

	var L = window.htmlppL10n || {};
	var DB_NAME = 'htmlpp';
	var DB_STORE = 'drop';

	document.documentElement.classList.add( 'hp-js' );

	document.addEventListener( 'DOMContentLoaded', function () {
		initHelp();
		initCopy();
		initConfirm();
		initDialogs();
		initMenus();
		initAutosubmit();
		initDismiss();
		initReviewNotice();
		initDevice();
		initList();
		initStashDrop();
		initNewPage();
		initEditor();
		initAppPicker();
		initConnect();
	} );

	/* ------------------------------------------------------------ helpers */

	function $( selector, root ) {
		return ( root || document ).querySelector( selector );
	}

	function $$( selector, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) );
	}

	function submitForm( form ) {
		if ( typeof form.requestSubmit === 'function' ) {
			form.requestSubmit();
		} else {
			form.submit();
		}
	}

	function formatBytes( bytes ) {
		if ( ! bytes ) {
			return '0 B';
		}
		var units = [ 'B', 'KB', 'MB', 'GB' ];
		var i = Math.min( units.length - 1, Math.floor( Math.log( bytes ) / Math.log( 1024 ) ) );
		return parseFloat( ( bytes / Math.pow( 1024, i ) ).toFixed( i > 1 ? 1 : 0 ) ) + ' ' + units[ i ];
	}

	function sprintf( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var n = 0;
		return String( text || '' ).replace( /%(\d+\$)?([sd])/g, function ( _m, pos ) {
			var value = pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ n++ ];
			return value === undefined ? '' : value;
		} );
	}

	function slugify( text ) {
		return String( text || '' )
			.normalize( 'NFKD' )
			.replace( /[̀-ͯ]/g, '' )
			.toLowerCase()
			.replace( /&/g, ' and ' )
			.replace( /[^a-z0-9]+/g, '-' )
			.replace( /^-+|-+$/g, '' )
			.slice( 0, 60 )
			.replace( /-+$/, '' );
	}

	function filesFromDrop( e ) {
		return e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length ? e.dataTransfer.files : null;
	}

	function hasFiles( e ) {
		var types = e.dataTransfer && e.dataTransfer.types;
		return !! types && Array.prototype.indexOf.call( types, 'Files' ) !== -1;
	}

	/** Put File objects into a file input. */
	function setInputFiles( input, files ) {
		try {
			var dt = new DataTransfer();
			Array.prototype.forEach.call( files, function ( f ) {
				dt.items.add( f );
			} );
			input.files = dt.files;
			return true;
		} catch ( _e ) {
			return false;
		}
	}

	/** Make an element accept dropped files. */
	function dropTarget( el, onFiles ) {
		var depth = 0;
		el.addEventListener( 'dragenter', function ( e ) {
			if ( ! hasFiles( e ) ) {
				return;
			}
			e.preventDefault();
			depth++;
			el.classList.add( 'is-over' );
		} );
		el.addEventListener( 'dragover', function ( e ) {
			if ( hasFiles( e ) ) {
				e.preventDefault();
			}
		} );
		el.addEventListener( 'dragleave', function () {
			depth = Math.max( 0, depth - 1 );
			if ( ! depth ) {
				el.classList.remove( 'is-over' );
			}
		} );
		el.addEventListener( 'drop', function ( e ) {
			var files = filesFromDrop( e );
			depth = 0;
			el.classList.remove( 'is-over' );
			if ( ! files ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			onFiles( files );
		} );
	}

	/* -------------------------------------------- stash a file across pages */

	function openDb() {
		return new Promise( function ( resolve, reject ) {
			if ( ! window.indexedDB ) {
				reject( new Error( 'no idb' ) );
				return;
			}
			var req = window.indexedDB.open( DB_NAME, 1 );
			req.onupgradeneeded = function () {
				req.result.createObjectStore( DB_STORE );
			};
			req.onsuccess = function () {
				resolve( req.result );
			};
			req.onerror = function () {
				reject( req.error );
			};
		} );
	}

	function stashFile( file ) {
		return openDb().then( function ( db ) {
			return new Promise( function ( resolve, reject ) {
				var tx = db.transaction( DB_STORE, 'readwrite' );
				tx.objectStore( DB_STORE ).put( file, 'file' );
				tx.oncomplete = resolve;
				tx.onerror = function () {
					reject( tx.error );
				};
			} );
		} );
	}

	function takeStashedFile() {
		return openDb().then( function ( db ) {
			return new Promise( function ( resolve ) {
				var tx = db.transaction( DB_STORE, 'readwrite' );
				var store = tx.objectStore( DB_STORE );
				var req = store.get( 'file' );
				req.onsuccess = function () {
					store.delete( 'file' );
					resolve( req.result || null );
				};
				req.onerror = function () {
					resolve( null );
				};
			} );
		} );
	}

	/** Go to New page with this file. */
	function publishFile( file, newUrl ) {
		var url = newUrl + ( newUrl.indexOf( '?' ) === -1 ? '?' : '&' ) + 'hp_drop=1';
		stashFile( file ).then( function () {
			window.location.href = url;
		}, function () {
			window.location.href = newUrl;
		} );
	}

	/* --------------------------------------------------------------- help */

	function initHelp() {
		var header = $( '.hp-header' );
		var meta = document.getElementById( 'screen-meta' );
		if ( header && meta ) {
			header.after( meta );
		}
		$$( '[data-hp-help]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var link = document.getElementById( 'contextual-help-link' );
				if ( link ) {
					link.click();
					setTimeout( function () {
						btn.setAttribute( 'aria-expanded', link.getAttribute( 'aria-expanded' ) || 'false' );
					}, 400 );
				}
			} );
		} );
	}

	/* --------------------------------------------------------------- copy */

	var CHECK = '<svg class="hp-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

	function initCopy() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '[data-htmlpp-copy], [data-htmlpp-copy-text]' ) : null;
			if ( ! btn ) {
				return;
			}
			e.preventDefault();
			var text = btn.getAttribute( 'data-htmlpp-copy-text' );
			if ( null === text ) {
				var target = document.querySelector( btn.getAttribute( 'data-htmlpp-copy' ) );
				text = target ? target.textContent.trim() : '';
			}
			if ( ! text ) {
				return;
			}
			copyText( text, function () {
				var label = btn.querySelector( '.htmlpp-copy__label' );
				var icon = btn.classList.contains( 'hp-iconbtn' ) ? btn.querySelector( 'svg' ) : null;
				var before = label ? label.textContent : '';
				var iconBefore = icon ? icon.outerHTML : '';
				btn.classList.add( 'is-copied' );
				if ( label ) {
					label.textContent = L.copied || 'Copied';
				}
				if ( icon ) {
					icon.outerHTML = CHECK;
				}
				setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					if ( label ) {
						label.textContent = before;
					}
					var now = btn.querySelector( 'svg' );
					if ( icon && now ) {
						now.outerHTML = iconBefore;
					}
				}, 1500 );
			} );
		} );
	}

	function copyText( text, done ) {
		if ( navigator.clipboard && navigator.clipboard.writeText && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, function () {
				fallbackCopy( text );
				done();
			} );
			return;
		}
		fallbackCopy( text );
		done();
	}

	function fallbackCopy( text ) {
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.setAttribute( 'readonly', '' );
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild( ta );
		ta.select();
		try {
			document.execCommand( 'copy' );
		} catch ( _e ) {}
		document.body.removeChild( ta );
	}

	/* ---------------------------------------------------- confirm dialogs */

	var confirmDialog = null;

	function buildConfirm() {
		var dlg = document.createElement( 'dialog' );
		dlg.className = 'hp-dialog';
		dlg.setAttribute( 'aria-labelledby', 'hp-confirm-title' );
		dlg.innerHTML =
			'<form method="dialog" class="hp-dialog__box">' +
			'<h2 class="hp-dialog__title" id="hp-confirm-title"></h2>' +
			'<p class="hp-dialog__text"></p>' +
			'<div class="hp-dialog__buttons">' +
			'<button type="submit" value="cancel" class="hp-btn hp-btn--secondary"></button>' +
			'<button type="submit" value="ok" class="hp-btn"></button>' +
			'</div></form>';
		( $( '.wrap.hp' ) || document.body ).appendChild( dlg );
		return dlg;
	}

	function initConfirm() {
		if ( ! window.HTMLDialogElement ) {
			return;
		}
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target;
			if ( ! form.matches || ! form.matches( '[data-hp-confirm]' ) || form.getAttribute( 'data-hp-confirmed' ) ) {
				return;
			}
			e.preventDefault();
			confirmDialog = confirmDialog || buildConfirm();
			var title = $( '.hp-dialog__title', confirmDialog );
			var text = $( '.hp-dialog__text', confirmDialog );
			var cancel = $( 'button[value="cancel"]', confirmDialog );
			var ok = $( 'button[value="ok"]', confirmDialog );
			title.textContent = form.getAttribute( 'data-hp-confirm' );
			text.textContent = form.getAttribute( 'data-hp-confirm-body' ) || '';
			text.hidden = ! text.textContent;
			cancel.textContent = L.cancel || 'Cancel';
			ok.textContent = form.getAttribute( 'data-hp-confirm-ok' ) || L.confirm || 'Confirm';
			ok.className = 'hp-btn ' + ( form.hasAttribute( 'data-hp-confirm-danger' ) ? 'hp-btn--danger' : 'hp-btn--primary' );
			confirmDialog.returnValue = '';
			confirmDialog.onclose = function () {
				if ( 'ok' === confirmDialog.returnValue ) {
					form.setAttribute( 'data-hp-confirmed', '1' );
					submitForm( form );
				}
			};
			confirmDialog.showModal();
			cancel.focus();
		} );
	}

	/* ------------------------------------------------------------ dialogs */

	function initDialogs() {
		$$( '[data-hp-open]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var dlg = document.getElementById( btn.getAttribute( 'data-hp-open' ) );
				if ( dlg && dlg.showModal ) {
					dlg.showModal();
				}
			} );
		} );
		$$( '[data-hp-close]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var dlg = btn.closest( 'dialog' );
				if ( dlg ) {
					dlg.close();
				}
			} );
		} );
		// The editor's "Upload new version" file field.
		$$( '[data-hp-dialogfile]' ).forEach( function ( input ) {
			var zone = input.closest( '[data-hp-filedrop]' );
			var name = zone ? $( '[data-hp-dialogname]', zone ) : null;
			function show() {
				if ( name && input.files && input.files[ 0 ] ) {
					name.textContent = input.files[ 0 ].name + ' · ' + formatBytes( input.files[ 0 ].size );
				}
			}
			input.addEventListener( 'change', show );
			if ( zone ) {
				dropTarget( zone, function ( files ) {
					if ( setInputFiles( input, [ files[ 0 ] ] ) ) {
						show();
					}
				} );
			}
		} );
	}

	/* -------------------------------------------------------------- menus */

	function initMenus() {
		var menus = $$( '.hp-menu' );
		if ( ! menus.length ) {
			return;
		}
		menus.forEach( function ( menu ) {
			menu.addEventListener( 'toggle', function () {
				if ( menu.open ) {
					menus.forEach( function ( other ) {
						if ( other !== menu ) {
							other.open = false;
						}
					} );
				}
			} );
		} );
		document.addEventListener( 'click', function ( e ) {
			menus.forEach( function ( menu ) {
				if ( menu.open && ! menu.contains( e.target ) ) {
					menu.open = false;
				}
			} );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) {
				return;
			}
			menus.forEach( function ( menu ) {
				if ( menu.open ) {
					menu.open = false;
					$( 'summary', menu ).focus();
				}
			} );
		} );
	}

	/* -------------------------------------------- forms that submit alone */

	function initAutosubmit() {
		$$( '[data-hp-autosubmit] input[type="file"]' ).forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				if ( input.files && input.files.length ) {
					submitForm( input.closest( 'form' ) );
				}
			} );
		} );
		$$( '[data-hp-autosave]' ).forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				submitForm( input.closest( 'form' ) );
			} );
		} );
	}

	function initDismiss() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '[data-hp-dismiss]' ) : null;
			if ( btn ) {
				var notice = btn.closest( '.hp-notice' );
				if ( notice ) {
					notice.remove();
				}
			}
		} );
	}

	/**
	 * The review request: clicking "Leave a review" also records "done" in
	 * the background, so it never shows again.
	 */
	function initReviewNotice() {
		$$( '[data-htmlpp-dismiss]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function () {
				var url = link.getAttribute( 'data-htmlpp-dismiss' );
				if ( url && window.fetch ) {
					fetch( url, { credentials: 'same-origin', redirect: 'manual' } ).catch( function () {} );
				}
				var notice = link.closest( '.htmlpp-review-notice' );
				if ( notice ) {
					notice.remove();
				}
			} );
		} );
	}

	/* ------------------------------------------------------ device switch */

	function initDevice() {
		$$( '[data-hp-device]' ).forEach( function ( group ) {
			var scope = group.closest( '.hp-newpage__preview, .hp-panel' ) || document;
			var frame = $( '[data-hp-device-frame]', scope );
			$$( 'button', group ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					$$( 'button', group ).forEach( function ( b ) {
						b.classList.toggle( 'is-on', b === btn );
						b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
					} );
					if ( frame ) {
						frame.setAttribute( 'data-device', btn.getAttribute( 'data-device' ) );
					}
				} );
			} );
		} );
	}

	/* --------------------------------------------------------- pages list */

	function initList() {
		var rows = $$( '[data-hp-row]' );
		if ( ! rows.length ) {
			return;
		}
		var tabs = $$( '[data-hp-filter]' );
		var search = $( '[data-hp-search]' );
		var empty = $( '[data-hp-noresults]' );
		var emptyText = $( '[data-hp-noresults-text]' );
		var table = $( '.hp-pages' );
		var filter = 'all';

		function apply() {
			var q = search ? search.value.trim().toLowerCase() : '';
			var shown = 0;
			rows.forEach( function ( row ) {
				var okStatus = 'all' === filter || row.getAttribute( 'data-status' ) === filter ||
					-1 !== ( ' ' + ( row.getAttribute( 'data-tags' ) || '' ) + ' ' ).indexOf( ' ' + filter + ' ' );
				var okText = ! q || ( row.getAttribute( 'data-search' ) || '' ).indexOf( q ) !== -1;
				row.hidden = ! ( okStatus && okText );
				if ( ! row.hidden ) {
					shown++;
				}
			} );
			if ( empty ) {
				empty.hidden = shown > 0;
				if ( emptyText ) {
					emptyText.textContent = sprintf( L.noMatches || 'No pages match “%s”', q );
				}
			}
			if ( table ) {
				table.hidden = 0 === shown;
			}
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				filter = tab.getAttribute( 'data-hp-filter' );
				tabs.forEach( function ( t ) {
					t.classList.toggle( 'is-active', t === tab );
					t.setAttribute( 'aria-selected', t === tab ? 'true' : 'false' );
				} );
				apply();
			} );
		} );
		if ( search ) {
			search.addEventListener( 'input', apply );
		}
		var clear = $( '[data-hp-clear-search]' );
		if ( clear ) {
			clear.addEventListener( 'click', function () {
				search.value = '';
				filter = 'all';
				tabs.forEach( function ( t, i ) {
					t.classList.toggle( 'is-active', 0 === i );
				} );
				apply();
				search.focus();
			} );
		}
	}

	/**
	 * Pages list: drop an HTML file or ZIP anywhere to start a new page with
	 * it, and the first-run drop area.
	 */
	function initStashDrop() {
		var page = $( '[data-hp-dropanywhere]' );
		if ( ! page ) {
			return;
		}
		var newUrl = page.getAttribute( 'data-hp-dropanywhere' );
		var overlay = $( '[data-hp-dropoverlay]' );
		var depth = 0;

		function ok( file ) {
			return file && /\.(html?|zip)$/i.test( file.name );
		}

		window.addEventListener( 'dragenter', function ( e ) {
			if ( ! hasFiles( e ) ) {
				return;
			}
			depth++;
			if ( overlay ) {
				overlay.hidden = false;
			}
		} );
		window.addEventListener( 'dragleave', function () {
			depth = Math.max( 0, depth - 1 );
			if ( ! depth && overlay ) {
				overlay.hidden = true;
			}
		} );
		window.addEventListener( 'dragover', function ( e ) {
			if ( hasFiles( e ) ) {
				e.preventDefault();
			}
		} );
		window.addEventListener( 'drop', function ( e ) {
			var files = filesFromDrop( e );
			depth = 0;
			if ( overlay ) {
				overlay.hidden = true;
			}
			if ( ! files ) {
				return;
			}
			e.preventDefault();
			if ( ok( files[ 0 ] ) ) {
				publishFile( files[ 0 ], newUrl );
			}
		} );

		$$( '[data-hp-stash-input]' ).forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				if ( input.files && ok( input.files[ 0 ] ) ) {
					publishFile( input.files[ 0 ], newUrl );
				}
			} );
		} );
	}

	/* ----------------------------------------------------------- new page */

	function initNewPage() {
		var form = $( '[data-hp-new]' );
		if ( ! form ) {
			return;
		}
		var input = $( '[data-hp-file]', form );
		var drop = $( '[data-hp-filedrop]', form );
		var card = $( '[data-hp-filecard]', form );
		var chip = $( '[data-hp-filechip]', form );
		var nameEl = $( '[data-hp-filename]', form );
		var summaryEl = $( '[data-hp-filesummary]', form );
		var error = $( '[data-hp-fileerror]', form );
		var slug = $( '[data-hp-slug]', form );
		var urlSlug = $( '[data-hp-urlslug]', form );
		var taken = $( '[data-hp-taken]', form );
		var takenText = $( '[data-hp-takentext]', form );
		var overwrite = $( '[data-hp-overwrite]', form );
		var refsBox = $( '[data-hp-refs]', form );
		var refList = $( '[data-hp-reflist]', form );
		var refsHelp = $( '[data-hp-refshelp]', form );
		var statusHelp = $( '[data-hp-statushelp]', form );
		var submit = $( '[data-hp-submit]', form );
		var submitLabel = $( '[data-hp-submitlabel]', form );
		var frame = $( '[data-hp-preview]', form );
		var frameEmpty = $( '[data-hp-previewempty]', form );
		var frameNote = $( '[data-hp-previewnote]', form );

		var slugs = [];
		try {
			slugs = JSON.parse( form.getAttribute( 'data-slugs' ) || '[]' );
		} catch ( _e ) {}
		var zipOk = '1' === form.getAttribute( 'data-zip' );
		var locked = '1' === form.getAttribute( 'data-locked' );
		var exts = ( form.getAttribute( 'data-exts' ) || '' ).split( ',' );
		var slugTouched = '' !== slug.value;
		var state = { html: '', files: {}, refs: [], added: {}, token: 0 };
		var publishLabel = submitLabel ? submitLabel.textContent : '';

		/* Address. */
		function checkSlug() {
			var value = slug.value.trim();
			if ( urlSlug ) {
				urlSlug.textContent = value || 'your-page';
			}
			var isTaken = value && slugs.indexOf( value ) !== -1;
			taken.hidden = ! isTaken;
			if ( isTaken ) {
				takenText.textContent = locked ? L.takenLocked : sprintf( L.taken, value );
			} else if ( overwrite ) {
				overwrite.checked = false;
			}
			submit.disabled = !! isTaken && ( locked || ! ( overwrite && overwrite.checked ) );
		}
		slug.addEventListener( 'input', function () {
			slugTouched = true;
			var clean = slug.value.toLowerCase().replace( /[^a-z0-9-]+/g, '-' ).replace( /--+/g, '-' );
			if ( clean !== slug.value ) {
				slug.value = clean;
			}
			checkSlug();
		} );
		slug.addEventListener( 'blur', function () {
			slug.value = slug.value.replace( /^-+|-+$/g, '' );
			checkSlug();
		} );
		if ( overwrite ) {
			overwrite.addEventListener( 'change', checkSlug );
		}
		checkSlug();

		/* Live or draft. */
		$$( '[data-hp-status]', form ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				var draft = '1' === radio.value && radio.checked;
				if ( statusHelp ) {
					statusHelp.textContent = draft ? L.draftHelp : L.liveHelp;
				}
			} );
		} );

		/* The file. */
		function showError( text ) {
			error.textContent = text || '';
			error.hidden = ! text;
		}

		function reset() {
			state = { html: '', files: {}, refs: [], added: {}, token: state.token + 1 };
			card.hidden = true;
			drop.hidden = false;
			if ( pasteToggle ) {
				pasteToggle.hidden = false;
			}
			refsBox.hidden = true;
			refList.innerHTML = '';
			frame.hidden = true;
			frame.removeAttribute( 'srcdoc' );
			frameEmpty.hidden = false;
			frameNote.textContent = L.noPreview || '';
		}

		function handleFile( file ) {
			showError( '' );
			if ( ! file ) {
				return;
			}
			var isZip = /\.zip$/i.test( file.name );
			if ( ! /\.(html?|zip)$/i.test( file.name ) ) {
				showError( L.wrongType );
				input.value = '';
				return;
			}
			if ( isZip && ! zipOk ) {
				showError( L.noZip );
				input.value = '';
				return;
			}
			var token = ++state.token;
			state.added = {};
			$$( '[data-hp-kept]', form ).forEach( function ( el ) {
				el.remove();
			} );
			card.hidden = false;
			drop.hidden = true;
			if ( pasteToggle ) {
				pasteToggle.hidden = true;
				pasteBox.hidden = true;
			}
			chip.textContent = isZip ? 'ZIP' : 'HTML';
			chip.className = 'hp-chip ' + ( isZip ? 'hp-chip--zip' : 'hp-chip--html' );
			nameEl.textContent = file.name;
			summaryEl.textContent = sprintf( L.htmlSummary, formatBytes( file.size ) );

			var read = isZip ? readZipPage( file ) : file.text().then( function ( html ) {
				return { html: html, files: {}, count: 0, size: file.size };
			} );
			read.then( function ( page ) {
				if ( token !== state.token ) {
					return;
				}
				if ( ! page ) {
					// The browser couldn't open the ZIP (old browser, ZIP64): the server still can.
					summaryEl.textContent = formatBytes( file.size );
					frameNote.textContent = L.zipPreview || '';
					refsBox.hidden = false;
					refList.innerHTML = '<p class="hp-fc-empty">' + escapeHtml( L.zipFiles || '' ) + '</p>';
					refsHelp.hidden = true;
					suggestSlug( '', file.name );
					return;
				}
				if ( page.error ) {
					showError( page.error );
					return;
				}
				if ( isZip ) {
					summaryEl.textContent = sprintf( L.zipSummary, page.count, formatBytes( page.size ) );
				}
				state.html = page.html;
				state.files = page.files;
				state.refs = findReferences( page.html, exts );
				suggestSlug( titleOf( page.html ), file.name );
				renderRefs();
				renderPreview();
			} ).catch( function () {
				if ( token === state.token ) {
					showError( L.readError );
				}
			} );
		}

		function suggestSlug( title, filename ) {
			if ( slugTouched ) {
				return;
			}
			var base = slugify( title );
			if ( ! base ) {
				base = slugify( filename.replace( /\.(html?|zip)$/i, '' ).replace( /^index$/i, '' ) );
			}
			if ( base ) {
				slug.value = base;
				checkSlug();
			}
		}

		input.addEventListener( 'change', function () {
			if ( input.files && input.files[ 0 ] ) {
				handleFile( input.files[ 0 ] );
			} else {
				reset();
			}
		} );
		dropTarget( drop, function ( files ) {
			if ( setInputFiles( input, [ files[ 0 ] ] ) ) {
				handleFile( files[ 0 ] );
			}
		} );
		var change = $( '[data-hp-filechange]', form );
		if ( change ) {
			change.addEventListener( 'click', function () {
				input.click();
			} );
		}

		/* Pasted code: becomes an index.html file, so it goes through the same steps as one. */
		var pasteToggle = $( '[data-hp-pastetoggle]', form );
		var pasteBox = $( '[data-hp-paste]', form );
		var pasteCode = $( '[data-hp-pastecode]', form );
		function showPaste( open ) {
			pasteBox.hidden = ! open;
			pasteToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				pasteCode.focus();
			}
		}
		if ( pasteToggle && pasteBox && pasteCode ) {
			pasteToggle.addEventListener( 'click', function () {
				showPaste( pasteBox.hidden );
			} );
			$( '[data-hp-pastecancel]', form ).addEventListener( 'click', function () {
				showPaste( false );
				pasteToggle.focus();
			} );
			$( '[data-hp-pasteuse]', form ).addEventListener( 'click', function () {
				var code = pasteCode.value.trim();
				if ( ! /<[a-z!]/i.test( code ) ) {
					showError( L.pasteEmpty || '' );
					pasteCode.focus();
					return;
				}
				var file;
				try {
					file = new File( [ code ], 'index.html', { type: 'text/html' } );
				} catch ( _e ) {
					file = null;
				}
				if ( ! file || ! setInputFiles( input, [ file ] ) ) {
					showError( L.pasteFailed || '' );
					return;
				}
				showPaste( false );
				pasteToggle.hidden = true;
				handleFile( file );
				nameEl.textContent = L.pastedName || file.name;
			} );
		}

		/* Files the page uses. */
		function renderRefs() {
			refList.innerHTML = '';
			if ( ! state.refs.length ) {
				refsBox.hidden = false;
				refList.innerHTML = '<p class="hp-fc-empty">' + escapeHtml( L.noRefs || '' ) + '</p>';
				refsHelp.hidden = true;
				return;
			}
			var missing = 0;
			state.refs.forEach( function ( ref, i ) {
				var have = Object.prototype.hasOwnProperty.call( state.files, ref ) || state.added[ ref ];
				if ( ! have ) {
					missing++;
				}
				var row = document.createElement( 'div' );
				row.className = 'hp-fc-row' + ( have ? '' : ' is-missing' );
				row.innerHTML = ( have ? iconSvg( 'check' ) : iconSvg( 'warn' ) ) +
					'<span class="hp-fc-row__path"></span>' +
					'<span class="hp-badge ' + ( have ? 'hp-badge--added' : 'hp-badge--missing' ) + '">' + escapeHtml( have ? L.added : L.missing ) + '</span>';
				$( '.hp-fc-row__path', row ).textContent = ref;
				if ( Object.prototype.hasOwnProperty.call( state.files, ref ) && ! state.added[ ref ] ) {
					// Found in the ZIP: no badge needed, the tick says it.
					row.removeChild( row.lastChild );
				}
				refList.appendChild( row );
				if ( ! have ) {
					refList.appendChild( missingDrop( ref, i ) );
				}
			} );
			refsBox.hidden = false;
			refsHelp.hidden = 0 === missing;
		}

		function missingDrop( ref, i ) {
			var name = ref.split( '/' ).pop();
			var label = document.createElement( 'label' );
			label.className = 'hp-minidrop';
			label.innerHTML = iconSvg( 'upload' ) + '<span></span>' +
				'<input type="file" class="screen-reader-text" name="htmlpp_ref_files[' + i + ']" />' +
				'<input type="hidden" name="htmlpp_ref_paths[' + i + ']" />';
			var text = $( 'span', label );
			text.innerHTML = escapeHtml( sprintf( L.dropMissing || 'Drop %s here, or', '\u0000' ) ).replace( '\u0000', '<b></b>' ) + ' <span class="hp-link">' + escapeHtml( L.chooseIt || '' ) + '</span>';
			$( 'b', text ).textContent = name;
			$( 'input[type="hidden"]', label ).value = ref;
			var fileInput = $( 'input[type="file"]', label );
			var ext = ( name.split( '.' ).pop() || '' ).toLowerCase();
			fileInput.accept = ( 'jpg' === ext || 'jpeg' === ext ) ? '.jpg,.jpeg' : '.' + ext;
			function take( file ) {
				state.added[ ref ] = file;
				// Keep the chosen file on a hidden input that survives re-rendering.
				var keep = document.createElement( 'input' );
				keep.type = 'file';
				keep.name = 'htmlpp_ref_files[' + i + ']';
				keep.hidden = true;
				keep.setAttribute( 'data-hp-kept', '' );
				setInputFiles( keep, [ file ] );
				var path = document.createElement( 'input' );
				path.type = 'hidden';
				path.name = 'htmlpp_ref_paths[' + i + ']';
				path.value = ref;
				path.setAttribute( 'data-hp-kept', '' );
				form.appendChild( keep );
				form.appendChild( path );
				renderRefs();
				renderPreview();
			}
			fileInput.addEventListener( 'change', function () {
				if ( fileInput.files && fileInput.files[ 0 ] ) {
					take( fileInput.files[ 0 ] );
				}
			} );
			dropTarget( label, function ( files ) {
				take( files[ 0 ] );
			} );
			// Only the kept copy is submitted.
			fileInput.removeAttribute( 'name' );
			$( 'input[type="hidden"]', label ).removeAttribute( 'name' );
			return label;
		}

		/* Preview: the page with its files inlined, in a sandbox without access to this screen. */
		function renderPreview() {
			if ( ! state.html ) {
				return;
			}
			var token = state.token;
			var files = Object.assign( {}, state.files );
			Object.keys( state.added ).forEach( function ( ref ) {
				files[ ref ] = state.added[ ref ];
			} );
			buildPreview( state.html, files ).then( function ( doc ) {
				if ( token !== state.token ) {
					return;
				}
				frame.srcdoc = doc;
				frame.hidden = false;
				frameEmpty.hidden = true;
			} );
		}

		form.addEventListener( 'submit', function () {
			submit.setAttribute( 'aria-disabled', 'true' );
			if ( submitLabel ) {
				submitLabel.textContent = publishLabel + '…';
			}
		} );

		// A file dropped on the pages list.
		if ( /[?&]hp_drop=1/.test( window.location.search ) ) {
			takeStashedFile().then( function ( file ) {
				if ( file && setInputFiles( input, [ file ] ) ) {
					handleFile( file );
				}
			}, function () {} );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', window.location.href.replace( /[?&]hp_drop=1/, '' ) );
			}
		}
	}

	function escapeHtml( text ) {
		return String( text ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	var ICON_PATHS = {
		check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		warn: '<path d="M10.3 4.6a2 2 0 0 1 3.4 0l7.4 12.8a2 2 0 0 1-1.7 3H4.6a2 2 0 0 1-1.7-3Z"/><path d="M12 9.5v4"/><circle cx="12" cy="16.6" r=".9" fill="currentColor"/>',
		upload: '<path d="M12 15V4"/><path d="m7.5 8.5 4.5-4.5 4.5 4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>'
	};

	function iconSvg( name ) {
		return '<svg class="hp-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON_PATHS[ name ] + '</svg>';
	}

	function titleOf( html ) {
		var m = /<title[^>]*>([\s\S]*?)<\/title>/i.exec( html );
		if ( ! m ) {
			return '';
		}
		var div = document.createElement( 'div' );
		div.innerHTML = m[ 1 ];
		return ( div.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	}

	/* -------------------------------------------- references in the page */

	var URL_ATTRS = [ 'src', 'href', 'poster', 'data', 'data-src', 'xlink:href' ];
	var SRCSET_ATTRS = [ 'srcset', 'data-srcset', 'imagesrcset' ];

	/**
	 * Resolve a URL written in the page to a path inside its folder, the
	 * way the server checks for missing files. Null for anything else.
	 */
	function resolveRef( raw, dir, exts ) {
		var url = String( raw || '' ).trim();
		if ( ! url || /^(?:[a-z][a-z0-9+.-]*:|\/\/|\/|#|\{\{|\$\{|<)/i.test( url ) ) {
			return null;
		}
		url = url.split( '#' )[ 0 ].split( '?' )[ 0 ];
		try {
			url = decodeURIComponent( url );
		} catch ( _e ) {}
		var parts = ( dir ? dir + '/' + url : url ).split( '/' );
		var out = [];
		for ( var i = 0; i < parts.length; i++ ) {
			var p = parts[ i ];
			if ( '' === p || '.' === p ) {
				continue;
			}
			if ( '..' === p ) {
				if ( ! out.length ) {
					return null;
				}
				out.pop();
				continue;
			}
			out.push( p );
		}
		var path = out.join( '/' );
		var ext = ( path.split( '.' ).length > 1 ? path.split( '.' ).pop() : '' ).toLowerCase();
		if ( ! path || ! ext || ( exts.length && exts.indexOf( ext ) === -1 ) ) {
			return null;
		}
		return path;
	}

	function cssUrls( css ) {
		var urls = [];
		var clean = String( css || '' ).replace( /\/\*[\s\S]*?\*\//g, '' );
		var re = /url\(\s*(?:"([^"]*)"|'([^']*)'|([^)\s"']*))\s*\)|@import\s+(?:"([^"]+)"|'([^']+)')/gi;
		var m;
		while ( ( m = re.exec( clean ) ) ) {
			urls.push( m[ 1 ] || m[ 2 ] || m[ 3 ] || m[ 4 ] || m[ 5 ] || '' );
		}
		return urls;
	}

	function findReferences( html, exts ) {
		var doc = new DOMParser().parseFromString( html, 'text/html' );
		var base = doc.querySelector( 'base[href]' );
		if ( base && /^(?:[a-z]+:)?\/\//i.test( base.getAttribute( 'href' ) ) ) {
			return [];
		}
		var seen = {};
		var refs = [];
		function add( raw ) {
			var path = resolveRef( raw, '', exts );
			if ( path && 'index.html' !== path && ! seen[ path ] ) {
				seen[ path ] = true;
				refs.push( path );
			}
		}
		doc.querySelectorAll( '*' ).forEach( function ( el ) {
			if ( 'SCRIPT' === el.tagName && ! el.hasAttribute( 'src' ) ) {
				return;
			}
			URL_ATTRS.forEach( function ( a ) {
				if ( el.hasAttribute( a ) ) {
					add( el.getAttribute( a ) );
				}
			} );
			SRCSET_ATTRS.forEach( function ( a ) {
				if ( el.hasAttribute( a ) ) {
					el.getAttribute( a ).split( ',' ).forEach( function ( c ) {
						add( c.trim().split( /\s+/ )[ 0 ] );
					} );
				}
			} );
			if ( el.hasAttribute( 'style' ) ) {
				cssUrls( el.getAttribute( 'style' ) ).forEach( add );
			}
			if ( 'STYLE' === el.tagName ) {
				cssUrls( el.textContent ).forEach( add );
			}
		} );
		return refs;
	}

	/* ---------------------------------------------------------- ZIP files */

	/**
	 * Read a ZIP in the browser: the page's HTML and every file, with the
	 * same rules as the server (one shared top folder is stripped; the page
	 * is index.html, index.htm, or the only top-level .html file).
	 *
	 * @return {Promise<object|null>} Null when this browser can't open it.
	 */
	function readZipPage( file ) {
		if ( ! window.DecompressionStream || ! window.TextDecoder ) {
			return Promise.resolve( null );
		}
		return file.arrayBuffer().then( function ( ab ) {
			var buf = new Uint8Array( ab );
			var view = new DataView( ab );
			var eocd = -1;
			for ( var i = buf.length - 22; i >= Math.max( 0, buf.length - 65557 ); i-- ) {
				if ( 0x06054b50 === view.getUint32( i, true ) ) {
					eocd = i;
					break;
				}
			}
			if ( eocd < 0 ) {
				return null;
			}
			var count = view.getUint16( eocd + 10, true );
			var offset = view.getUint32( eocd + 16, true );
			if ( 0xffffffff === offset || 0xffff === count ) {
				return null; // ZIP64: leave it to the server.
			}
			var decoder = new TextDecoder();
			var entries = [];
			for ( var n = 0; n < count; n++ ) {
				if ( 0x02014b50 !== view.getUint32( offset, true ) ) {
					return null;
				}
				var nameLen = view.getUint16( offset + 28, true );
				var extraLen = view.getUint16( offset + 30, true );
				var commentLen = view.getUint16( offset + 32, true );
				var name = decoder.decode( buf.subarray( offset + 46, offset + 46 + nameLen ) ).replace( /\\/g, '/' );
				var skip = /\/$/.test( name ) || /(^|\/)(__MACOSX|\.)/.test( name );
				if ( ! skip ) {
					entries.push( {
						name: name,
						method: view.getUint16( offset + 10, true ),
						csize: view.getUint32( offset + 20, true ),
						usize: view.getUint32( offset + 24, true ),
						local: view.getUint32( offset + 42, true )
					} );
				}
				offset += 46 + nameLen + extraLen + commentLen;
			}

			// One shared top-level folder is stripped.
			var prefix = null;
			for ( var e = 0; e < entries.length; e++ ) {
				var slash = entries[ e ].name.indexOf( '/' );
				var head = slash === -1 ? '' : entries[ e ].name.slice( 0, slash + 1 );
				if ( '' === head || ( null !== prefix && prefix !== head ) ) {
					prefix = '';
					break;
				}
				prefix = head;
			}
			prefix = prefix || '';
			entries.forEach( function ( en ) {
				en.rel = en.name.slice( prefix.length );
			} );

			var index = null;
			[ 'index.html', 'index.htm' ].some( function ( c ) {
				index = entries.filter( function ( en ) {
					return en.rel.toLowerCase() === c;
				} )[ 0 ] || null;
				return !! index;
			} );
			if ( ! index ) {
				var tops = entries.filter( function ( en ) {
					return en.rel.indexOf( '/' ) === -1 && /\.html?$/i.test( en.rel );
				} );
				index = 1 === tops.length ? tops[ 0 ] : null;
			}
			if ( ! index ) {
				return { error: L.zipNoIndex };
			}

			function inflate( en ) {
				var lo = en.local;
				if ( 0x04034b50 !== view.getUint32( lo, true ) ) {
					return Promise.resolve( null );
				}
				var start = lo + 30 + view.getUint16( lo + 26, true ) + view.getUint16( lo + 28, true );
				var data = buf.subarray( start, start + en.csize );
				if ( 0 === en.method ) {
					return Promise.resolve( data );
				}
				if ( 8 !== en.method ) {
					return Promise.resolve( null );
				}
				var stream = new Blob( [ data ] ).stream().pipeThrough( new DecompressionStream( 'deflate-raw' ) );
				return new Response( stream ).arrayBuffer().then( function ( out ) {
					return new Uint8Array( out );
				}, function () {
					return null;
				} );
			}

			var files = {};
			var size = 0;
			var jobs = entries.map( function ( en ) {
				size += en.usize;
				if ( en === index ) {
					return Promise.resolve();
				}
				// Files over 8 MB are listed but left out of the preview.
				if ( en.usize > 8 * 1024 * 1024 ) {
					files[ en.rel ] = new Blob( [] );
					return Promise.resolve();
				}
				return inflate( en ).then( function ( bytes ) {
					files[ en.rel ] = new Blob( bytes ? [ bytes ] : [] );
				} );
			} );
			return Promise.all( [ inflate( index ) ].concat( jobs ) ).then( function ( results ) {
				var htmlBytes = results[ 0 ];
				if ( ! htmlBytes ) {
					return null;
				}
				return { html: decoder.decode( htmlBytes ), files: files, count: entries.length - 1, size: size };
			} );
		} );
	}

	/* ------------------------------------------------------ preview build */

	var MIME = {
		png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg', gif: 'image/gif', webp: 'image/webp', avif: 'image/avif',
		svg: 'image/svg+xml', ico: 'image/x-icon', bmp: 'image/bmp', woff: 'font/woff', woff2: 'font/woff2', ttf: 'font/ttf',
		otf: 'font/otf', mp4: 'video/mp4', webm: 'video/webm', mp3: 'audio/mpeg', json: 'application/json', pdf: 'application/pdf'
	};

	function dataUrl( blob, path ) {
		return new Promise( function ( resolve ) {
			var ext = ( path.split( '.' ).pop() || '' ).toLowerCase();
			var reader = new FileReader();
			reader.onload = function () {
				var url = String( reader.result || '' );
				resolve( url.replace( /^data:[^;,]*/, 'data:' + ( MIME[ ext ] || 'application/octet-stream' ) ) );
			};
			reader.onerror = function () {
				resolve( '' );
			};
			reader.readAsDataURL( blob );
		} );
	}

	/**
	 * The page as one document for an iframe's srcdoc: stylesheets and
	 * scripts inlined, other files as data: URLs. The iframe is sandboxed
	 * (scripts, no same-origin), so the page can't reach this screen.
	 */
	function buildPreview( html, files ) {
		var urls = {};
		var texts = {};
		var paths = Object.keys( files );
		var jobs = paths.map( function ( path ) {
			var blob = files[ path ];
			if ( ! blob || ! blob.size ) {
				return Promise.resolve();
			}
			if ( /\.(css|js|mjs)$/i.test( path ) ) {
				return blob.text().then( function ( t ) {
					texts[ path ] = t;
				} );
			}
			if ( blob.size > 6 * 1024 * 1024 ) {
				return Promise.resolve();
			}
			return dataUrl( blob, path ).then( function ( u ) {
				urls[ path ] = u;
			} );
		} );

		return Promise.all( jobs ).then( function () {
			var exts = [];
			function swap( raw, dir ) {
				var path = resolveRef( raw, dir, exts );
				return path && urls[ path ] ? urls[ path ] : null;
			}
			function fixCss( css, dir ) {
				return String( css ).replace( /url\(\s*(?:"([^"]*)"|'([^']*)'|([^)\s"']*))\s*\)/gi, function ( m, a, b, c ) {
					var to = swap( a || b || c || '', dir );
					return to ? 'url("' + to + '")' : m;
				} );
			}
			var doc = new DOMParser().parseFromString( html, 'text/html' );
			doc.querySelectorAll( 'link[rel~="stylesheet"][href]' ).forEach( function ( link ) {
				var path = resolveRef( link.getAttribute( 'href' ), '', exts );
				if ( path && undefined !== texts[ path ] ) {
					var style = doc.createElement( 'style' );
					var dir = path.indexOf( '/' ) === -1 ? '' : path.slice( 0, path.lastIndexOf( '/' ) );
					style.textContent = fixCss( texts[ path ], dir );
					link.replaceWith( style );
				}
			} );
			doc.querySelectorAll( 'script[src]' ).forEach( function ( script ) {
				var path = resolveRef( script.getAttribute( 'src' ), '', exts );
				if ( path && undefined !== texts[ path ] ) {
					script.removeAttribute( 'src' );
					script.textContent = texts[ path ];
				}
			} );
			doc.querySelectorAll( 'style' ).forEach( function ( style ) {
				style.textContent = fixCss( style.textContent, '' );
			} );
			doc.querySelectorAll( '*' ).forEach( function ( el ) {
				[ 'src', 'poster', 'data-src', 'href' ].forEach( function ( a ) {
					if ( el.hasAttribute( a ) && ! ( 'href' === a && 'A' === el.tagName ) ) {
						var to = swap( el.getAttribute( a ), '' );
						if ( to ) {
							el.setAttribute( a, to );
						}
					}
				} );
				SRCSET_ATTRS.forEach( function ( a ) {
					if ( el.hasAttribute( a ) ) {
						el.setAttribute( a, el.getAttribute( a ).split( ',' ).map( function ( c ) {
							var bits = c.trim().split( /\s+/ );
							var to = swap( bits[ 0 ], '' );
							if ( to ) {
								bits[ 0 ] = to;
							}
							return bits.join( ' ' );
						} ).join( ', ' ) );
					}
				} );
				if ( el.hasAttribute( 'style' ) ) {
					el.setAttribute( 'style', fixCss( el.getAttribute( 'style' ), '' ) );
				}
			} );
			// Links inside the preview open in a new tab instead of inside it.
			var baseEl = doc.createElement( 'base' );
			baseEl.setAttribute( 'target', '_blank' );
			if ( doc.head ) {
				doc.head.insertBefore( baseEl, doc.head.firstChild );
			}
			return '<!doctype html>' + doc.documentElement.outerHTML;
		} );
	}

	/* ------------------------------------------------------------- editor */

	function initEditor() {
		var root = $( '[data-hp-editor]' );
		if ( ! root ) {
			return;
		}
		var form = document.getElementById( 'hp-save' );
		var saveBtn = $( '[data-hp-savebutton]' );
		var tabField = $( '[data-hp-tabfield]' );
		var discard = $( '[data-hp-discard]' );
		var tabs = $$( '[data-hp-tab]' );
		var panels = $$( '[data-hp-panel]' );
		var tracked = $$( '[data-hp-track]' );
		var codeDirty = function () {
			return false;
		};
		var submitting = false;

		function value( el ) {
			if ( 'checkbox' === el.type || 'radio' === el.type ) {
				return el.checked;
			}
			return el.value;
		}
		var initial = tracked.map( value );

		function isDirty() {
			return codeDirty() || tracked.some( function ( el, i ) {
				return value( el ) !== initial[ i ];
			} );
		}

		function refresh() {
			var dirty = isDirty();
			root.classList.toggle( 'is-dirty', dirty );
			if ( saveBtn ) {
				saveBtn.disabled = ! dirty;
			}
		}

		tracked.forEach( function ( el ) {
			el.addEventListener( 'input', refresh );
			el.addEventListener( 'change', refresh );
		} );

		if ( form ) {
			form.addEventListener( 'submit', function () {
				submitting = true;
				// Send the HTML only when it changed: a settings-only save stays small.
				var code = document.getElementById( 'htmlpp-code' );
				if ( code && ! codeDirty() ) {
					code.disabled = true;
				}
			} );
		}
		window.addEventListener( 'pageshow', function () {
			var code = document.getElementById( 'htmlpp-code' );
			if ( code ) {
				code.disabled = false;
			}
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( submitting || ! isDirty() ) {
				return;
			}
			e.preventDefault();
			e.returnValue = L.unsaved || '';
		} );

		/* Tabs without reloading. */
		var cm = null;
		function show( name ) {
			tabs.forEach( function ( t ) {
				var on = t.getAttribute( 'data-hp-tab' ) === name;
				t.classList.toggle( 'is-active', on );
				if ( on ) {
					t.setAttribute( 'aria-current', 'page' );
				} else {
					t.removeAttribute( 'aria-current' );
				}
			} );
			panels.forEach( function ( p ) {
				p.hidden = p.getAttribute( 'data-hp-panel' ) !== name;
			} );
			if ( tabField ) {
				tabField.value = name;
			}
			$$( 'form input[name="htmlpp_tab"]' ).forEach( function ( f ) {
				if ( f !== tabField && 'files' !== f.value && 'history' !== f.value ) {
					f.value = name;
				}
			} );
			if ( discard ) {
				discard.href = discard.href.replace( /([?&]tab=)[a-z]+/, '$1' + name );
			}
			if ( 'preview' === name ) {
				var frame = $( '[data-hp-livepreview]' );
				if ( frame && ! frame.getAttribute( 'src' ) ) {
					frame.setAttribute( 'src', frame.getAttribute( 'data-src' ) );
				}
			}
			if ( 'html' === name ) {
				cm = cm || initCodeEditor( function ( fn ) {
					codeDirty = fn;
				}, refresh );
				if ( cm && cm.refresh ) {
					cm.refresh();
				}
			}
			if ( window.history && window.history.replaceState ) {
				var url = new URL( window.location.href );
				url.searchParams.set( 'tab', name );
				url.searchParams.delete( 'compare' );
				url.hash = '';
				window.history.replaceState( null, '', url.toString() );
			}
		}
		tabs.forEach( function ( t ) {
			t.addEventListener( 'click', function ( e ) {
				if ( e.metaKey || e.ctrlKey || e.shiftKey ) {
					return;
				}
				e.preventDefault();
				show( t.getAttribute( 'data-hp-tab' ) );
			} );
		} );
		if ( 'html' === root.getAttribute( 'data-tab' ) ) {
			cm = initCodeEditor( function ( fn ) {
				codeDirty = fn;
			}, refresh );
		}

		/* Address: the path field shows only for "at its own path". */
		var pathField = $( '[data-hp-pathfield]' );
		$$( '[data-hp-address]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				if ( pathField ) {
					pathField.hidden = 'path' !== radio.value || ! radio.checked;
					if ( ! pathField.hidden ) {
						$( 'input', pathField ).focus();
					}
				}
			} );
		} );

		initCounters();
		initSeoPreview();
		initFiles();
		refresh();
	}

	function initCounters() {
		$$( '[data-hp-count]' ).forEach( function ( out ) {
			var field = document.getElementById( out.getAttribute( 'data-hp-count' ) );
			var max = parseInt( out.getAttribute( 'data-max' ), 10 );
			if ( ! field ) {
				return;
			}
			function update() {
				var len = ( field.value || field.getAttribute( 'placeholder' ) || '' ).length;
				out.textContent = len + ' / ' + max;
				out.classList.toggle( 'is-over', len > max );
			}
			field.addEventListener( 'input', update );
			update();
		} );
	}

	/**
	 * Keep the search result and shared-link previews in step with the
	 * fields. An empty field falls back to what the page itself says.
	 */
	function initSeoPreview() {
		var box = $( '[data-hp-seo]' );
		if ( ! box ) {
			return;
		}
		var title = $( '[data-htmlpp-seo-field="title"]', box );
		var desc = $( '[data-htmlpp-seo-field="description"]', box );
		var picks = $( '[data-htmlpp-seo-field="image"]', box );
		var outTitles = $$( '[data-htmlpp-preview="title"]', box );
		var outDescs = $$( '[data-htmlpp-preview="description"]', box );
		var outImage = $( '[data-htmlpp-preview="image"]', box );

		function text( field ) {
			if ( ! field ) {
				return '';
			}
			return field.value.trim() || field.getAttribute( 'data-htmlpp-fallback' ) || '';
		}

		function render() {
			outTitles.forEach( function ( el ) {
				el.textContent = text( title ) || el.getAttribute( 'data-htmlpp-empty' ) || '';
			} );
			outDescs.forEach( function ( el ) {
				el.textContent = text( desc );
			} );
			if ( outImage && picks ) {
				var checked = $( 'input:checked', picks );
				var url = ( checked && checked.getAttribute( 'data-url' ) ) || picks.getAttribute( 'data-htmlpp-fallback' ) || '';
				var img = $( 'img', outImage );
				if ( url ) {
					if ( ! img ) {
						img = document.createElement( 'img' );
						img.alt = '';
						img.addEventListener( 'error', function () {
							outImage.classList.add( 'is-empty' );
						} );
						outImage.insertBefore( img, outImage.firstChild );
					}
					img.src = url;
					outImage.classList.remove( 'is-empty' );
				} else {
					outImage.classList.add( 'is-empty' );
				}
			}
		}
		[ title, desc ].forEach( function ( f ) {
			if ( f ) {
				f.addEventListener( 'input', render );
			}
		} );
		if ( picks ) {
			picks.addEventListener( 'change', render );
		}
	}

	function initFiles() {
		var search = $( '[data-hp-filesearch]' );
		if ( search ) {
			var rows = $$( '[data-hp-file]' );
			search.addEventListener( 'input', function () {
				var q = search.value.trim().toLowerCase();
				rows.forEach( function ( r ) {
					r.hidden = !! q && r.getAttribute( 'data-hp-file' ).indexOf( q ) === -1;
				} );
			} );
		}
		var add = $( '[data-hp-addfiles]' );
		var panel = $( '[data-hp-panel="files"]' );
		if ( add && panel ) {
			var input = $( 'input[type="file"]', add );
			dropTarget( panel, function ( files ) {
				if ( setInputFiles( input, files ) ) {
					submitForm( add );
				}
			} );
		}
	}

	/**
	 * Layer WordPress's CodeMirror over the HTML textarea. Very large or
	 * minified files stay in the plain textarea, which handles megabytes
	 * without freezing the tab.
	 *
	 * @param {Function} setDirty Receives a function that says whether the code changed.
	 * @param {Function} onChange Called on every change.
	 * @return {object|null} The CodeMirror instance.
	 */
	function initCodeEditor( setDirty, onChange ) {
		var textarea = document.getElementById( 'htmlpp-code' );
		if ( ! textarea ) {
			return null;
		}
		var initial = textarea.value;
		setDirty( function () {
			return textarea.value !== initial;
		} );
		if ( textarea.readOnly || ! window.wp || ! window.wp.codeEditor || ! window.htmlppCodeEditorSettings ) {
			return null;
		}
		if ( initial.length > 200000 || /[^\n]{5000,}/.test( initial ) ) {
			var note = document.getElementById( 'htmlpp-bigfile-note' );
			if ( note ) {
				note.hidden = false;
			}
			return null;
		}
		var editor = window.wp.codeEditor.initialize( textarea, window.htmlppCodeEditorSettings );
		if ( ! editor || ! editor.codemirror ) {
			return null;
		}
		var cm = editor.codemirror;
		cm.markClean();
		setDirty( function () {
			return ! cm.isClean();
		} );
		cm.on( 'change', function () {
			cm.save();
			onChange();
		} );
		var form = document.getElementById( 'hp-save' );
		if ( form ) {
			form.addEventListener( 'submit', function () {
				cm.save();
			} );
		}
		return cm;
	}

	/* ------------------------------------------------------ AI assistants */

	/**
	 * Show only the steps for the chosen app, and remember the choice in
	 * this browser.
	 */
	function initAppPicker() {
		var radios = $$( 'input[name="htmlpp-app"]' );
		if ( ! radios.length ) {
			return;
		}
		var KEY = 'htmlpp-ai-app';
		var saved = null;
		try {
			saved = window.localStorage.getItem( KEY );
		} catch ( _e ) {}
		radios.forEach( function ( radio ) {
			if ( saved && radio.value === saved ) {
				radio.checked = true;
			}
			radio.addEventListener( 'change', function () {
				apply();
				try {
					window.localStorage.setItem( KEY, radio.value );
				} catch ( _e ) {}
			} );
		} );

		function apply() {
			var current = radios.filter( function ( r ) {
				return r.checked;
			} )[ 0 ] || radios[ 0 ];
			$$( '[data-apps]' ).forEach( function ( el ) {
				el.hidden = el.getAttribute( 'data-apps' ).split( ' ' ).indexOf( current.value ) === -1;
			} );
			$$( '[data-htmlpp-app-name]' ).forEach( function ( el ) {
				el.textContent = current.getAttribute( 'data-name' );
			} );
		}
		apply();
	}

	/**
	 * Create an application password (or take a pasted one) and fill it
	 * into the setup text. The password stays in this page only; WordPress
	 * stores just its hash.
	 */
	function initConnect() {
		var cfg = window.htmlppConnect;
		var create = $( '[data-htmlpp-create-password]' );
		var paste = $( '[data-htmlpp-paste-password]' );
		var status = $( '[data-htmlpp-password-status]' );
		var step = $( '[data-htmlpp-password-step]' );
		if ( ! cfg || ( ! create && ! paste ) ) {
			return;
		}
		var tokens = $$( '[data-htmlpp-token]' );
		tokens.forEach( function ( el ) {
			el.setAttribute( 'data-placeholder', el.textContent );
		} );

		function setStatus( text, isError ) {
			if ( status ) {
				status.textContent = text;
				status.classList.toggle( 'is-error', !! isError );
			}
		}

		function fill( password ) {
			var auth = password ? base64( cfg.username + ':' + password ) : '';
			tokens.forEach( function ( el ) {
				var v = 'auth' === el.getAttribute( 'data-htmlpp-token' ) ? auth : password;
				el.textContent = v || el.getAttribute( 'data-placeholder' );
				el.classList.toggle( 'is-filled', !! v );
			} );
			if ( step ) {
				step.classList.toggle( 'is-done', !! password );
			}
		}

		if ( paste ) {
			paste.addEventListener( 'input', function () {
				var v = paste.value.replace( /[^A-Za-z0-9]/g, '' );
				var ok = v.length >= 24;
				fill( ok ? v : '' );
				setStatus( ok ? cfg.pasted : '' );
			} );
		}

		if ( create ) {
			create.addEventListener( 'click', function () {
				var picked = $( 'input[name="htmlpp-app"]:checked' );
				var app = picked ? picked.getAttribute( 'data-name' ) : 'AI assistant';
				var now = new Date();
				var pad = function ( n ) {
					return ( n < 10 ? '0' : '' ) + n;
				};
				var stamp = now.getFullYear() + '-' + pad( now.getMonth() + 1 ) + '-' + pad( now.getDate() ) + ' ' + pad( now.getHours() ) + ':' + pad( now.getMinutes() );
				var name = cfg.appName.replace( '%1$s', app ).replace( '%2$s', stamp );
				create.disabled = true;
				setStatus( cfg.creating );
				fetch( cfg.restUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify( { name: name } )
				} ).then( function ( res ) {
					return res.json().then( function ( body ) {
						return { ok: res.ok, body: body };
					} );
				} ).then( function ( r ) {
					create.disabled = false;
					if ( ! r.ok || ! r.body || ! r.body.password ) {
						setStatus( cfg.failed + ' ' + ( ( r.body && r.body.message ) || '' ), true );
						return;
					}
					if ( paste ) {
						paste.value = '';
					}
					fill( r.body.password );
					setStatus( cfg.created.replace( '%s', r.body.name || name ) );
				} ).catch( function ( err ) {
					create.disabled = false;
					setStatus( cfg.failed + ' ' + ( err && err.message ? err.message : '' ), true );
				} );
			} );
		}
	}

	function base64( str ) {
		var bytes = new TextEncoder().encode( str );
		var bin = '';
		for ( var i = 0; i < bytes.length; i++ ) {
			bin += String.fromCharCode( bytes[ i ] );
		}
		return window.btoa( bin );
	}
} )();
