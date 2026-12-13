/**
 * Header login modal. Loaded only on pages that render `wub-shop/login-modal`
 * for a guest. Opens the <dialog> instead of following the account link, and
 * loads the sign-in form from the My Account page on first open so its nonce is
 * always fresh. If anything fails the visitor is sent to the My Account page.
 */

const FORM = 'form.woocommerce-form-login, form#loginform';

/**
 * @param {HTMLDialogElement} dialog Login dialog.
 * @return {Promise<boolean>} Whether a form is in the dialog.
 */
async function loadForm( dialog ) {
	const body = dialog.querySelector( '[data-wub-login-body]' );
	if ( body.querySelector( 'form' ) ) {
		return true;
	}
	const url = new URL( dialog.dataset.accountUrl, window.location.href );
	if ( url.origin !== window.location.origin ) {
		return false;
	}
	const response = await window.fetch( url, { credentials: 'same-origin' } );
	if ( ! response.ok ) {
		return false;
	}
	const doc = new window.DOMParser().parseFromString(
		await response.text(),
		'text/html'
	);
	const form = doc.querySelector( FORM );
	if ( ! form ) {
		return false;
	}
	const node = document.importNode( form, true );
	const redirect = document.createElement( 'input' );
	redirect.type = 'hidden';
	redirect.name = 'redirect';
	redirect.value = window.location.href;
	node.append( redirect );
	body.replaceChildren( node );
	return true;
}

document.addEventListener( 'click', async ( event ) => {
	const target = event.target;
	if ( ! ( target instanceof window.Element ) ) {
		return;
	}

	const opener = target.closest( '[data-wub-login-open]' );
	if ( opener ) {
		const dialog = document.getElementById(
			opener.getAttribute( 'data-wub-login-open' )
		);
		if (
			! ( dialog instanceof window.HTMLDialogElement ) ||
			event.defaultPrevented ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey
		) {
			return;
		}
		event.preventDefault();
		try {
			if ( ! ( await loadForm( dialog ) ) ) {
				throw new Error( 'No sign-in form' );
			}
			dialog.showModal();
			dialog.querySelector( 'input' )?.focus();
		} catch {
			window.location.assign( opener.href );
		}
		return;
	}

	const dialog = target.closest( 'dialog.wub-login__dialog' );
	if ( dialog && target.closest( '[data-wub-login-close]' ) ) {
		dialog.close();
	} else if (
		target instanceof window.HTMLDialogElement &&
		target.matches( '.wub-login__dialog' )
	) {
		// A click on the backdrop targets the dialog element itself.
		target.close();
	}
} );
