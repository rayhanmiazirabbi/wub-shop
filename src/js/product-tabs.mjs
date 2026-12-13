/**
 * Product tabs. Loaded only on pages that render `wub-shop/product-tabs`.
 *
 * The server renders each tab as a link to its term archive and fills the
 * first panel. This module turns the links into an ARIA tablist (arrow keys,
 * Home/End move focus; Enter/Space or click opens) and loads a panel's
 * products from the Store API the first time its tab opens. Cards are cloned
 * from the server's `<template>`, so the markup matches the first panel.
 */

/**
 * Whole percent saved, rounded down; null when there is no real saving.
 * Mirrors WubShop\WooCommerce\Savings::from_store_api().
 *
 * @param {Object} product Store API product.
 * @return {number|null} Percent.
 */
function savings( product ) {
	const prices = product.prices || {};
	if ( ! product.on_sale || prices.price_range ) {
		return null;
	}
	const regular = Number( prices.regular_price );
	const sale = Number( prices.sale_price );
	if (
		! Number.isFinite( regular ) ||
		! Number.isFinite( sale ) ||
		regular <= 0 ||
		sale < 0 ||
		sale >= regular
	) {
		return null;
	}
	const percent = Math.floor( ( ( regular - sale ) / regular ) * 100 + 1e-9 );
	return percent >= 1 ? percent : null;
}

/**
 * Add-to-cart link. Store API's `add_to_cart.url` is built from the API
 * request URL, so it is not used. Mirrors CommerceBlocks::cart_url().
 *
 * @param {Object} product Store API product.
 * @return {string} URL.
 */
function cartUrl( product ) {
	const direct =
		'simple' === product.type &&
		true === product.is_purchasable &&
		true === product.is_in_stock &&
		true !== product.has_options;
	if ( ! direct || ! product.permalink ) {
		return product.permalink || '';
	}
	const url = new URL( product.permalink, window.location.href );
	url.searchParams.set( 'add-to-cart', String( product.id ) );
	return url.href;
}

/**
 * Plain text from a string that may hold HTML entities.
 *
 * @param {string} value Store API text.
 * @return {string} Decoded text.
 */
function decode( value ) {
	return (
		new window.DOMParser().parseFromString(
			String( value || '' ),
			'text/html'
		).documentElement.textContent || ''
	);
}

/**
 * @param {HTMLTemplateElement} template Blank card.
 * @param {Object}              product  Store API product.
 * @param {Object}              i18n     Labels.
 * @return {HTMLElement} Card.
 */
function card( template, product, i18n ) {
	const node = template.content.firstElementChild.cloneNode( true );
	const image = ( product.images || [] )[ 0 ] || {};
	const cart = product.add_to_cart || {};

	node.querySelectorAll(
		'.wub-product-card__media, .wub-product-card__title a'
	).forEach( ( link ) => {
		link.href = product.permalink;
	} );
	node.querySelector( '.wub-product-card__title a' ).textContent = decode(
		product.name
	);

	const img = node.querySelector( '.wub-product-card__image' );
	const src = image.thumbnail || image.src || template.dataset.placeholder;
	if ( src ) {
		img.src = src;
	}
	if ( image.thumbnail_srcset ) {
		img.srcset = image.thumbnail_srcset;
		img.sizes = '(min-width: 782px) 18rem, 45vw';
	}
	img.alt = image.alt || '';

	const badge = node.querySelector( '.wub-product-card__badge' );
	if ( product.on_sale ) {
		const percent = savings( product );
		badge.textContent =
			null === percent
				? i18n.sale
				: i18n.save.replace( '%d%%', `${ percent }%` );
		badge.hidden = false;
	}

	// Price markup comes from WooCommerce's own price formatting.
	node.querySelector( '.wub-product-card__price' ).innerHTML =
		product.price_html || '';

	const button = node.querySelector( '.wub-product-card__button' );
	button.href = cartUrl( product );
	button.textContent = decode( cart.text );
	button.setAttribute( 'aria-label', decode( cart.description ) );

	return node;
}

/**
 * @param {HTMLElement} root Tabs element.
 */
