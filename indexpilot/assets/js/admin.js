/* Общее для экранов IndexPilot: прокрутка широких таблиц, подсказки «?», верхняя навигация и быстрый фильтр обзора. */
( function () {
	'use strict';

	var GAP = 12;
	var TIP_WIDTH = 340;

	function normalizeQuery( text ) {
		return String( text || '' ).toLowerCase().replace( /ё/g, 'е' ).trim();
	}

	function matchesDirectoryCard( query, haystack ) {
		var normalized = normalizeQuery( query );
		var source;
		var tokens;

		if ( ! normalized ) {
			return true;
		}

		source = normalizeQuery( haystack );
		tokens = normalized.split( /\s+/ );

		return tokens.every( function ( token ) {
			return source.indexOf( token ) !== -1;
		} );
	}

	if ( typeof module === 'object' && module.exports ) {
		module.exports = {
			normalizeQuery: normalizeQuery,
			matchesDirectoryCard: matchesDirectoryCard,
		};
	}

	if ( typeof document === 'undefined' ) {
		return;
	}

	/* Широкая таблица прокручивается сама по себе, а не вместе со всей страницей. */
	function wrapTables( scope ) {
		Array.prototype.forEach.call( scope.querySelectorAll( 'table.widefat' ), function ( table ) {
			var parent = table.parentNode;
			var wrapper;

			if ( ! parent || ( parent.classList && parent.classList.contains( 'indexpilot-table-scroll' ) ) ) {
				return;
			}

			// На телефоне таблица из многих колонок не сжимается в нечитаемые столбики, а прокручивается.
			if ( table.rows.length && table.rows[ 0 ].cells.length > 3 ) {
				table.classList.add( 'indexpilot-wide' );
			}

			wrapper = document.createElement( 'div' );
			wrapper.className = 'indexpilot-table-scroll';
			parent.insertBefore( wrapper, table );
			wrapper.appendChild( table );
		} );
	}

	/* На телефоне полоса навигации прокручивается вбок: активный пункт должен быть виден сразу. */
	function scrollActiveIntoView( selector, activeSelector ) {
		Array.prototype.forEach.call( document.querySelectorAll( selector ), function ( row ) {
			var active = row.querySelector( activeSelector );

			if ( active && row.scrollWidth > row.clientWidth ) {
				row.scrollLeft = Math.max( 0, active.offsetLeft - row.offsetLeft - 16 );
			}
		} );
	}

	/* Быстрый фильтр карточек разделов на экране «Обзор». */
	function initDirectoryFilter( directory ) {
		var input = directory.querySelector( '[data-indexpilot-nav-filter]' );
		var clearBtn = directory.querySelector( '[data-indexpilot-nav-clear]' );
		var resetBtn = directory.querySelector( '[data-indexpilot-nav-reset]' );
		var status = directory.querySelector( '[data-indexpilot-nav-status]' );
		var empty = directory.querySelector( '[data-indexpilot-nav-empty]' );
		var groups = Array.prototype.slice.call( directory.querySelectorAll( '[data-indexpilot-group]' ) );

		if ( ! input || ! groups.length ) {
			return;
		}

		function applyFilter() {
			var raw = input.value;
			var normalized = normalizeQuery( raw );
			var totalVisible = 0;

			groups.forEach( function ( group ) {
				var cards = Array.prototype.slice.call( group.querySelectorAll( '[data-indexpilot-card]' ) );
				var countNode = group.querySelector( '[data-indexpilot-group-count]' );
				var visibleInGroup = 0;

				cards.forEach( function ( card ) {
					var haystack = card.getAttribute( 'data-search' ) || card.textContent || '';
					var matched = matchesDirectoryCard( normalized, haystack );

					card.hidden = ! matched;
					if ( matched ) {
						visibleInGroup += 1;
					}
				} );

				if ( countNode ) {
					countNode.textContent = String( visibleInGroup );
				}

				group.hidden = 0 === visibleInGroup;
				totalVisible += visibleInGroup;
			} );

			if ( clearBtn ) {
				clearBtn.hidden = '' === normalized;
			}

			if ( empty ) {
				empty.hidden = totalVisible > 0;
			}

			if ( status ) {
				if ( '' === normalized ) {
					status.textContent = '';
				} else if ( 0 === totalVisible ) {
					status.textContent = 'Подходящих разделов не найдено.';
				} else {
					status.textContent = 'Найдено разделов: ' + String( totalVisible );
				}
			}
		}

		function clearFilter() {
			input.value = '';
			applyFilter();
			input.focus();
		}

		input.addEventListener( 'input', applyFilter );
		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && '' !== input.value ) {
				event.preventDefault();
				clearFilter();
			}
		} );

		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', clearFilter );
		}

		if ( resetBtn ) {
			resetBtn.addEventListener( 'click', clearFilter );
		}
	}

	/* Подсказка сдвигается так, чтобы целиком помещаться в окне; у нижнего края открывается вверх. */
	function placeTip( icon ) {
		var rect = icon.getBoundingClientRect();
		var viewport = document.documentElement.clientWidth || window.innerWidth;
		var width = Math.min( TIP_WIDTH, viewport - GAP * 2 );
		var start = rect.left - 8;

		if ( start + width > viewport - GAP ) {
			start = viewport - GAP - width;
		}

		if ( start < GAP ) {
			start = GAP;
		}

		icon.style.setProperty( '--indexpilot-tip-left', Math.round( start - rect.left ) + 'px' );
		icon.style.setProperty( '--indexpilot-tip-width', Math.round( width ) + 'px' );
		icon.classList.toggle( 'is-above', rect.bottom > ( window.innerHeight || 0 ) - 220 && rect.top > 240 );
	}

	function onTipEvent( event ) {
		var icon = event.target && event.target.closest ? event.target.closest( '.indexpilot-help' ) : null;

		if ( icon ) {
			placeTip( icon );
		}
	}

	document.addEventListener( 'mouseover', onTipEvent );
	document.addEventListener( 'focusin', onTipEvent );

	// Касание на телефоне: значок получает фокус и подсказка открывается; повторное касание её закрывает.
	document.addEventListener( 'click', function ( event ) {
		var icon = event.target && event.target.closest ? event.target.closest( '.indexpilot-help' ) : null;

		if ( ! icon ) {
			return;
		}

		event.preventDefault();

		if ( document.activeElement === icon && icon.getAttribute( 'data-open' ) ) {
			icon.removeAttribute( 'data-open' );
			icon.blur();
		} else {
			placeTip( icon );
			icon.focus();
			icon.setAttribute( 'data-open', '1' );
		}
	} );

	document.addEventListener( 'focusout', function ( event ) {
		if ( event.target && event.target.removeAttribute && event.target.classList && event.target.classList.contains( 'indexpilot-help' ) ) {
			event.target.removeAttribute( 'data-open' );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key && document.activeElement && document.activeElement.classList && document.activeElement.classList.contains( 'indexpilot-help' ) ) {
			document.activeElement.blur();
		}
	} );

	if ( document.body && document.body.classList.contains( 'indexpilot-screen' ) ) {
		wrapTables( document.getElementById( 'wpbody-content' ) || document.body );
		scrollActiveIntoView( '.indexpilot-top-nav .indexpilot-section-nav', '.is-active' );
		scrollActiveIntoView( '.indexpilot-group-tabs .nav-tab-wrapper', '.nav-tab-active' );

		Array.prototype.forEach.call( document.querySelectorAll( '[data-indexpilot-directory]' ), initDirectoryFilter );
	}

	var panel = document.getElementById( 'indexpilot-panel' );

	if ( panel ) {
		wrapTables( panel );
	}
}() );
