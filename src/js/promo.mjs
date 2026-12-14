/**
 * Promotional blocks: deal countdowns and coupon copy buttons.
 *
 * Countdowns count to the sale end the server read from the product
 * (`data-wub-countdown`, milliseconds since the epoch). At zero they say the
 * offer ended and stop; they never restart.
 */

const pad = ( value ) => String( value ).padStart( 2, '0' );

/**
 * @param {HTMLElement} root Countdown element.
 */
function countdown( root ) {
	const end = Number( root.dataset.wubCountdown );
	if ( ! ( end > 0 ) ) {
		return;
	}
	const values = {};
	root.querySelectorAll( '[data-unit]' ).forEach( ( el ) => {
		values[ el.dataset.unit ] = el;
	} );

	let timer = 0;
	function tick() {
		const left = Math.max( 0, Math.floor( ( end - Date.now() ) / 1000 ) );
		if ( 0 === left ) {
			window.clearInterval( timer );
			root.classList.add( 'is-ended' );
			const caption = root.querySelector( '.wub-countdown__caption' );
			if ( caption ) {
				caption.textContent = root.dataset.ended || '';
			}
			return;
		}
		const parts = {
			d: Math.floor( left / 86400 ),
			h: Math.floor( ( left % 86400 ) / 3600 ),
			m: Math.floor( ( left % 3600 ) / 60 ),
			s: left % 60,
		};
		Object.entries( parts ).forEach( ( [ key, value ] ) => {
			if ( values[ key ] ) {
				values[ key ].textContent = pad( value );
			}
		} );
	}
	tick();
	timer = window.setInterval( tick, 1000 );
}

/**
 * @param {HTMLButtonElement} button Copy button.
 */
function copyButton( button ) {
	if ( ! window.navigator.clipboard || ! window.isSecureContext ) {
		return;
	}
	const label = button.textContent;
	const status = button.parentElement?.querySelector( '[role="status"]' );
	let reset = 0;
	button.hidden = false;
	button.addEventListener( 'click', () => {
		window.navigator.clipboard
			.writeText( button.dataset.wubCopy || '' )
			.then( () => {
				button.textContent = button.dataset.copied || label;
				if ( status ) {
					status.textContent = button.dataset.copied || '';
				}
				window.clearTimeout( reset );
				reset = window.setTimeout( () => {
					button.textContent = label;
					if ( status ) {
						status.textContent = '';
					}
				}, 2000 );
			} )
			.catch( () => {} );
	} );
}

document.querySelectorAll( '[data-wub-countdown]' ).forEach( countdown );
document.querySelectorAll( '[data-wub-copy]' ).forEach( copyButton );
