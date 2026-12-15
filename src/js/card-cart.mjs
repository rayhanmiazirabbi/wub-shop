/**
 * In-place cart actions for server-rendered and dynamically loaded cards.
 */

const config = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/card-cart' )
		?.textContent ?? '{}'
);
const labels = config.i18n;
const controls = '[data-wub-card-cart], .wub-qa-btn[data-product-id]';
const cards =
	'.wub-product-card, .wc-block-product, .wc-block-grid__product, .product';
const photos =
	'.wub-product-card__image, .wc-block-components-product-image img, .wc-block-grid__product-image img, .wp-post-image';
const cartTargets =
	'[data-wub-nav-cart], .wub-header-cart .wc-block-mini-cart__button, .wub-cart-link, header .wc-block-mini-cart__button';

/**
 * Create an element using text and properties.
 *
 * @param {string} tag        Tag name.
 * @param {Object} properties DOM properties.
 * @return {HTMLElement} Element.
 */
function element( tag, properties ) {
	return Object.assign( document.createElement( tag ), properties );
}

/**
 * Decode text formatted by the Store API.
 *
 * @param {string} value Store API text.
 * @return {string} Plain text.
 */
function decode( value ) {
	return new window.DOMParser().parseFromString( value, 'text/html' )
		.documentElement.textContent;
}

/**
 * Fetch JSON, with the current storefront session.
 *
 * @param {string|URL} url     Store API URL.
 * @param {Object}     options Fetch options.
 * @return {Promise<Object>} Response and data.
 */
async function request( url, options = {} ) {
	const response = await window.fetch( url, {
		credentials: 'same-origin',
		...options,
	} );
	const data = await response.json();
	if ( ! response.ok ) {
		throw Object.assign( new Error( decode( data.message || '' ) ), {
			code: data.code,
		} );
	}
	return { response, data };
}

let nonce;
let cartQueue = Promise.resolve();

/**
 * Add an item through WooCommerce. Limit retries to a rejected nonce, where
 * WooCommerce has already confirmed that the cart write did not run.
 *
 * @param {Object}  item  Item to add.
 * @param {boolean} retry Whether to obtain a fresh nonce after expiry.
 * @return {Promise<void>} Resolves after the cart write.
 */
async function addItem( item, retry = true ) {
	if ( ! nonce ) {
		const { response } = await request( config.cart, {
			cache: 'no-store',
		} );
		nonce = response.headers.get( 'Nonce' );
	}
	try {
		const { response } = await request( config.add, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				Nonce: nonce || '',
			},
			body: JSON.stringify( item ),
		} );
		nonce = response.headers.get( 'Nonce' ) || nonce;
	} catch ( error ) {
		if (
			retry &&
			[
				'woocommerce_rest_invalid_nonce',
				'woocommerce_rest_missing_nonce',
			].includes( error.code )
		) {
			nonce = null;
			await addItem( item, false );
			return;
		}
		throw error;
	}
}

/**
 * Serialize cart writes so separate clicks share the same WooCommerce session.
 *
 * @param {Object} item Item to add.
 * @return {Promise<void>} This item's result.
 */
function enqueueItem( item ) {
	const result = cartQueue.then( () => addItem( item ) );
	cartQueue = result.catch( () => {} );
	return result;
}

/**
 * Fly the card's image toward the visible cart control.
 *
 * @param {HTMLElement} trigger Card action.
 */
