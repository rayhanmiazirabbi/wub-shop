/**
 * Mini-cart drawer: "Return to shop" in the empty cart just closes the drawer.
 * The button is rendered in the browser by WooCommerce, so the click is
 * delegated. Anything but a plain left click keeps the link's normal behaviour.
 */

document.addEventListener( 'click', ( event ) => {
	const link = event.target.closest?.(
		'.wc-block-mini-cart__drawer .wc-block-mini-cart__shopping-button'
	);
	if (
		! link ||
		event.defaultPrevented ||
		event.button !== 0 ||
		event.metaKey ||
		event.ctrlKey ||
		event.shiftKey ||
		event.altKey
	) {
		return;
	}
	const close = link
		.closest( '.wc-block-mini-cart__drawer' )
		?.querySelector( '.wc-block-components-drawer__close' );
	if ( close ) {
		event.preventDefault();
		close.click();
	}
} );
