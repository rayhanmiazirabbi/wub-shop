/**
 * Checkout trust badges: the server prints them after the checkout block,
 * which renders client-side. Move them under the Place order button once it
 * exists. Without JavaScript, or if the button never appears, they stay below
 * the checkout form.
 */

const badges = document.querySelector( '[data-wub-checkout-trust]' );
const ACTIONS = '.wc-block-checkout__actions';

/**
 * Place the badges after the checkout actions row, if it is rendered.
 *
 * @return {boolean} Whether the badges were placed.
 */
function place() {
	const actions = document.querySelector( ACTIONS );
	if ( ! badges || ! actions ) {
		return false;
	}
	if ( actions.nextElementSibling !== badges ) {
		actions.after( badges );
	}
	badges.classList.add( 'is-placed' );
	return true;
}

if ( badges ) {
	place();
	// The checkout re-renders its sidebar (sticky Place order, step changes), which can
	// replace the actions row. Keep the badges attached to whichever row is current.
	let queued = false;
	new window.MutationObserver( () => {
		if ( queued ) {
			return;
		}
		queued = true;
		window.requestAnimationFrame( () => {
			queued = false;
			place();
		} );
	} ).observe(
		document.querySelector( '.wp-block-woocommerce-checkout' ) ??
			document.body,
		{
			childList: true,
			subtree: true,
		}
	);
}
