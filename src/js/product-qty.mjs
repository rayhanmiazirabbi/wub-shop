/**
 * Single-product quantity stepper (- / + buttons) matching Auroveil's pill
 * stepper. Enhances native `<input type="number" class="qty">` progressively.
 *
 * - The quantity can never be below 1: values are clamped on input commit
 *   (change/blur) and the stepper buttons stop at the limits.
 * - Buttons expose their state (`aria-disabled`) and control the input.
 */

const data = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/product-qty' )
		?.textContent ?? '{}'
);
const text = ( key, fallback ) => data.i18n?.[ key ] ?? fallback;

/**
 * Current limits. WooCommerce rewrites min/max when a variation is chosen, so
 * they are read on every use, never cached.
 *
 * @param {HTMLInputElement} input
 * @return {{min: number, max: number, step: number}} Limits; min is never below 1.
 */
function limits( input ) {
	const min = Math.max( 1, Number( input.min ) || 1 );
	const max =
		'' !== input.max && Number( input.max ) >= min
			? Number( input.max )
			: Infinity;
	const step = Number( input.step ) > 0 ? Number( input.step ) : 1;
	return { min, max, step };
}

/**
 * Clamp the input into its limits, treating empty/NaN/0 as the minimum.
 *
 * @param {HTMLInputElement} input
 * @return {boolean} Whether the value was changed.
 */
function clamp( input ) {
	const { min, max } = limits( input );
	const raw = Number( input.value );
	const next =
		Number.isFinite( raw ) && '' !== input.value
			? Math.min( max, Math.max( min, Math.round( raw ) ) )
			: min;
	if ( String( next ) === input.value ) {
		return false;
	}
	input.value = String( next );
	return true;
}

function enhanceQty( wrap ) {
	const input = wrap.querySelector( 'input.qty[type="number"]' );
	if ( ! input || wrap.querySelector( '.wub-qty-btn' ) ) {
		return;
	}

	wrap.classList.add( 'wub-qty-stepper' );
	wrap.setAttribute( 'role', 'group' );
	if (
		! wrap.hasAttribute( 'aria-label' ) &&
		! wrap.hasAttribute( 'aria-labelledby' )
	) {
		wrap.setAttribute( 'aria-label', text( 'group', 'Quantity' ) );
	}
	if (
		! input.getAttribute( 'aria-label' ) &&
		! document.querySelector( `label[for="${ input.id }"]` )
	) {
		input.setAttribute( 'aria-label', text( 'input', 'Product quantity' ) );
	}
	input.setAttribute( 'inputmode', 'numeric' );

	const buttons = [];
	const syncState = () => {
		const { min, max } = limits( input );
		const current = Number( input.value ) || min;
		buttons[ 0 ].setAttribute( 'aria-disabled', String( current <= min ) );
		buttons[ 1 ].setAttribute( 'aria-disabled', String( current >= max ) );
	};

	const commit = () => {
		if ( clamp( input ) ) {
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		syncState();
	};

	const makeBtn = ( label, delta ) => {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'wub-qty-btn';
		btn.setAttribute( 'aria-label', label );
		if ( input.id ) {
			btn.setAttribute( 'aria-controls', input.id );
		}
		btn.textContent = delta < 0 ? '−' : '+';
		btn.addEventListener( 'click', () => {
			const { min, max, step } = limits( input );
			const current = Number( input.value ) || min;
			const next = Math.min(
				max,
				Math.max( min, current + delta * step )
			);
			if ( next !== current ) {
				input.value = String( next );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			syncState();
		} );
		return btn;
	};

	buttons.push(
		makeBtn( text( 'decrease', 'Decrease quantity' ), -1 ),
		makeBtn( text( 'increase', 'Increase quantity' ), 1 )
	);
	wrap.prepend( buttons[ 0 ] );
	wrap.append( buttons[ 1 ] );

	// Typing 0, empty or a negative number snaps back to a valid value once committed.
	input.addEventListener( 'change', commit );
	input.addEventListener( 'blur', commit );
	input.addEventListener( 'input', syncState );
	// WooCommerce changes min/max/value when a variation is found or reset.
	new window.MutationObserver( syncState ).observe( input, {
		attributes: true,
		attributeFilter: [ 'min', 'max', 'step' ],
	} );
	input.form?.addEventListener( 'submit', () => clamp( input ) );
	// A submit button click validates before the form's own handlers run.
	input.form?.addEventListener(
		'click',
		( event ) => {
			if ( event.target.closest?.( '[type="submit"]' ) ) {
				clamp( input );
			}
		},
		true
	);

	commit();
}

document
	.querySelectorAll( '.wub-product-summary .quantity' )
	.forEach( enhanceQty );