function flyToCart( trigger ) {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}
	const image = trigger.closest( cards )?.querySelector( photos );
	const targets = [ ...document.querySelectorAll( cartTargets ) ].filter(
		( target ) => target.getClientRects().length
	);
	const cart =
		targets.find( ( target ) => {
			const rect = target.getBoundingClientRect();
			return rect.bottom > 0 && rect.top < window.innerHeight;
		} ) || targets[ 0 ];
	if ( ! image?.currentSrc || ! cart ) {
		return;
	}

	const from = image.getBoundingClientRect();
	const size = Math.min( 88, from.width, from.height );
	if ( size <= 0 || from.bottom < 0 || from.top > window.innerHeight ) {
		return;
	}
	const to = ( cart.querySelector( 'svg' ) || cart ).getBoundingClientRect();
	const x = from.left + from.width / 2;
	const y = Math.max(
		size / 2,
		Math.min( window.innerHeight - size / 2, from.top + from.height / 2 )
	);
	const dx = to.left + to.width / 2 - x;
	const dy =
		Math.max( 0, Math.min( window.innerHeight, to.top + to.height / 2 ) ) -
		y;
	const copy = element( 'img', {
		className: 'wub-card-cart-flight',
		src: image.currentSrc,
		alt: '',
	} );
	copy.style.left = `${ x - size / 2 }px`;
	copy.style.top = `${ y - size / 2 }px`;
	copy.style.width = copy.style.height = `${ size }px`;
	document.body.append( copy );
	copy.animate(
		[
			{ transform: 'scale(1)' },
			{
				transform: `translate(${ dx * 0.5 }px, ${ dy * 0.5 - 38 }px) scale(0.65)`,
				offset: 0.5,
			},
			{
				transform: `translate(${ dx }px, ${ dy }px) scale(0.14)`,
				opacity: 0.15,
			},
		],
		{ duration: 610, easing: 'cubic-bezier(0.25, 0.65, 0.3, 1)' }
	).finished.then(
		() => copy.remove(),
		() => copy.remove()
	);
}

const feedback = new WeakMap();
let status;
let noticeTimer;

/**
 * Announce the result and leave a visible confirmation or error near the cart.
 *
 * @param {string} message Status text.
 */
function announce( message ) {
	window.clearTimeout( noticeTimer );
	status.textContent = message;
	noticeTimer = window.setTimeout( () => {
		status.textContent = '';
	}, 4400 );
}

/**
 * Notify WooCommerce listeners and animate only after a successful cart write.
 *
 * @param {HTMLElement} trigger Button that initiated the add.
 */
function added( trigger ) {
	trigger.classList.add( 'wub-card-cart-added' );
	window.clearTimeout( feedback.get( trigger ) );
	feedback.set(
		trigger,
		window.setTimeout(
			() => trigger.classList.remove( 'wub-card-cart-added' ),
			1700
		)
	);
	flyToCart( trigger );
	document.body.dispatchEvent(
		new CustomEvent( 'wc-blocks_added_to_cart', {
			bubbles: true,
			detail: { preserveCartData: false },
		} )
	);
	window.jQuery?.( document.body ).trigger( 'wc_fragment_refresh' );
	announce( labels.added );
}

/**
 * Build variation selects from WooCommerce's catalogue attributes.
 *
 * @param {Object}          product Store API product.
 * @param {HTMLFormElement} form    Options form.
 * @return {() => Object[]} Read the selection as a Store API item.
 */
function variationFields( product, form ) {
	const attributes = product.attributes.filter(
		( attribute ) => attribute.has_variations
	);
	if ( ! attributes.length ) {
		throw new Error( labels.loadError );
	}
	const fields = attributes.map( ( attribute ) => {
		const label = element( 'label', {
			textContent: decode( attribute.name ),
		} );
		const select = element( 'select', { required: true } );
		select.add( new window.Option( labels.choose, '' ) );
		for ( const term of attribute.terms ) {
			select.add(
				new window.Option(
					decode( term.name ),
					decode( term.slug ),
					false,
					!! term.default
				)
			);
		}
		label.append( select );
		form.append( label );
		return {
			attribute: attribute.taxonomy || decode( attribute.name ),
			select,
		};
	} );
	return () => [
		{
			item: {
				id: product.id,
				variation: fields.map( ( field ) => ( {
					attribute: field.attribute,
					value: field.select.value,
				} ) ),
			},
		},
	];
}

/**
 * Build quantity fields for grouped products' directly purchasable items.
 *
 * @param {Object}          product Store API product.
 * @param {HTMLFormElement} form    Options form.
 * @return {Promise<() => Object[]>} Read the selected quantities.
 */