function enhance( root ) {
	const list = root.querySelector( '.wub-product-tabs__list' );
	const template = root.querySelector( 'template.wub-product-tabs__card' );
	const tabs = Array.from(
		root.querySelectorAll( '.wub-product-tabs__tab' )
	);
	if ( ! list || ! template || tabs.length < 2 ) {
		return;
	}

	let i18n = {};
	try {
		i18n = JSON.parse( root.dataset.i18n || '{}' );
	} catch {
		i18n = {};
	}

	const panelOf = ( tab ) => root.querySelector( `#${ tab.dataset.panel }` );

	/**
	 * @param {HTMLElement} panel Panel.
	 * @param {string}      text  Status text.
	 */
	function status( panel, text ) {
		let node = panel.querySelector( '.wub-product-tabs__status' );
		if ( ! node ) {
			node = document.createElement( 'p' );
			node.className = 'wub-product-tabs__status';
			panel.prepend( node );
		}
		node.textContent = text;
	}

	/**
	 * @param {HTMLElement} tab   Tab.
	 * @param {HTMLElement} panel Its panel.
	 */
	async function load( tab, panel ) {
		panel.dataset.loaded = '';
		panel.setAttribute( 'aria-busy', 'true' );
		status( panel, i18n.loading || '' );
		try {
			const response = await window.fetch( tab.dataset.src, {
				headers: { Accept: 'application/json' },
			} );
			if ( ! response.ok ) {
				throw new Error( String( response.status ) );
			}
			const products = await response.json();
			panel.querySelector( '.wub-product-tabs__status' )?.remove();
			if ( ! Array.isArray( products ) || 0 === products.length ) {
				status( panel, i18n.empty || '' );
			} else {
				const grid = document.createElement( 'ul' );
				grid.className = 'wub-product-tabs__grid';
				products.forEach( ( product ) =>
					grid.append( card( template, product, i18n ) )
				);
				panel.prepend( grid );
			}
		} catch {
			// Allow another try next time the tab opens.
			delete panel.dataset.loaded;
			status( panel, i18n.error || '' );
		} finally {
			panel.removeAttribute( 'aria-busy' );
		}
	}

	/**
	 * @param {HTMLElement} active Tab to open.
	 */
	function select( active ) {
		tabs.forEach( ( tab ) => {
			const on = tab === active;
			tab.setAttribute( 'aria-selected', String( on ) );
			tab.tabIndex = on ? 0 : -1;
			panelOf( tab ).hidden = ! on;
		} );
		const panel = panelOf( active );
		if ( ! ( 'loaded' in panel.dataset ) ) {
			load( active, panel );
		}
	}

	list.setAttribute( 'role', 'tablist' );
	tabs.forEach( ( tab ) => {
		const panel = panelOf( tab );
		tab.setAttribute( 'role', 'tab' );
		tab.setAttribute( 'aria-controls', panel.id );
		tab.removeAttribute( 'aria-current' );
		panel.setAttribute( 'role', 'tabpanel' );
		panel.setAttribute( 'aria-labelledby', tab.id );
		panel.tabIndex = 0;

		tab.addEventListener( 'click', ( event ) => {
			// Modified clicks still open the term archive.
			if (
				event.ctrlKey ||
				event.metaKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			event.preventDefault();
			select( tab );
		} );
		tab.addEventListener( 'keydown', ( event ) => {
			const at = tabs.indexOf( tab );
			let next = null;
			if ( 'ArrowRight' === event.key || 'ArrowLeft' === event.key ) {
				const rtl = 'rtl' === window.getComputedStyle( list ).direction;
				const step = ( 'ArrowRight' === event.key ) !== rtl ? 1 : -1;
				next = tabs[ ( at + step + tabs.length ) % tabs.length ];
			} else if ( 'Home' === event.key ) {
				next = tabs[ 0 ];
			} else if ( 'End' === event.key ) {
				next = tabs[ tabs.length - 1 ];
			} else if ( ' ' === event.key || 'Enter' === event.key ) {
				event.preventDefault();
				select( tab );
				return;
			}
			if ( next ) {
				event.preventDefault();
				next.focus();
			}
		} );
	} );

	root.classList.add( 'is-ready' );
	select( tabs[ 0 ] );
}

document.querySelectorAll( '.wub-product-tabs' ).forEach( enhance );
