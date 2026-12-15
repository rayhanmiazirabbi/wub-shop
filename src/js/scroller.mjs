import { autoplay } from './autoplay.mjs';

/**
 * Scroll row buttons. Loaded only on pages that render a `.wub-scroller`.
 *
 * Without this module the row still scrolls by swipe, trackpad and keyboard.
 * With it, previous/next buttons appear while the row overflows; each press
 * scrolls by most of a visible width and scroll-snap lines up the next item.
 */

const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

/**
 * @param {HTMLElement} root Scroller element.
 */
function enhance( root ) {
	const track = root.querySelector( '.wub-scroller__track' );
	const controls = root.querySelector( '.wub-scroller__controls' );
	const prev = controls?.querySelector( '.wub-scroller__prev' );
	const next = controls?.querySelector( '.wub-scroller__next' );
	if ( ! track || ! prev || ! next ) {
		return;
	}

	// In RTL, scrollLeft runs from 0 to negative values.
	const sign = () =>
		'rtl' === window.getComputedStyle( track ).direction ? -1 : 1;

	const schedule = autoplay( root, track, () => {
		const atEnd =
			Math.abs( track.scrollLeft ) >=
			track.scrollWidth - track.clientWidth - 1;
		const [ first, second ] = track.children;
		if ( atEnd ) {
			track.scrollTo( { left: 0 } );
		} else if ( second ) {
			track.scrollBy( { left: second.offsetLeft - first.offsetLeft } );
		}
	} );

	function update() {
		const max = track.scrollWidth - track.clientWidth;
		controls.hidden = max <= 1;
		schedule();
		const at = Math.abs( track.scrollLeft );
		prev.setAttribute( 'aria-disabled', String( at <= 1 ) );
		next.setAttribute( 'aria-disabled', String( at >= max - 1 ) );
	}

	/**
	 * @param {number} direction 1 forward, -1 back.
	 */
	function move( direction ) {
		track.scrollBy( {
			left: direction * sign() * track.clientWidth * 0.9,
			behavior: reduceMotion.matches ? 'auto' : 'smooth',
		} );
	}

	prev.addEventListener( 'click', () => {
		if ( 'true' !== prev.getAttribute( 'aria-disabled' ) ) {
			move( -1 );
		}
	} );
	next.addEventListener( 'click', () => {
		if ( 'true' !== next.getAttribute( 'aria-disabled' ) ) {
			move( 1 );
		}
	} );

	let frame = 0;
	track.addEventListener(
		'scroll',
		() => {
			window.cancelAnimationFrame( frame );
			frame = window.requestAnimationFrame( update );
		},
		{ passive: true }
	);
	new window.ResizeObserver( update ).observe( track );
	update();
}

document.querySelectorAll( '.wub-scroller' ).forEach( enhance );
