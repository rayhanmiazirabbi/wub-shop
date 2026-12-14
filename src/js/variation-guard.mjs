/**
 * Variable-product purchase form helpers.
 *
 * 1. Add to cart / Buy now before every option is chosen: instead of
 *    WooCommerce's `alert()` (or a silent greyed button) show an inline
 *    `role="alert"` message naming the missing attributes, mark them, and move
 *    focus to the first one. The buttons are never really disabled.
 * 2. When a variation is found its (real) price replaces the summary price, and
 *    WooCommerce's own variation price block is kept only as a polite live
 *    region for assistive technology, so one price is visible at a time.
 */

const data = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/variation-guard' )
		?.textContent ?? '{}'
);
const text = ( key, fallback ) => data.i18n?.[ key ] ?? fallback;

const BUTTONS = '.single_add_to_cart_button';
const PRICE = '.wub-product-summary .wc-block-components-product-price';

const selectsOf = ( form ) =>
	Array.from( form.querySelectorAll( 'select[name^="attribute_"]' ) );

/**
 * Visible attribute name for a select, without a trailing colon.
 * @param {HTMLSelectElement} select Attribute select.
 */
function labelOf( select ) {
	const label = select.id
		? document.querySelector(
				`label[for="${ window.CSS.escape( select.id ) }"]`
			)
		: null;
	const name =
		label?.textContent ?? select.name.replace( /^attribute_(pa_)?/, '' );
	return name.replace( /[:\s]+$/, '' ).trim();
}

function listOf( names ) {
	if ( 'function' === typeof Intl.ListFormat ) {
		return new Intl.ListFormat(
			document.documentElement.lang || undefined,
			{ style: 'long', type: 'conjunction' }
		).format( names );
	}
	return names.join( ', ' );
}

/**
 * The first usable swatch (plugin Swatches hides the select) or the select itself.
 * @param {HTMLSelectElement} select Attribute select.
 */
function focusTarget( select ) {
	if ( select.classList.contains( 'wub-swatch-select' ) ) {
		const first = select.parentElement?.querySelector(
			'.wub-swatch:not(:disabled)'
		);
		if ( first ) {
			return first;
		}
	}
	return select;
}

function init( form ) {
	const error = document.createElement( 'p' );
	error.className = 'wub-var-error';
	error.setAttribute( 'role', 'alert' );
	error.id = `wub-var-error-${ form.dataset.product_id || Math.random().toString( 36 ).slice( 2 ) }`;
	( form.querySelector( '.variations' ) ?? form.firstElementChild ).after(
		error
	);

	const rowOf = ( select ) => select.parentElement;

	const clearOne = ( select ) => {
		select.removeAttribute( 'aria-invalid' );
		rowOf( select )?.classList.remove( 'wub-var-missing' );
		const ids = ( select.getAttribute( 'aria-describedby' ) ?? '' )
			.split( /\s+/ )
			.filter( ( id ) => id && id !== error.id );
		if ( ids.length ) {
			select.setAttribute( 'aria-describedby', ids.join( ' ' ) );
		} else {
			select.removeAttribute( 'aria-describedby' );
		}
	};

	const clearAll = () => {
		error.textContent = '';
		selectsOf( form ).forEach( clearOne );
	};

	form.addEventListener( 'change', ( event ) => {
		if ( event.target.matches?.( 'select[name^="attribute_"]' ) ) {
			if ( '' !== event.target.value ) {
				clearOne( event.target );
			}
			if (
				! selectsOf( form ).some( ( s ) =>
					s.matches( '[aria-invalid="true"]' )
				)
			) {
				error.textContent = '';
			}
		}
	} );

	// Capture phase on the form runs before WooCommerce's delegated alert() handler.
	form.addEventListener(
		'click',
		( event ) => {
			const button = event.target.closest?.( BUTTONS );
			if ( ! button || ! form.contains( button ) ) {
				return;
			}
			const missing = selectsOf( form ).filter( ( s ) => '' === s.value );
			const needsOptions =
				missing.length > 0 &&
				( button.classList.contains(
					'wc-variation-selection-needed'
				) ||
					button.classList.contains( 'disabled' ) );
			if ( ! needsOptions ) {
				// Everything is chosen; an unavailable combination is reported by WooCommerce itself.
				return;
			}
			event.preventDefault();
			event.stopImmediatePropagation();

			selectsOf( form ).forEach( clearOne );
			missing.forEach( ( select ) => {
				select.setAttribute( 'aria-invalid', 'true' );
				select.setAttribute(
					'aria-describedby',
					[ select.getAttribute( 'aria-describedby' ), error.id ]
						.filter( Boolean )
						.join( ' ' )
				);
				rowOf( select )?.classList.add( 'wub-var-missing' );
			} );
			// Clear first so a repeated click is announced again.
			error.textContent = '';
			const message = text(
				'choose',
				'Please choose %s before adding to cart'
			).replace( '%s', listOf( missing.map( labelOf ) ) );
			window.requestAnimationFrame( () => {
				error.textContent = message;
			} );
			focusTarget( missing[ 0 ] ).focus();
		},
		true
	);

	// WooCommerce triggers its variation events through jQuery only.
	const jq = window.jQuery;
	if ( ! jq ) {
		return;
	}
	const $form = jq( form );
	let original = null;

	$form.on( 'reset_data', clearAll );

	// One visible price: swap the summary price for the chosen variation's price.
	$form.on( 'found_variation', ( event, variation ) => {
		const target = document.querySelector( PRICE );
		if ( ! target || ! variation?.price_html ) {
			return;
		}
		original ??= target.innerHTML;
		target.innerHTML = variation.price_html;
		form.classList.add( 'wub-variation-priced' );
		form.querySelector( '.woocommerce-variation-price' )?.setAttribute(
			'aria-live',
			'polite'
		);
	} );
	$form.on( 'hide_variation reset_data', () => {
		const target = document.querySelector( PRICE );
		if ( target && null !== original ) {
			target.innerHTML = original;
			original = null;
		}
		form.classList.remove( 'wub-variation-priced' );
	} );
}

document
	.querySelectorAll( '.wub-product-summary form.variations_form' )
	.forEach( init );
