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

	let initialCache = null;
	let controller = null;
	let timer = 0;

	const decode = ( value ) =>
		new window.DOMParser().parseFromString(
			String( value || '' ),
			'text/html'
		).documentElement.textContent || '';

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
		renderChips( products, query );

		if ( ! Array.isArray( products ) || 0 === products.length ) {
			headingEl.hidden = true;
			footerEl.hidden = true;
			statusEl.textContent = i18n.noResults || 'No matching products found.';
			return;
		}

		statusEl.textContent = '';
		headingEl.hidden = false;
		headingEl.textContent = i18n.products || 'Products';

		products.slice( 0, 8 ).forEach( ( product ) => {
			const li = document.createElement( 'li' );
			li.className = 'wub-search-modal__card';

			const link = document.createElement( 'a' );
			link.className = 'wub-search-modal__card-link';
			link.href = product.permalink || '#';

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
			title.textContent = decode( product.name );

			const price = document.createElement( 'span' );
			price.className = 'wub-search-modal__price';
			price.innerHTML = product.price_html || '';

			link.append( media, title, price );
			li.append( link );
			gridEl.append( li );
		} );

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
		if ( ! query && initialCache ) {
			renderProducts( initialCache, '' );
			return;
		}

		if ( controller ) {
			controller.abort();
		}
		controller = new window.AbortController();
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
				signal: controller.signal,
			} );
			if ( ! res.ok ) {
				throw new Error( String( res.status ) );
			}
			const products = await res.json();
			if ( ! query ) {
				initialCache = products;
			}
			renderProducts( products, query );
		} catch ( err ) {
			if ( 'AbortError' !== err.name ) {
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
		fetchProducts( input.value );
	};

	input.addEventListener( 'input', () => {
		syncClear();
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