async function groupedFields( product, form ) {
	const ids = product.grouped_products;
	const products = [];
	for ( let index = 0; index < ids.length; index += 100 ) {
		const url = new URL( config.products );
		url.searchParams.set(
			'include',
			ids.slice( index, index + 100 ).join( ',' )
		);
		url.searchParams.set( 'per_page', '100' );
		url.searchParams.set( 'orderby', 'include' );
		products.push( ...( await request( url ) ).data );
	}
	const fields = [];
	for ( const child of products ) {
		const name = decode( child.name );
		if ( child.type !== 'simple' || child.has_options ) {
			form.append(
				element( 'a', { href: child.permalink, textContent: name } )
			);
			continue;
		}
		const input = element( 'input', {
			type: 'number',
			value: '0',
			min: '0',
			max: child.add_to_cart.maximum,
			step: child.add_to_cart.multiple_of || 'any',
			disabled: ! child.is_in_stock || ! child.is_purchasable,
		} );
		const label = element( 'label', { textContent: name } );
		label.append( input );
		form.append( label );
		if ( ! input.disabled ) {
			fields.push( { id: child.id, input } );
		}
	}
	if ( ! fields.length ) {
		throw new Error( labels.loadError );
	}
	return () =>
		fields
			.filter( ( { input } ) => input.valueAsNumber > 0 )
			.map( ( { id, input } ) => ( {
				item: { id, quantity: input.valueAsNumber },
				input,
			} ) );
}

/**
 * Choose variations or grouped quantities while staying on the catalogue page.
 *
 * @param {HTMLElement} trigger Button that opened the picker.
 * @param {number}      id      Parent product ID.
 * @param {string}      action  Variable or grouped.
 */
async function openOptions( trigger, id, action ) {
	const dialog = element( 'dialog', { className: 'wub-card-cart-dialog' } );
	dialog.setAttribute( 'aria-labelledby', 'wub-card-cart-name' );
	const title = element( 'h2', {
		id: 'wub-card-cart-name',
		textContent:
			trigger
				.closest( cards )
				?.querySelector( 'h2, h3' )
				?.textContent?.trim() || labels.choose,
	} );
	const form = element( 'form', {} );
	const message = element( 'p', { textContent: labels.loading } );
	message.setAttribute( 'role', 'status' );
	const close = element( 'button', {
		type: 'button',
		className: 'wub-card-cart-close',
		textContent: '×',
	} );
	close.setAttribute( 'aria-label', labels.close );
	const detail = element( 'a', {
		href:
			trigger.href ||
			trigger.closest( cards )?.querySelector( 'a[href]' )?.href ||
			'',
		textContent: labels.details,
	} );
	detail.hidden = ! detail.getAttribute( 'href' );
	dialog.append( title, close, form, message, detail );
	document.body.append( dialog );
	dialog.showModal();

	let submitting = false;
	close.addEventListener( 'click', () => dialog.close() );
	dialog.addEventListener( 'cancel', ( event ) => {
		if ( submitting ) {
			event.preventDefault();
		}
	} );
	dialog.addEventListener( 'close', () => {
		dialog.remove();
		trigger.focus( { preventScroll: true } );
	} );

	try {
		const { data: product } = await request(
			config.product.replace( /0(?=\/?$)/, String( id ) )
		);
		if ( ! dialog.open ) {
			return;
		}
		title.textContent = decode( product.name );
		detail.href = product.permalink;
		detail.hidden = false;
		const read =
			action === 'variable'
				? variationFields( product, form )
				: await groupedFields( product, form );
		message.textContent = '';
		const submit = element( 'button', {
			type: 'submit',
			className: 'wp-element-button',
			textContent: labels.add,
		} );
		form.append( submit );
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			if ( submitting ) {
				return;
			}
			const selected = read();
			if ( ! selected.length ) {
				message.textContent = labels.chooseItems;
				return;
			}
			submitting = close.disabled = submit.disabled = true;
			form.setAttribute( 'aria-busy', 'true' );
			message.textContent = '';
			let anyAdded = false;
			try {
				for ( const { item, input } of selected ) {
					await enqueueItem( item );
					anyAdded = true;
					if ( input ) {
						input.value = '0';
					}
				}
				dialog.close();
			} catch ( error ) {
				message.textContent =
					( error.code && error.message ) || labels.cartError;
			} finally {
				if ( anyAdded ) {
					added( trigger );
				}
				submitting = close.disabled = submit.disabled = false;
				form.removeAttribute( 'aria-busy' );
				if ( dialog.open ) {
					submit.focus();
				}
			}
		} );
	} catch {
		message.textContent = labels.loadError;
	}
}

