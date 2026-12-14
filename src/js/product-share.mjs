/**
 * Product share: use the native share sheet where the Web Share API exists,
 * otherwise keep the <details> menu of share links and add "Copy link".
 */

const config = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/product-share' )
		?.textContent ?? '{}'
);
const i18n = config.i18n ?? {};

/**
 * @param {HTMLElement} root Share wrapper.
 * @param {string}      text Status message.
 */
function announce( root, text ) {
	const status = root.querySelector( '[data-wub-share-status]' );
	if ( status ) {
		status.textContent = '';
		window.setTimeout( () => ( status.textContent = text ), 50 );
	}
}

/**
 * @param {string} url Text to copy.
 * @return {Promise<void>} Resolves when copied.
 */
async function copy( url ) {
	if ( navigator.clipboard?.writeText ) {
		return navigator.clipboard.writeText( url );
	}
	const field = document.createElement( 'textarea' );
	field.value = url;
	field.setAttribute( 'readonly', '' );
	field.style.position = 'fixed';
	field.style.opacity = '0';
	document.body.append( field );
	field.select();
	const ok = document.execCommand( 'copy' );
	field.remove();
	if ( ! ok ) {
		throw new Error( 'copy failed' );
	}
}

document.querySelectorAll( '[data-wub-share]' ).forEach( ( root ) => {
	const url = root.dataset.url ?? window.location.href;
	const title = root.dataset.title ?? document.title;
	const details = root.querySelector( 'details' );
	const summary = root.querySelector( 'summary' );

	root.querySelector( '[data-wub-share-copy-item]' )?.removeAttribute(
		'hidden'
	);

	const data = { title, url };
	if (
		navigator.share &&
		( ! navigator.canShare || navigator.canShare( data ) )
	) {
		summary?.addEventListener( 'click', ( event ) => {
			if ( details?.open ) {
				return;
			}
			event.preventDefault();
			navigator.share( data ).catch( ( error ) => {
				// Cancelled by the visitor: do nothing. Anything else: show the menu.
				if ( error?.name !== 'AbortError' && details ) {
					details.open = true;
				}
			} );
		} );
	}

	root.querySelector( '[data-wub-share-copy]' )?.addEventListener(
		'click',
		() => {
			copy( url )
				.then( () => announce( root, i18n.copied ?? 'Link copied' ) )
				.catch( () =>
					announce( root, i18n.failed ?? 'Could not copy the link' )
				);
		}
	);

	// Close the menu on Escape or a click elsewhere.
	document.addEventListener( 'click', ( event ) => {
		if ( details?.open && ! root.contains( event.target ) ) {
			details.open = false;
		}
	} );
	root.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && details?.open ) {
			details.open = false;
			summary?.focus();
		}
	} );
} );
