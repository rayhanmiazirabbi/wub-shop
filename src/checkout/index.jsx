/**
 * Block checkout extras.
 *
 * - Quantity steppers and a remove control on each order summary item.
 * - The order total inside the Place order button (narrow checkouts).
 * - An "Add to your order" slider of add-on products.
 *
 * Everything reads from and writes to WooCommerce's own `wc/store/cart` data
 * store, so totals, shipping and the summary update the same way they do in
 * the cart drawer.
 */
import apiFetch from '@wordpress/api-fetch';
import { useInstanceId } from '@wordpress/compose';
import { speak } from '@wordpress/a11y';
import { useDispatch, useSelect } from '@wordpress/data';
import {
	createPortal,
	useCallback,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

const config = window.wubCheckoutExtras || {};
const { ExperimentalOrderMeta } = window.wc.blocksCheckout;
const { FormattedMonetaryAmount } = window.wc.blocksComponents;
const { getCurrencyFromPriceResponse } = window.wc.priceFormat;

const CART = 'wc/store/cart';
const NOTICE_CONTEXT = 'wc/checkout';
const MAX_PRODUCTS = 12;

/**
 * Keep one host element inside every element matching `selector`, and
 * report them as the checkout re-renders.
 *
 * @param {string} selector  Elements that receive a host.
 * @param {string} className Host class name.
 * @param {string} where     `append` or `prepend`.
 * @param {string} within    Child of the match that receives the host.
 * @param {string} tag       Host element name.
 * @return {HTMLElement[][]} Pairs of [match, host].
 */
function useHosts(
	selector,
	className,
	where = 'append',
	within = '',
	tag = 'div'
) {
	const [ hosts, setHosts ] = useState( [] );

	useEffect( () => {
		const root = document.querySelector( '.wc-block-checkout' );
		if ( ! root ) {
			return;
		}
		let frame = 0;
		const scan = () => {
			window.cancelAnimationFrame( frame );
			frame = window.requestAnimationFrame( () => {
				const found = [];
				root.querySelectorAll( selector ).forEach( ( match ) => {
					const parent = within
						? match.querySelector( within )
						: match;
					if ( ! parent ) {
						return;
					}
					let host = parent.querySelector(
						`:scope > .${ className }`
					);
					if ( ! host ) {
						host = document.createElement( tag );
						host.className = className;
						parent[ where ]( host );
					}
					found.push( [ match, host ] );
				} );
				setHosts( ( previous ) =>
					previous.length === found.length &&
					previous.every(
						( [ match, host ], index ) =>
							match === found[ index ][ 0 ] &&
							host === found[ index ][ 1 ]
					)
						? previous
						: found
				);
			} );
		};
		const observer = new window.MutationObserver( scan );
		observer.observe( root, { childList: true, subtree: true } );
		scan();
		return () => {
			observer.disconnect();
			window.cancelAnimationFrame( frame );
		};
	}, [ selector, className, where, within, tag ] );

	return hosts;
}

/**
 * Show a checkout error from a failed cart write.
 *
 * @return {(error: Error) => void} Error handler.
 */
function useFailure() {
	const { createErrorNotice } = useDispatch( 'core/notices' );
	return useCallback(
		( error ) =>
			createErrorNotice(
				decodeEntities(
					error?.message ||
						__(
							'Your order could not be updated. Please try again.',
							'wub-shop'
						)
				),
				{ id: 'wub-checkout-extras', context: NOTICE_CONTEXT }
			),
		[ createErrorNotice ]
	);
}

/**
 * Plain text of a Store API name.
 *
 * @param {string} value Name with entities or markup.
 * @return {string} Text.
 */
function plain( value ) {
	return new window.DOMParser()
		.parseFromString( decodeEntities( value || '' ), 'text/html' )
		.documentElement.textContent.trim();
}

/**
 * Money in the store's currency.
 *
 * @param {Object} props
 * @param {Object} props.prices Store API price object (minor units).
 * @param {string} props.value  Amount to show.
 */
function Money( { prices, value } ) {
	return (
		<FormattedMonetaryAmount
			currency={ getCurrencyFromPriceResponse( prices ) }
			value={ parseInt( value, 10 ) }
		/>
	);
}

/**
 * Quantity stepper and remove control for one cart item.
 *
 * @param {Object} props
 * @param {Object} props.item Store API cart item.
 */
function ItemControls( { item } ) {
	const { changeCartItemQuantity, removeItemFromCart } = useDispatch( CART );
	const fail = useFailure();
	const pending = useSelect(
		( select ) =>
			select( CART ).isItemPendingDelete( item.key ) ||
			select( CART ).isItemPendingQuantity( item.key ),
		[ item.key ]
	);
	const limits = item.quantity_limits || {};
	const step = Math.max( 1, limits.multiple_of || 1 );
	const min = Math.max( step, limits.minimum || 1 );
	const max = limits.maximum || 9999;
	const name = plain( item.name );

	const [ quantity, setQuantity ] = useState( item.quantity );
	const saved = useRef( item.quantity );
	const timer = useRef( 0 );

	useEffect( () => {
		saved.current = item.quantity;
		setQuantity( item.quantity );
	}, [ item.quantity ] );
	useEffect( () => () => window.clearTimeout( timer.current ), [] );

	const change = ( next ) => {
		const value = Math.min( max, Math.max( min, next ) );
		setQuantity( value );
		window.clearTimeout( timer.current );
		// Wait for the last of several quick presses before writing.
		timer.current = window.setTimeout( () => {
			if ( value === saved.current ) {
				return;
			}
			changeCartItemQuantity( item.key, value ).catch( ( error ) => {
				setQuantity( saved.current );
				fail( error );
			} );
		}, 400 );
	};

	const remove = () => {
		window.clearTimeout( timer.current );
		removeItemFromCart( item.key )
			.then( () =>
				speak(
					sprintf(
						/* translators: %s: product name. */
						__( '%s removed from your order.', 'wub-shop' ),
						name
					)
				)
			)
			.catch( fail );
	};

	return (
		<div className="wub-summary-item__controls" aria-busy={ pending }>
			{ limits.editable !== false && (
				<div
					className="wub-qty"
					role="group"
					aria-label={ sprintf(
						/* translators: %s: product name. */
						__( 'Quantity of %s', 'wub-shop' ),
						name
					) }
				>
					<button
						type="button"
						className="wub-qty__button"
						aria-label={ __( 'Reduce quantity', 'wub-shop' ) }
						disabled={ quantity <= min }
						onClick={ () => change( quantity - step ) }
					>
						−
					</button>
					<output className="wub-qty__value" aria-live="polite">
						{ quantity }
					</output>
					<button
						type="button"
						className="wub-qty__button"
						aria-label={ __( 'Increase quantity', 'wub-shop' ) }
						disabled={ quantity >= max }
						onClick={ () => change( quantity + step ) }
					>
						+
					</button>
				</div>
			) }
			<button
				type="button"
				className="wub-summary-item__remove"
				onClick={ remove }
				disabled={ pending }
				aria-label={ sprintf(
					/* translators: %s: product name. */
					__( 'Remove %s from your order', 'wub-shop' ),
					name
				) }
			>
				{ __( 'Remove', 'wub-shop' ) }
			</button>
		</div>
	);
}

/**
 * Steppers on each order summary item. Items render in cart order; the name
 * check skips any row that does not line up with its cart item.
 */
function SummaryControls() {
	const items = useSelect(
		( select ) => select( CART ).getCartData().items,
		[]
	);
	const hosts = useHosts(
		'.wc-block-components-order-summary-item',
		'wub-summary-item__host',
		'append',
		'.wc-block-components-order-summary-item__description'
	);

	const byList = new Map();
	return hosts.map( ( [ row, host ] ) => {
		const list = row.parentElement;
		const index = byList.get( list ) || 0;
		byList.set( list, index + 1 );
		const item = items[ index ];
		const label = row
			.querySelector( '.wc-block-components-product-name' )
			?.textContent.trim();
		if ( ! item || label !== plain( item.name ) ) {
			return null;
		}
		return createPortal( <ItemControls item={ item } />, host, item.key );
	} );
}

/**
 * The order total inside the Place order button ("Place Order – 4,400৳"),
 * shown by the stylesheet on narrow checkouts with the sticky bar.
 */
function ButtonTotal() {
	const totals = useSelect(
		( select ) => select( CART ).getCartTotals(),
		[]
	);
	const hosts = useHosts(
		'.wc-block-components-checkout-place-order-button__text',
		'wub-place-order-total',
		'append',
		'',
		'span'
	);
	if ( ! totals?.total_price ) {
		return null;
	}
	return hosts.map( ( [ , host ], index ) =>
		createPortal(
			<>
				{ '\u00a0– ' }
				<Money prices={ totals } value={ totals.total_price } />
			</>,
			host,
			index
		)
	);
}

let listedRequest;

/**
 * Fetch the configured add-on products once, in their configured order.
 *
 * @return {Promise<Object[]>} Store API products.
 */
function listedProducts() {
	const ids = ( config.products || [] ).slice( 0, MAX_PRODUCTS );
	if ( ! ids.length ) {
		return Promise.resolve( [] );
	}
	listedRequest ??= apiFetch( {
		path: addQueryArgs( '/wc/store/v1/products', {
			include: ids.join( ',' ),
			per_page: ids.length,
		} ),
	} )
		.then( ( products ) =>
			products.sort(
				( a, b ) => ids.indexOf( a.id ) - ids.indexOf( b.id )
			)
		)
		.catch( () => [] );
	return listedRequest;
}

/**
 * One add-on product card.
 *
 * @param {Object}               props
 * @param {Object}               props.product Store API product.
 * @param {boolean}              props.added   Whether it was added from this slider.
 * @param {(id: number) => void} props.onAdded Called after a successful add.
 */
function AddonCard( { product, added, onAdded } ) {
	const { addItemToCart } = useDispatch( CART );
	const fail = useFailure();
	const [ busy, setBusy ] = useState( false );
	const name = plain( product.name );
	const image = product.images?.[ 0 ];
	const prices = product.prices;
	const direct =
		'simple' === product.type &&
		! product.has_options &&
		product.is_purchasable;

	const add = () => {
		setBusy( true );
		addItemToCart( product.id, product.add_to_cart?.minimum || 1 )
			.then( () => {
				onAdded( product.id );
				speak(
					sprintf(
						/* translators: %s: product name. */
						__( '%s added to your order.', 'wub-shop' ),
						name
					)
				);
			} )
			.catch( fail )
			.finally( () => setBusy( false ) );
	};

	return (
		<li className="wub-addons__card">
			<a
				className="wub-addons__image"
				href={ product.permalink }
				tabIndex={ -1 }
				aria-hidden="true"
			>
				{ image && (
					<img
						src={ image.thumbnail || image.src }
						alt=""
						width="160"
						height="160"
						loading="lazy"
						decoding="async"
					/>
				) }
			</a>
			<a className="wub-addons__name" href={ product.permalink }>
				{ name }
			</a>
			<span className="wub-addons__price">
				{ prices.regular_price !== prices.price && (
					<del>
						<Money
							prices={ prices }
							value={ prices.regular_price }
						/>
					</del>
				) }
				<Money prices={ prices } value={ prices.price } />
			</span>
			{ direct ? (
				<button
					type="button"
					className="wub-addons__add"
					onClick={ add }
					disabled={ busy || added }
					aria-label={ sprintf(
						/* translators: %s: product name. */
						__( 'Add %s to your order', 'wub-shop' ),
						name
					) }
				>
					{ added
						? __( 'Added', 'wub-shop' )
						: __( 'Add', 'wub-shop' ) }
				</button>
			) : (
				<a className="wub-addons__add" href={ product.permalink }>
					{ __( 'Choose options', 'wub-shop' ) }
				</a>
			) }
		</li>
	);
}

/**
 * "Add to your order" slider: the configured products, then the cart's own
 * cross-sells, without anything already in the cart.
 */
function Addons() {
	const { items, crossSells } = useSelect( ( select ) => {
		const cart = select( CART ).getCartData();
		return { items: cart.items, crossSells: cart.crossSells };
	}, [] );
	const [ listed, setListed ] = useState( null );
	const [ added, setAdded ] = useState( [] );
	const track = useRef();
	const titleId = `wub-addons-title-${ useInstanceId( Addons ) }`;
	const [ edges, setEdges ] = useState( { start: true, end: true } );

	useEffect( () => {
		listedProducts().then( setListed );
	}, [] );

	const inCart = new Set( items.map( ( item ) => item.id ) );
	const seen = new Set();
	const products = [ ...( listed || [] ), ...( crossSells || [] ) ]
		.filter( ( product ) => {
			if ( seen.has( product.id ) ) {
				return false;
			}
			seen.add( product.id );
			return (
				product.is_in_stock &&
				( added.includes( product.id ) || ! inCart.has( product.id ) )
			);
		} )
		.slice( 0, MAX_PRODUCTS );

	const measure = useCallback( () => {
		const node = track.current;
		if ( ! node ) {
			return;
		}
		const at = Math.abs( node.scrollLeft );
		const max = node.scrollWidth - node.clientWidth;
		setEdges( { start: at <= 1, end: at >= max - 1 } );
	}, [] );

	useEffect( () => {
		const node = track.current;
		if ( ! node ) {
			return;
		}
		measure();
		const observer = new window.ResizeObserver( measure );
		observer.observe( node );
		return () => observer.disconnect();
	}, [ measure, products.length ] );

	if ( null === listed || ! products.length ) {
		return null;
	}

	const move = ( direction ) => {
		const node = track.current;
		const rtl = 'rtl' === window.getComputedStyle( node ).direction;
		node.scrollBy( {
			left: direction * ( rtl ? -1 : 1 ) * node.clientWidth * 0.85,
			behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' )
				.matches
				? 'auto'
				: 'smooth',
		} );
	};

	return (
		<section className="wub-addons" aria-labelledby={ titleId }>
			<div className="wub-addons__header">
				<h3 className="wub-addons__title" id={ titleId }>
					{ __( 'Add to your order', 'wub-shop' ) }
				</h3>
				{ ! ( edges.start && edges.end ) && (
					<div className="wub-addons__nav">
						<button
							type="button"
							className="wub-addons__arrow"
							aria-label={ __( 'Previous products', 'wub-shop' ) }
							disabled={ edges.start }
							onClick={ () => move( -1 ) }
						>
							‹
						</button>
						<button
							type="button"
							className="wub-addons__arrow"
							aria-label={ __( 'Next products', 'wub-shop' ) }
							disabled={ edges.end }
							onClick={ () => move( 1 ) }
						>
							›
						</button>
					</div>
				) }
			</div>
			<ul
				className="wub-addons__track"
				ref={ track }
				onScroll={ measure }
			>
				{ products.map( ( product ) => (
					<AddonCard
						key={ product.id }
						product={ product }
						added={ added.includes( product.id ) }
						onAdded={ ( id ) =>
							setAdded( ( list ) => [ ...list, id ] )
						}
					/>
				) ) }
			</ul>
		</section>
	);
}

function CheckoutExtras() {
	return (
		<>
			{ config.editable && <SummaryControls /> }
			{ config.stickyTotal && <ButtonTotal /> }
			{ config.crossSells && (
				<ExperimentalOrderMeta>
					<Addons />
				</ExperimentalOrderMeta>
			) }
		</>
	);
}

window.wp.plugins.registerPlugin( 'wub-checkout-extras', {
	render: CheckoutExtras,
	scope: 'woocommerce-checkout',
} );
