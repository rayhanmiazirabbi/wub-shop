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
const pending = new WeakMap();

/**
 * Start (once) and share the form fetch so hover/focus can warm it up.
 *
 * @param {HTMLDialogElement} dialog Login dialog.
 * @return {Promise<boolean>} Whether a form is in the dialog.
 */
function loadForm( dialog ) {
	if ( ! pending.has( dialog ) ) {
		const request = fetchForm( dialog ).catch( () => false );
		pending.set( dialog, request );
		request.then( ( ok ) => {
			if ( ! ok ) {
				pending.delete( dialog );
			}
		} );
	}
	return pending.get( dialog );
}

/**
 * Add a show/hide toggle to each password field that lacks one.
 *
 * @param {Element} root Form container.
 */
function addPasswordToggles( root ) {
	root.querySelectorAll( 'input[type="password"]' ).forEach( ( input ) => {
		if ( input.closest( '.wub-login__password' ) ) {
			return;
		}
		const wrap = document.createElement( 'span' );
		wrap.className = 'wub-login__password';
		input.parentNode.insertBefore( wrap, input );
		wrap.append( input );
		wrap.closest( '.password-input' )
			?.querySelector( '.show-password-input' )
			?.remove();
		const toggle = document.createElement( 'button' );
		toggle.type = 'button';
		toggle.className = 'wub-login__reveal';
		toggle.setAttribute( 'aria-pressed', 'false' );
		toggle.textContent = 'Show';
		toggle.setAttribute( 'aria-label', 'Show password' );
		toggle.addEventListener( 'click', () => {
			const show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			toggle.textContent = show ? 'Hide' : 'Show';
			toggle.setAttribute( 'aria-pressed', String( show ) );
			toggle.setAttribute(
				'aria-label',
				show ? 'Hide password' : 'Show password'
			);
		} );
		wrap.append( toggle );
	} );
}

/**
 * @param {HTMLDialogElement} dialog Login dialog.
 * @return {Promise<boolean>} Whether a form is in the dialog.
 */
async function fetchForm( dialog ) {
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
	addPasswordToggles( node );
	const register = document.createElement( 'p' );
	register.className = 'wub-login__register';
	const link = document.createElement( 'a' );
	link.href = dialog.dataset.accountUrl;
	link.textContent = dialog.dataset.registerLabel || 'Create an account';
	register.append( link );
	body.append( register );
	return true;
}

/**
 * Submit in place: wrong credentials show the error inside the dialog and keep
 * what the visitor typed; success goes to the redirect target.
 *
 * @param {HTMLFormElement}   form   Sign-in form.
 * @param {HTMLDialogElement} dialog Login dialog.
 */
async function submitForm( form, dialog ) {
	const button = form.querySelector( '[type="submit"]' );
	const data = new window.FormData( form );
	if ( button?.name ) {
		data.set( button.name, button.value );
	}
	if ( button ) {
		button.disabled = true;
	}
	form.setAttribute( 'aria-busy', 'true' );
	try {
		const response = await window.fetch(
			form.action || window.location.href,
			{
				method: 'POST',
				body: data,
				credentials: 'same-origin',
			}
		);
		const doc = new window.DOMParser().parseFromString(
			await response.text(),
			'text/html'
		);
		const next = doc.querySelector( FORM );
		if ( ! next ) {
			window.location.assign(
				data.get( 'redirect' ) || window.location.href
			);
			return;
		}
		// Keep the typed username; take the fresh nonce and the error text.
		const nonce = next.querySelector(
			'input[name="woocommerce-login-nonce"]'
		);
		const own = form.querySelector(
			'input[name="woocommerce-login-nonce"]'
		);
		if ( nonce && own ) {
			own.value = nonce.value;
		}
		form.querySelector( '.wub-login__error' )?.remove();
		const message = doc.querySelector(
			'.woocommerce-error, .woocommerce-notices-wrapper [role="alert"]'
		);
		const note = document.createElement( 'div' );
		note.className = 'wub-login__error';
		note.setAttribute( 'role', 'alert' );
		note.textContent = message
			? message.textContent.replace( /\s+/g, ' ' ).trim()
			: 'Sign-in failed. Please try again.';
		form.prepend( note );
		const password = form.querySelector( 'input[type="password"]' );
		if ( password ) {
			password.value = '';
			password.focus();
		}
	} catch {
		window.location.assign( dialog.dataset.accountUrl );
	} finally {
		if ( button ) {
			button.disabled = false;
		}
		form.removeAttribute( 'aria-busy' );
	}
}

// Warm the form up before the click so the dialog opens instantly.
for ( const type of [ 'pointerover', 'focusin' ] ) {
	document.addEventListener( type, ( event ) => {
		const opener =
			event.target instanceof window.Element &&
			event.target.closest( '[data-wub-login-open]' );
		const dialog =
			opener &&
			document.getElementById(
				opener.getAttribute( 'data-wub-login-open' )
			);
		if ( dialog instanceof window.HTMLDialogElement ) {
			loadForm( dialog );
		}
	} );
}

document.addEventListener( 'submit', ( event ) => {
	const form = event.target;
	const dialog =
		form instanceof window.HTMLFormElement &&
		form.closest( 'dialog.wub-login__dialog' );
	if ( dialog ) {
		event.preventDefault();
		submitForm( form, dialog );
	}
} );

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
