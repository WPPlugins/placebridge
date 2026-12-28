/**
 * PlaceBridge admin UI. Vanilla JS, no dependencies.
 */
( function () {
	'use strict';

	var cfg = window.placebridgeAdmin || {};
	var t = cfg.i18n || {};

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		appendData( body, data || {}, '' );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( ( json && json.data && json.data.message ) || t.error );
				}
				return json.data;
			} );
	}

	function appendData( fd, value, prefix ) {
		if ( value !== null && typeof value === 'object' ) {
			Object.keys( value ).forEach( function ( k ) {
				appendData( fd, value[ k ], prefix ? prefix + '[' + k + ']' : k );
			} );
		} else {
			fd.append( prefix, value );
		}
	}

	function node( tag, attrs, text ) {
		var el = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			el.setAttribute( k, attrs[ k ] );
		} );
		if ( text !== undefined ) {
			el.textContent = text;
		}
		return el;
	}

	// type: true or 'error' = red, 'success' = green, anything else = neutral.
	function setStatus( el, msg, type ) {
		if ( ! el ) {
			return;
		}
		el.textContent = msg;
		el.className = 'placebridge-msg';
		if ( type === true || type === 'error' ) {
			el.className += ' is-error';
		} else if ( type === 'success' ) {
			el.className += ' is-success';
		}
	}

	/* ---------- Settings screen ---------- */

	function initSettings() {
		var boxes = document.querySelectorAll( '.placebridge-fields input[type=checkbox]' );
		var out = $( '#placebridge-billing-tier' );
		if ( boxes.length && out ) {
			var update = function () {
				var max = 0;
				boxes.forEach( function ( b ) {
					if ( b.checked ) {
						max = Math.max( max, parseInt( b.getAttribute( 'data-tier' ), 10 ) || 0 );
					}
				} );
				out.textContent = ( cfg.tiers || {} )[ max ] || '';
			};
			boxes.forEach( function ( b ) {
				b.addEventListener( 'change', update );
			} );
		}

		var test = $( '#placebridge-test-key' );
		if ( test ) {
			test.addEventListener( 'click', function () {
				var input = $( '#placebridge-api-key' );
				var key = input && ! /^\*+$/.test( input.value ) ? input.value : '';
				var res = $( '#placebridge-test-result' );
				setStatus( res, t.testing );
				post( 'placebridge_test_key', { key: key } )
					.then( function ( d ) {
						setStatus( res, d.message, 'success' );
					} )
					.catch( function ( e ) {
						setStatus( res, e.message, true );
					} );
			} );
		}
	}

	/* ---------- Listing meta box ---------- */

	function initMetabox() {
		var box = $( '.placebridge-box' );
		if ( ! box ) {
			return;
		}
		var status = $( '#placebridge-box-status' );
		var find = $( '#placebridge-find' );
		var q = $( '#placebridge-find-q' );
		var results = $( '#placebridge-find-results' );

		function runFind() {
			if ( ! q.value.trim() ) {
				return;
			}
			setStatus( status, t.searching );
			results.textContent = '';
			post( 'placebridge_search', { q: q.value } )
				.then( function ( d ) {
					setStatus( status, '' );
					if ( ! d.places.length ) {
						results.appendChild( node( 'p', {}, t.noResults ) );
						return;
					}
					var ul = node( 'ul', { class: 'placebridge-find-list' } );
					d.places.forEach( function ( p ) {
						var li = node( 'li' );
						li.appendChild( node( 'strong', {}, p.name ) );
						li.appendChild( document.createTextNode( ' — ' + p.address + ' ' ) );
						var btn = node( 'button', { type: 'button', class: 'button button-small' }, t.use );
						btn.addEventListener( 'click', function () {
							$( '#placebridge-place-id' ).value = p.id;
							var title = document.querySelector( '#title' );
							if ( title && ! title.value ) {
								title.value = p.name;
							}
							results.textContent = '';
						} );
						li.appendChild( btn );
						ul.appendChild( li );
					} );
					results.appendChild( ul );
				} )
				.catch( function ( e ) {
					setStatus( status, e.message, true );
				} );
		}

		if ( find ) {
			find.addEventListener( 'click', runFind );
			q.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' ) {
					e.preventDefault();
					runFind();
				}
			} );
		}

		var refresh = $( '#placebridge-refresh' );
		if ( refresh ) {
			refresh.addEventListener( 'click', function () {
				setStatus( status, t.refreshing );
				post( 'placebridge_refresh', { post: box.getAttribute( 'data-post' ) } )
					.then( function ( d ) {
						setStatus( status, d.message, 'success' );
					} )
					.catch( function ( e ) {
						setStatus( status, e.message, true );
					} );
			} );
		}
	}

	/* ---------- Import screen ---------- */

	function initImport() {
		var form = $( '#placebridge-search-form' );
		if ( ! form ) {
			return;
		}
		var results = $( '#placebridge-results' );
		var actions = $( '.placebridge-import-actions' );
		var more = $( '#placebridge-load-more' );
		var status = $( '#placebridge-import-status' );
		var query = '';
		var nextToken = '';
		var tbody = null;

		function ensureTable() {
			if ( tbody ) {
				return;
			}
			var table = node( 'table', { class: 'widefat striped placebridge-results' } );
			var head = node( 'thead' );
			var tr = node( 'tr' );
			var th = node( 'td', { class: 'check-column' } );
			var all = node( 'input', { type: 'checkbox', 'aria-label': t.selectAll } );
			all.addEventListener( 'change', function () {
				tbody.querySelectorAll( 'input[type=checkbox]:not(:disabled)' ).forEach( function ( c ) {
					c.checked = all.checked;
				} );
			} );
			th.appendChild( all );
			tr.appendChild( th );
			tr.appendChild( node( 'th', {}, t.colName ) );
			tr.appendChild( node( 'th', {}, t.colAddress ) );
			tr.appendChild( node( 'th', {}, '' ) );
			head.appendChild( tr );
			table.appendChild( head );
			tbody = node( 'tbody' );
			table.appendChild( tbody );
			results.appendChild( table );
		}

		function addRows( places ) {
			ensureTable();
			places.forEach( function ( p ) {
				var tr = node( 'tr' );
				var td = node( 'th', { class: 'check-column', scope: 'row' } );
				var cb = node( 'input', { type: 'checkbox', value: p.id, 'data-name': p.name } );
				if ( p.existing ) {
					cb.disabled = true;
				}
				td.appendChild( cb );
				tr.appendChild( td );
				tr.appendChild( node( 'td', {}, p.name ) );
				tr.appendChild( node( 'td', {}, p.address ) );
				var info = node( 'td', { class: 'placebridge-row-status' } );
				if ( p.existing ) {
					info.appendChild( node( 'a', { href: p.existing }, t.imported ) );
				}
				tr.appendChild( info );
				tbody.appendChild( tr );
			} );
		}

		function search( token ) {
			setStatus( status, t.searching );
			return post( 'placebridge_search', { q: query, pageToken: token || '' } )
				.then( function ( d ) {
					setStatus( status, '' );
					if ( ! d.places.length && ! tbody ) {
						results.appendChild( node( 'p', {}, t.noResults ) );
						return;
					}
					addRows( d.places );
					nextToken = d.nextPageToken || '';
					actions.hidden = false;
					more.hidden = ! nextToken;
				} )
				.catch( function ( e ) {
					setStatus( status, e.message, true );
					actions.hidden = false;
				} );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			query = $( '#placebridge-search-q' ).value.trim();
			if ( ! query ) {
				return;
			}
			results.textContent = '';
			tbody = null;
			search( '' );
		} );

		more.addEventListener( 'click', function () {
			search( nextToken );
		} );

		$( '#placebridge-import-selected' ).addEventListener( 'click', function () {
			if ( ! tbody ) {
				return;
			}
			var picked = [];
			var rows = {};
			tbody.querySelectorAll( 'input[type=checkbox]:checked:not(:disabled)' ).forEach( function ( c ) {
				picked.push( { id: c.value, name: c.getAttribute( 'data-name' ) } );
				rows[ c.value ] = c;
			} );
			if ( ! picked.length ) {
				setStatus( status, t.selectFirst, true );
				return;
			}
			setStatus( status, t.importing );
			post( 'placebridge_import', { places: picked } )
				.then( function ( d ) {
					d.created.forEach( function ( c ) {
						var cb = rows[ c.id ];
						if ( ! cb ) {
							return;
						}
						cb.checked = false;
						cb.disabled = true;
						var cell = cb.closest( 'tr' ).querySelector( '.placebridge-row-status' );
						cell.textContent = '';
						cell.appendChild( node( 'a', { href: c.edit }, t.imported ) );
						if ( c.error ) {
							cell.appendChild( node( 'span', { class: 'placebridge-msg is-error' }, ' ' + c.error ) );
						}
					} );
					setStatus( status, d.created.length + ' ✓', 'success' );
				} )
				.catch( function ( e ) {
					setStatus( status, e.message, true );
				} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initSettings();
		initMetabox();
		initImport();
	} );
} )();
