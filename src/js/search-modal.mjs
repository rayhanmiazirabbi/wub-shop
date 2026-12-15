/**
 * Live-search modal. Opens from the header search bar / mobile search icon,
 * previews products from the Store API, and links to full search results.
 */

const data = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/search-modal' )
		?.textContent ?? '{}'
);
const i18n = data.i18n || {};

const dialog = document.getElementById( 'wub-search-modal' );
if ( dialog instanceof window.HTMLDialogElement ) {
	const input = dialog.querySelector( '#wub-search-modal-input' );
	const clearBtn = dialog.querySelector( '[data-wub-search-clear]' );
	const chipsEl = dialog.querySelector( '[data-wub-search-chips]' );
	const headingEl = dialog.querySelector( '[data-wub-search-heading]' );
	const statusEl = dialog.querySelector( '[data-wub-search-status]' );
	const gridEl = dialog.querySelector( '[data-wub-search-grid]' );
	const footerEl = dialog.querySelector( '[data-wub-search-footer]' );
	const viewAllLink = dialog.querySelector( '[data-wub-search-all]' );
	const liveEl = dialog.querySelector( '[data-wub-search-live]' );
	const recentEl = dialog.querySelector( '[data-wub-search-recent]' );
	const recentListEl = dialog.querySelector(
		'[data-wub-search-recent-list]'
	);
	const recentClearBtn = dialog.querySelector(
		'[data-wub-search-recent-clear]'
	);
	const form = dialog.querySelector( 'form' );

	const RECENT_KEY = 'wubShopRecentSearches';
	const RECENT_MAX = 6;

	let initialCache = null;
	let controller = null;
	let timer = 0;
	let seq = 0;
	let activeIndex = -1;

	const decode = ( value ) =>
		new window.DOMParser().parseFromString(
			String( value || '' ),
			'text/html'
		).documentElement.textContent || '';

	const getRecent = () => {
		try {
			const list = JSON.parse(
				window.localStorage.getItem( RECENT_KEY ) || '[]'
			);
			return Array.isArray( list )
				? list
						.filter( ( v ) => 'string' === typeof v )
						.slice( 0, RECENT_MAX )
				: [];
		} catch {
			return [];
		}
	};

	const setRecent = ( list ) => {
		try {
			if ( list.length ) {
				window.localStorage.setItem(
					RECENT_KEY,
					JSON.stringify( list )
				);
			} else {
				window.localStorage.removeItem( RECENT_KEY );
			}
		} catch {
			// Storage unavailable (private mode); recent searches are optional.
		}
	};

	const saveRecent = ( rawQuery ) => {
		const query = String( rawQuery || '' )
			.trim()
			.slice( 0, 80 );
		if ( query.length < 2 ) {
			return;
		}
		const list = getRecent().filter(
			( v ) => v.toLowerCase() !== query.toLowerCase()
		);
		list.unshift( query );
		setRecent( list.slice( 0, RECENT_MAX ) );
	};

	const renderRecent = () => {
		const list = input.value.trim() ? [] : getRecent();
		recentListEl.replaceChildren();
		recentEl.hidden = 0 === list.length;
		list.forEach( ( term ) => {
			const btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'wub-search-modal__chip';
			btn.textContent = term;
			btn.addEventListener( 'click', () => {
				input.value = term;
				syncClear();
				fetchProducts( term );
				input.focus();
			} );
			recentListEl.append( btn );
		} );
	};

	const getOptions = () =>
		Array.from( gridEl.querySelectorAll( '[role="option"]' ) );

	const setActive = ( index ) => {
		const options = getOptions();
		options.forEach( ( o ) => {
			o.setAttribute( 'aria-selected', 'false' );
			o.classList.remove( 'is-active' );
		} );
		if ( index < 0 || index >= options.length ) {
			activeIndex = -1;
			input.removeAttribute( 'aria-activedescendant' );
			return;
		}
		activeIndex = index;
		const opt = options[ index ];
		opt.setAttribute( 'aria-selected', 'true' );
		opt.classList.add( 'is-active' );
		input.setAttribute( 'aria-activedescendant', opt.id );
		opt.scrollIntoView( { block: 'nearest' } );
	};

	const setExpanded = ( expanded ) => {
		input.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
	};

	const clearResults = () => {
		gridEl.replaceChildren();
		chipsEl.replaceChildren();
		chipsEl.hidden = true;
		headingEl.hidden = true;
		footerEl.hidden = true;
		setActive( -1 );
		setExpanded( false );
		liveEl.textContent = '';
	};

	// Append text with query terms wrapped in <mark>, using DOM nodes only.
	const appendHighlighted = ( el, text, query ) => {
		const terms = String( query || '' )
			.trim()
			.split( /\s+/ )
			.filter( Boolean )
			.map( ( t ) => t.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) );
		if ( ! terms.length ) {
			el.textContent = text;
			return;
		}
		const re = new RegExp( '(' + terms.join( '|' ) + ')', 'gi' );
		let last = 0;
		let m = re.exec( text );
		while ( m ) {
			if ( m.index > last ) {
				el.append(
					document.createTextNode( text.slice( last, m.index ) )
				);
			}
			const mark = document.createElement( 'mark' );
			mark.textContent = m[ 0 ];
			el.append( mark );
			last = m.index + m[ 0 ].length;
			if ( 0 === m[ 0 ].length ) {
				re.lastIndex++;
			}
			m = re.exec( text );
		}
		if ( last < text.length ) {
			el.append( document.createTextNode( text.slice( last ) ) );
		}
	};

	const searchPageUrl = ( query ) => {
		const url = new URL( data.homeUrl || '/', window.location.href );
		if ( query ) {
			url.searchParams.set( 's', query );
			url.searchParams.set( 'post_type', 'product' );
		}
		return url.href;
	};

	const renderChips = ( products, query ) => {
		chipsEl.replaceChildren();
		const items = [];
		if ( ! query && Array.isArray( data.chips ) ) {
			data.chips.slice( 0, 5 ).forEach( ( chip ) => {
				items.push( { label: chip.label, href: chip.url } );
			} );
		} else if ( query && Array.isArray( products ) ) {
			items.push( { label: query, query } );
			const seen = new Set( [ query.toLowerCase() ] );
			products.slice( 0, 4 ).forEach( ( p ) => {
				const title = decode( p.name );
				const lower = title.toLowerCase();
				if ( title && ! seen.has( lower ) ) {
					seen.add( lower );
					items.push( { label: title, query: title } );
				}
			} );
		}
		if ( 0 === items.length ) {
			chipsEl.hidden = true;
			return;
		}
		items.forEach( ( item ) => {
			if ( item.href ) {
				const a = document.createElement( 'a' );
				a.className = 'wub-search-modal__chip';
				a.href = item.href;
				a.textContent = item.label;
				chipsEl.append( a );
			} else {
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'wub-search-modal__chip';
				btn.textContent = item.label;
				btn.addEventListener( 'click', () => {
					input.value = item.query;
					syncClear();
					fetchProducts( item.query );
					input.focus();
				} );
				chipsEl.append( btn );
			}
		} );
		chipsEl.hidden = false;
	};

	const renderProducts = ( products, query ) => {
		gridEl.replaceChildren();
		setActive( -1 );
		renderChips( products, query );
		renderRecent();

		if ( ! Array.isArray( products ) || 0 === products.length ) {
			headingEl.hidden = true;
			footerEl.hidden = true;
			setExpanded( false );
			statusEl.textContent =
				i18n.noResults || 'No matching products found.';
			liveEl.textContent = statusEl.textContent;
			return;
		}

		statusEl.textContent = '';
		headingEl.hidden = false;
		headingEl.textContent = i18n.products || 'Products';

		const shown = products.slice( 0, 8 );
		shown.forEach( ( product, i ) => {
			const li = document.createElement( 'li' );
			li.className = 'wub-search-modal__card';
			li.id = 'wub-search-option-' + i;
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'aria-selected', 'false' );

			const link = document.createElement( 'a' );
			link.className = 'wub-search-modal__card-link';
			link.href = product.permalink || '#';
			link.tabIndex = -1;
			link.addEventListener( 'click', () => saveRecent( query ) );

			const media = document.createElement( 'span' );
			media.className = 'wub-search-modal__media';

			const img = document.createElement( 'img' );
			const firstImg = ( product.images || [] )[ 0 ] || {};
			img.src =
				firstImg.thumbnail || firstImg.src || data.placeholder || '';
			img.alt = decode( firstImg.alt || product.name );
			img.loading = 'lazy';
			img.decoding = 'async';
			media.append( img );

			const title = document.createElement( 'span' );
			title.className = 'wub-search-modal__title';
			appendHighlighted( title, decode( product.name ), query );

			const price = document.createElement( 'span' );
			price.className = 'wub-search-modal__price';
			price.innerHTML = product.price_html || '';

			link.append( media, title, price );
			li.append( link );
			gridEl.append( li );
		} );

		setExpanded( true );
		const count = shown.length;
		liveEl.textContent = query
			? ( i18n.resultCount || '%d results available' ).replace(
					'%d',
					String( count )
				)
			: '';

		if ( query ) {
			viewAllLink.href = searchPageUrl( query );
			viewAllLink.textContent = i18n.viewAll || 'View all';
			footerEl.hidden = false;
		} else {
			footerEl.hidden = true;
		}
	};

	const fetchProducts = async ( rawQuery ) => {
		const query = String( rawQuery || '' ).trim();
		const id = ++seq;
		if ( controller ) {
			controller.abort();
			controller = null;
		}
		if ( ! query && initialCache ) {
			statusEl.textContent = '';
			renderProducts( initialCache, '' );
			return;
		}

		controller = new window.AbortController();
		const signal = controller.signal;
		// Drop stale results immediately so they are never shown while loading.
		clearResults();
		renderRecent();
		dialog.setAttribute( 'aria-busy', 'true' );
		statusEl.textContent = i18n.loading || 'Searching…';

		try {
			const url = new URL( data.storeApiUrl, window.location.href );
			url.searchParams.set( 'per_page', '8' );
			if ( query ) {
				url.searchParams.set( 'search', query );
			} else {
				url.searchParams.set( 'orderby', 'popularity' );
			}
			const res = await window.fetch( url, {
				headers: { Accept: 'application/json' },
				signal,
			} );
			if ( ! res.ok ) {
				throw new Error( String( res.status ) );
			}
			const products = await res.json();
			if ( id !== seq ) {
				return;
			}
			if ( ! query ) {
				initialCache = products;
			}
			dialog.removeAttribute( 'aria-busy' );
			renderProducts( products, query );
		} catch ( err ) {
			if ( 'AbortError' !== err.name && id === seq ) {
				dialog.removeAttribute( 'aria-busy' );
				statusEl.textContent = '';
			}
		}
	};

	const syncClear = () => {
		clearBtn.hidden = '' === input.value;
	};

	const openModal = ( initialValue = '' ) => {
		if ( dialog.open ) {
			return;
		}
		if ( initialValue ) {
			input.value = initialValue;
		}
		syncClear();
		dialog.showModal();
		input.focus();
		renderRecent();
		fetchProducts( input.value );
	};

	const resetModal = () => {
		seq++;
		window.clearTimeout( timer );
		if ( controller ) {
			controller.abort();
			controller = null;
		}
		dialog.removeAttribute( 'aria-busy' );
		input.value = '';
		syncClear();
		clearResults();
		statusEl.textContent = '';
		recentEl.hidden = true;
	};

	dialog.addEventListener( 'close', resetModal );

	input.addEventListener( 'keydown', ( event ) => {
		const options = getOptions();
		const last = options.length - 1;
		switch ( event.key ) {
			case 'ArrowDown':
				if ( options.length ) {
					event.preventDefault();
					setActive( activeIndex >= last ? 0 : activeIndex + 1 );
				}
				break;
			case 'ArrowUp':
				if ( options.length ) {
					event.preventDefault();
					setActive( activeIndex <= 0 ? last : activeIndex - 1 );
				}
				break;
			case 'Home':
			case 'End':
				if ( options.length && activeIndex >= 0 ) {
					event.preventDefault();
					setActive( 'Home' === event.key ? 0 : last );
				}
				break;
			case 'Enter':
				if ( activeIndex >= 0 && options[ activeIndex ] ) {
					event.preventDefault();
					const link = options[ activeIndex ].querySelector( 'a' );
					if ( link ) {
						saveRecent( input.value );
						link.click();
					}
				}
				break;
			default:
		}
	} );

	input.addEventListener( 'focus', renderRecent );

	form.addEventListener( 'submit', () => saveRecent( input.value ) );
	viewAllLink.addEventListener( 'click', () => saveRecent( input.value ) );

	recentClearBtn.addEventListener( 'click', () => {
		setRecent( [] );
		renderRecent();
		input.focus();
	} );

	input.addEventListener( 'input', () => {
		syncClear();
		setActive( -1 );
		renderRecent();
		window.clearTimeout( timer );
		timer = window.setTimeout( () => fetchProducts( input.value ), 200 );
	} );

	clearBtn.addEventListener( 'click', () => {
		input.value = '';
		syncClear();
		fetchProducts( '' );
		input.focus();
	} );

	dialog.addEventListener( 'click', ( event ) => {
		const target = event.target;
		if (
			target === dialog ||
			( target instanceof window.Element &&
				target.closest( '[data-wub-search-close]' ) )
		) {
			dialog.close();
		}
	} );

	document.addEventListener( 'click', ( event ) => {
		const target = event.target;
		if ( ! ( target instanceof window.Element ) ) {
			return;
		}

		const desktopSearch = target.closest( '.wub-desktop-search' );
		if ( desktopSearch ) {
			if ( target.closest( '.wp-block-search__button' ) ) {
				const barInput = desktopSearch.querySelector(
					'.wp-block-search__input'
				);
				if ( barInput && barInput.value.trim() ) {
					return;
				}
			}
			event.preventDefault();
			const barInput = desktopSearch.querySelector(
				'.wp-block-search__input'
			);
			openModal( barInput ? barInput.value : '' );
			return;
		}

		const mobileSummary = target.closest( '.wub-product-search > summary' );
		if ( mobileSummary ) {
			event.preventDefault();
			openModal();
		}
	} );
}
