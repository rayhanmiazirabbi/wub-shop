/**
 * Dark mode toggle. Loaded only on pages that render `wub-shop/dark-mode-toggle`.
 * The saved choice is restored before first paint by a small inline script
 * (see WubShop\Layout\DarkMode); this module only handles clicks.
 */

const STORAGE_KEY = 'wub-theme';
const root = document.documentElement;

/**
 * @return {boolean} Whether the dark scheme is active.
 */
function isDark() {
	return root.getAttribute( 'data-wub-theme' ) === 'dark';
}

function sync() {
	document
		.querySelectorAll( '[data-wub-dark-toggle]' )
		.forEach( ( button ) =>
			button.setAttribute( 'aria-pressed', String( isDark() ) )
		);
}

document.addEventListener( 'click', ( event ) => {
	if ( ! event.target.closest?.( '[data-wub-dark-toggle]' ) ) {
		return;
	}
	const next = isDark() ? 'light' : 'dark';
	root.setAttribute( 'data-wub-theme', next );
	try {
		window.localStorage.setItem( STORAGE_KEY, next );
	} catch {
		// Storage can be blocked; the choice then lasts for this page only.
	}
	sync();
} );

sync();
