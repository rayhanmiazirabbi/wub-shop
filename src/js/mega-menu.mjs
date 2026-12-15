/**
 * Mega menu behaviour. Loaded only on pages that render `wub-shop/mega-menu`.
 *
 * Without this module the panel opens on hover and focus (CSS). With it the
 * toggle button owns the state: click or Enter/Space toggles, Escape closes
 * and returns focus, focus or a click leaving the item closes it. On devices
 * with a fine pointer, hovering also opens it (except inside the mobile
 * navigation overlay, where it behaves as an accordion).
 */

const ITEM = '.wub-mega-menu';
const OVERLAY = '.wp-block-navigation__responsive-container.is-menu-open';
const HOVER_DELAY = 150;
const canHover = window.matchMedia( '(hover: hover) and (pointer: fine)' );

/** @type {Set<HTMLElement>} */
const items = new Set();

/**
 * @param {HTMLElement} item    Menu item.
 * @param {boolean}     open    Desired state.
 * @param {boolean}     [focus] Move focus to the toggle after closing.
 */
function setOpen( item, open, focus = false ) {
	const toggle = item.querySelector( '.wub-mega-menu__toggle' );
	if ( open ) {
		items.forEach( ( other ) => other !== item && setOpen( other, false ) );
	}
	item.classList.toggle( 'is-open', open );
	toggle?.setAttribute( 'aria-expanded', String( open ) );
	if ( ! open && focus ) {
		toggle?.focus();
	}
}

/**
 * @param {HTMLElement} item Menu item.
 */
function enhance( item ) {
	const toggle = item.querySelector( '.wub-mega-menu__toggle' );
	if ( ! toggle ) {
		return;
	}
	items.add( item );
	item.classList.add( 'is-ready' );

	// A click on a hover-opened panel pins it open instead of closing it.
	let hoverOpened = false;
	toggle.addEventListener( 'click', () => {
		const open = hoverOpened || ! item.classList.contains( 'is-open' );
		hoverOpened = false;
		setOpen( item, open );
	} );

	item.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key && item.classList.contains( 'is-open' ) ) {
			event.stopPropagation();
			setOpen( item, false, true );
		}
	} );

	item.addEventListener( 'focusout', ( event ) => {
		if ( event.relatedTarget && ! item.contains( event.relatedTarget ) ) {
			setOpen( item, false );
		}
	} );

	let timer = 0;
	const hoverable = ( event ) =>
		'mouse' === event.pointerType &&
		canHover.matches &&
		! item.closest( OVERLAY );

	item.addEventListener( 'pointerenter', ( event ) => {
		window.clearTimeout( timer );
		if ( hoverable( event ) && ! item.classList.contains( 'is-open' ) ) {
			timer = window.setTimeout( () => {
				hoverOpened = true;
				setOpen( item, true );
			}, HOVER_DELAY );
		}
	} );
	item.addEventListener( 'pointerleave', ( event ) => {
		window.clearTimeout( timer );
		if ( hoverable( event ) && hoverOpened ) {
			timer = window.setTimeout( () => {
				hoverOpened = false;
				setOpen( item, false );
			}, HOVER_DELAY );
		}
	} );
}

document.querySelectorAll( ITEM ).forEach( enhance );

document.addEventListener( 'click', ( event ) => {
	items.forEach( ( item ) => {
		if ( ! item.contains( event.target ) ) {
			setOpen( item, false );
		}
	} );
} );

/*
 * Compact sticky header: flag the scrolled state so CSS can fold away the
 * announcement bar and the navigation row.
 */
const header = document.querySelector( '.wp-site-blocks > header' );
if ( header ) {
	let ticking = false;
	const update = () => {
		ticking = false;
		const scrolled = window.scrollY > 120;
		if ( header.classList.contains( 'is-compact' ) !== scrolled ) {
			header.classList.toggle( 'is-compact', scrolled );
		}
	};
	window.addEventListener(
		'scroll',
		() => {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);
	update();
}
