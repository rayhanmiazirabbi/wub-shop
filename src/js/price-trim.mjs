/**
 * Drops a zero-only decimal part ("1,100.00" -> "1,100") from prices that
 * WooCommerce's blocks format in the browser: the Cart block and the Mini-Cart
 * drawer. Real decimals ("99.50") are left alone; nothing is rounded.
 *
 * Server-rendered prices are handled in PHP (PriceFormat).
 */

const data = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/price-trim' )
		?.textContent ?? '{}'
);

const separator =
	typeof data.decimal === 'string' && data.decimal ? data.decimal : '.';
const zeros = new RegExp(
	`(\\d)${ separator.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }0+(?!\\d)`,
	'g'
);
const MONEY =
	'.wc-block-formatted-money-amount, .wc-block-components-formatted-money-amount, .wc-block-components-product-price, .wc-block-cart-item__prices, .wc-block-mini-cart__footer-subtotal, .wc-block-components-totals-item__value, .wc-block-components-sale-badge, .wub-cart-summary';
const TEXT_NODE = 3;
const SHOW_TEXT = 4;
const ROOTS = '.wc-block-mini-cart__drawer, .wp-block-woocommerce-cart';

/**
 * Trim the money text nodes under a node.
 *
 * @param {Node} node Node whose text should be tidied.
 */
function trim( node ) {
	const scope = node.nodeType === TEXT_NODE ? node.parentNode : node;
	if ( ! scope ) {
		return;
	}
	const walker = document.createTreeWalker( scope, SHOW_TEXT );
	for ( let text = walker.nextNode(); text; text = walker.nextNode() ) {
		const value = text.nodeValue;
		if ( ! value || ! value.includes( separator + '0' ) ) {
			continue;
		}
		if ( ! text.parentElement?.closest( MONEY ) ) {
			continue;
		}
		const next = value.replace( zeros, '$1' );
		if ( next !== value ) {
			text.nodeValue = next;
		}
	}
}

const observer = new window.MutationObserver( ( records ) => {
	for ( const record of records ) {
		if ( record.type === 'characterData' ) {
			trim( record.target );
		} else {
			record.addedNodes.forEach( trim );
		}
	}
} );

function start() {
	document.querySelectorAll( ROOTS ).forEach( ( root ) => {
		trim( root );
		observer.observe( root, {
			childList: true,
			subtree: true,
			characterData: true,
		} );
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', start, { once: true } );
} else {
	start();
}