/**
 * Share pending state and feedback across controls for the same item.
 *
 * @param {HTMLElement} trigger Product or card button.
 * @param {Object}      item    Store API item.
 * @param {HTMLElement} sticky  Optional floating button.
 */
async function submitItem( trigger, item, sticky ) {
	if ( trigger.getAttribute( 'aria-busy' ) === 'true' ) {
		return;
	}
	trigger.setAttribute( 'aria-busy', 'true' );
	sticky?.setAttribute( 'aria-busy', 'true' );
	try {
		await enqueueItem( item );
		added( trigger );
	} catch ( error ) {
		announce( ( error.code && error.message ) || labels.cartError );
	} finally {
		trigger.removeAttribute( 'aria-busy' );
		sticky?.removeAttribute( 'aria-busy' );
	}
}

if ( config.add ) {
	const region = element( 'div', {
		className: 'wub-toast-region wub-card-cart-status',
	} );
	status = element( 'p', {} );
	status.setAttribute( 'role', 'status' );
	region.append( status );
	document.body.append( region );

	// Quick Buy forwards sticky clicks to this same WooCommerce submit button.
	document.addEventListener( 'submit', ( event ) => {
		const form = event.target;
		const button = event.submitter;
		if (
			event.defaultPrevented ||
			! form.matches( '.wub-product-summary form.cart' ) ||
			! button?.matches( '.single_add_to_cart_button:not(.wub-buy-now)' )
		) {
			return;
		}
		const data = new window.FormData( form, button );
		const id = Number(
			data.get( 'variation_id' ) || data.get( 'add-to-cart' )
		);
		const quantity = Number( data.get( 'quantity' ) );
		if ( ! id || ! quantity ) {
			return;
		}
		// Leave grouped products and extension-specific fields to WooCommerce.
		const variation = [];
		for ( const [ name, value ] of data ) {
			if ( name.startsWith( 'attribute_' ) ) {
				// Store API matches custom (non-taxonomy) attributes by their
				// label, not the sanitized form field slug (`choose-size`).
				const slug = name.slice( 10 );
				const select = form.elements.namedItem( name );
				const label = select?.id
					? form.querySelector(
							`label[for="${ window.CSS.escape( select.id ) }"]`
						)?.textContent
					: '';
				variation.push( {
					attribute: slug.startsWith( 'pa_' )
						? slug
						: label?.replace( /[:\s]+$/, '' ).trim() || slug,
					value,
				} );
			} else if (
				! [
					'quantity',
					'add-to-cart',
					'product_id',
					'variation_id',
				].includes( name )
			) {
				return;
			}
		}
		event.preventDefault();
		submitItem(
			button,
			{ id, quantity, variation },
			document.querySelector( '.wub-sticky__btn' )
		);
	} );

	// Capture before WooCommerce's link, Interactivity API or classic AJAX handler.
	document.addEventListener(
		'click',
		async ( event ) => {
			const trigger = event.target.closest?.( controls );
			const id = Number(
				trigger?.dataset.product_id || trigger?.dataset.productId
			);
			if (
				! id ||
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			if (
				trigger.matches(
					':disabled, [aria-disabled="true"], [aria-busy="true"]'
				)
			) {
				return;
			}
			const action = trigger.dataset.wubCardCart || 'simple';
			if ( action === 'variable' && window.wubQuickBuy?.open ) {
				const selector = `.wub-qv-btn[data-product-id="${ id }"][data-preview]`;
				const preview =
					trigger.closest( cards )?.querySelector( selector ) ||
					document.querySelector( selector );
				window.wubQuickBuy.open(
					id,
					trigger,
					preview?.dataset.preview
				);
				return;
			}
			if ( action !== 'simple' ) {
				await openOptions( trigger, id, action );
				return;
			}

			const quantity = Number( trigger.dataset.quantity ) || undefined;
			await submitItem( trigger, { id, quantity } );
		},
		true
	);
}
