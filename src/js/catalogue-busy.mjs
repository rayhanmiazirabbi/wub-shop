/**
 * Catalogue feedback while filters or sorting reload the results.
 *
 * - Marks the results region `aria-busy` (CSS dims it) until the products change.
 * - Keeps the shopper at the results instead of jumping back to the top.
 *
 * Filters update the page in place through the Interactivity router; sorting
 * submits a form and reloads, so that case stores a flag for the next load.
 */

const RESULTS = '.wub-catalogue-results';
const TRIGGERS =
	'.wc-block-product-filters, .wp-block-woocommerce-catalog-sorting, .woocommerce-ordering, .wp-block-query-pagination, .wub-catalogue-views';
const FLAG = 'wub-catalogue-scroll';
const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

const results = document.querySelector( RESULTS );

/** Bring the top of the results into view when they start above the viewport. */
function anchor() {
	const target = document.querySelector( RESULTS );
	if ( ! target ) {
		return;
	}
	const rect = target.getBoundingClientRect();
	if ( rect.top < 0 || rect.top > window.innerHeight * 0.6 ) {
		target.scrollIntoView( {
			block: 'start',
			behavior: reduce ? 'auto' : 'smooth',
		} );
	}
}

try {
	if ( window.sessionStorage.getItem( FLAG ) ) {
		window.sessionStorage.removeItem( FLAG );
		window.requestAnimationFrame( anchor );
	}
} catch {
	// Storage can be blocked; the page then simply loads at the top.
}

if ( results ) {
	let timer = 0;
	let settle = 0;

	const clear = () => {
		window.clearTimeout( timer );
		window.clearTimeout( settle );
		results.removeAttribute( 'aria-busy' );
		results.classList.remove( 'is-busy' );
		try {
			window.sessionStorage.removeItem( FLAG );
		} catch {
			// Ignore.
		}
	};

	const busy = () => {
		results.setAttribute( 'aria-busy', 'true' );
		results.classList.add( 'is-busy' );
		// Never leave the results dimmed if nothing changes (for example a no-op click).
		window.clearTimeout( timer );
		timer = window.setTimeout( clear, 8000 );
	};

	// In-place updates: once the product markup stops changing, clear and anchor.
	new window.MutationObserver( () => {
		if ( ! results.classList.contains( 'is-busy' ) ) {
			return;
		}
		window.clearTimeout( settle );
		settle = window.setTimeout( () => {
			clear();
			anchor();
		}, 200 );
	} ).observe( results, { childList: true, subtree: true } );

	const remember = () => {
		try {
			window.sessionStorage.setItem( FLAG, '1' );
		} catch {
			// Ignore.
		}
	};

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest?.( 'a[href]' );
		if (
			link?.closest( TRIGGERS ) &&
			! link.closest( '.wub-catalogue-views' ) &&
			! event.defaultPrevented
		) {
			busy();
			remember();
		} else if (
			event.target.closest?.(
				'.wc-block-product-filters input, .wc-block-product-filters button'
			)
		) {
			busy();
		}
	} );

	document.addEventListener( 'change', ( event ) => {
		if ( event.target.closest?.( '.wc-block-product-filters' ) ) {
			busy();
		} else if (
			event.target.closest?.(
				'.woocommerce-ordering, .wp-block-woocommerce-catalog-sorting'
			)
		) {
			busy();
			remember();
		}
	} );

	// A normal page load starts clean, including when restored from the back/forward cache.
	window.addEventListener( 'pageshow', clear );
}
