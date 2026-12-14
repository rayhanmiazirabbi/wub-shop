/**
 * Catalogue "Load more": progressive enhancement over the numbered pagination.
 *
 * The server always renders crawlable `<a href>` page links. This module hides
 * the numbers, adds a button, fetches the next page, and appends its products.
 * Without JavaScript, or if a request fails, the page links keep working.
 */

/**
 * Strings come from PHP (script module data) because the i18n package cannot
 * be imported from a script module yet.
 */
const data = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/load-more' )
		?.textContent ?? '{}'
);
const text = ( key, fallback ) => data.i18n?.[ key ] ?? fallback;

const ROOT = '.wub-catalogue .wp-block-woocommerce-product-collection';
const LIST = '.wc-block-product-template';
const PAGER = '.wp-block-query-pagination';
const NEXT = '.wp-block-query-pagination-next';

/**
 * Next-page URL from a pagination element, if there is a next page.
 *
 * @param {Document|Element} scope
 * @return {string|null} Same-origin URL or null.
 */
function nextUrl( scope ) {
	const href = scope.querySelector( `${ PAGER } ${ NEXT }` )?.href;
	if ( ! href ) {
		return null;
	}
	const url = new URL( href, window.location.href );
	return url.origin === window.location.origin ? url.href : null;
}

/**
 * @param {Element} root Product collection element.
 */
function enhance( root ) {
	const list = root.querySelector( LIST );
	const pager = root.querySelector( PAGER );
	if ( ! list || ! pager || ! nextUrl( root ) ) {
		return;
	}

	const button = document.createElement( 'button' );
	button.type = 'button';
	button.className = 'wub-load-more__button wp-element-button';
	button.textContent = text( 'more', 'Load more products' );

	const status = document.createElement( 'p' );
	status.className = 'wub-load-more__status screen-reader-text';
	status.setAttribute( 'role', 'status' );

	const wrap = document.createElement( 'div' );
	wrap.className = 'wub-load-more';
	wrap.append( button, status );

	root.classList.add( 'wub-load-more-active' );
	pager.after( wrap );

	let url = nextUrl( root );
	let busy = false;

	let observer;

	async function loadPage( automatic ) {
		if ( busy || ! url ) {
			return;
		}
		busy = true;
		observer?.disconnect();
		button.setAttribute( 'aria-disabled', 'true' );
		button.textContent = text( 'loading', 'Loading…' );

		try {
			const response = await fetch( url, {
				credentials: 'same-origin',
				headers: { Accept: 'text/html' },
			} );
			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}
			const doc = new window.DOMParser().parseFromString(
				await response.text(),
				'text/html'
			);
			const collection = doc.querySelector( ROOT );
			const incoming = collection?.querySelector( LIST );
			if ( ! incoming?.children.length ) {
				throw new Error( 'No product list in response' );
			}

			const items = [ ...incoming.children ].map( ( item ) =>
				document.importNode( item, true )
			);
			list.append( ...items );
			if ( ! automatic ) {
				items[ 0 ].querySelector( 'a' )?.focus();
			}

			url = nextUrl( collection );
			status.textContent = text( 'loaded', 'More products loaded.' );

			if ( url ) {
				button.removeAttribute( 'aria-disabled' );
				button.textContent = text( 'more', 'Load more products' );
				observer?.observe( button );
			} else {
				button.remove();
			}
		} catch {
			// Leave the numbered links usable as the fallback.
			root.classList.remove( 'wub-load-more-active' );
			wrap.remove();
		} finally {
			busy = false;
		}
	}

	button.addEventListener( 'click', () => loadPage( false ) );
	if ( data.scroll && window.IntersectionObserver ) {
		observer = new window.IntersectionObserver(
			( [ entry ] ) => {
				if ( entry.isIntersecting && button.isConnected ) {
					loadPage( true );
				}
			},
			{ rootMargin: '0px 0px 300px' }
		);
		observer.observe( button );
	}
}

document.querySelectorAll( ROOT ).forEach( enhance );
