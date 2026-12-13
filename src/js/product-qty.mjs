/**
 * Single-product quantity stepper (- / + buttons) matching Auroveil's pill
 * stepper. Enhances native `<input type="number" class="qty">` progressively.
 */

function enhanceQty( wrap ) {
	const input = wrap.querySelector( 'input.qty[type="number"]' );
	if ( ! input || wrap.querySelector( '.wub-qty-btn' ) ) {
		return;
	}

	wrap.classList.add( 'wub-qty-stepper' );

	const makeBtn = ( label, delta ) => {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'wub-qty-btn';
		btn.setAttribute( 'aria-label', label );
		btn.textContent = delta < 0 ? '−' : '+';
		btn.addEventListener( 'click', () => {
			const step = Number( input.step ) || 1;
			const min = '' !== input.min ? Number( input.min ) : 1;
			const max = '' !== input.max ? Number( input.max ) : Infinity;
			const current = Number( input.value ) || min;
			const next = Math.min( max, Math.max( min, current + delta * step ) );
			if ( next !== current ) {
				input.value = String( next );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
		return btn;
	};

	wrap.prepend( makeBtn( 'Decrease quantity', -1 ) );
	wrap.append( makeBtn( 'Increase quantity', 1 ) );
}

document.querySelectorAll( '.wub-product-summary .quantity' ).forEach( enhanceQty );
