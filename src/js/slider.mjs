/**
 * Slider behaviour. Loaded only on pages that render `wub-shop/slider`.
 *
 * Without this module the scroll-snap track still swipes and scrolls. With
 * it: previous/next arrows, dots, `inert` on hidden slides, and optional
 * autoplay. Autoplay never runs for visitors who prefer reduced motion
 * (they can start it with the play button) and pauses on hover, focus, when
 * the slider is off screen or the tab is hidden.
 */

const ACTIVE_RATIO = 0.6;
const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

/**
 * @param {HTMLElement} root Slider element.
 */
function enhance( root ) {
	const track = root.querySelector( '.wub-slider__track' );
	const controls = root.querySelector( '.wub-slider__controls' );
	if ( ! track || ! controls ) {
		return;
	}
	const slides = Array.from( track.children ).filter( ( el ) =>
		el.classList.contains( 'wub-slide' )
	);
	if ( slides.length < 2 ) {
		return;
	}

	const dots = Array.from( root.querySelectorAll( '.wub-slider__dot' ) );
	const pause = root.querySelector( '.wub-slider__pause' );
	const delay = Number( root.dataset.autoplay ) || 0;

	let index = 0;
	let timer = 0;
	let stopped = reduceMotion.matches;
	let hovering = false;
	let focused = false;
	let visible = true;

	const playing = () =>
		delay > 0 &&
		! stopped &&
		! hovering &&
		! focused &&
		visible &&
		! document.hidden;

	function schedule() {
		window.clearTimeout( timer );
		const on = playing();
		track.setAttribute( 'aria-live', on ? 'off' : 'polite' );
		if ( on ) {
			timer = window.setTimeout( () => go( index + 1 ), delay );
		}
	}

	/**
	 * @param {number} next Slide index.
	 */
	function setActive( next ) {
		index = next;
		slides.forEach( ( slide, i ) => {
			slide.inert = i !== next;
		} );
		dots.forEach( ( dot, i ) => {
			if ( i === next ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
		} );
		schedule();
	}

	/**
	 * Scroll to a slide. Measured from the track edge so it works in RTL.
	 *
	 * @param {number} target Slide index; wraps around.
	 */
	function go( target ) {
		const next = ( target + slides.length ) % slides.length;
		const delta =
			slides[ next ].getBoundingClientRect().left -
			track.getBoundingClientRect().left;
		track.scrollBy( {
			left: delta,
			behavior: reduceMotion.matches ? 'auto' : 'smooth',
		} );
		setActive( next );
	}

	// Swipes and keyboard scrolling update the active slide.
	const seen = new window.IntersectionObserver(
		( entries ) => {
			entries.forEach( ( entry ) => {
				// Fires on both crossings of the threshold; only the slide
				// coming into view counts.
				if ( entry.intersectionRatio >= ACTIVE_RATIO ) {
					const i = slides.indexOf( entry.target );
					if ( i !== index ) {
						setActive( i );
					}
				}
			} );
		},
		{ root: track, threshold: ACTIVE_RATIO }
	);
	slides.forEach( ( slide ) => seen.observe( slide ) );

	new window.IntersectionObserver( ( [ entry ] ) => {
		visible = entry.isIntersecting;
		schedule();
	} ).observe( root );

	root.querySelector( '.wub-slider__prev' )?.addEventListener( 'click', () =>
		go( index - 1 )
	);
	root.querySelector( '.wub-slider__next' )?.addEventListener( 'click', () =>
		go( index + 1 )
	);
	dots.forEach( ( dot, i ) =>
		dot.addEventListener( 'click', () => go( i ) )
	);

	if ( pause ) {
		const sync = () => {
			pause.classList.toggle( 'is-paused', stopped );
			pause.setAttribute(
				'aria-label',
				( stopped
					? pause.dataset.labelPlay
					: pause.dataset.labelPause ) || ''
			);
		};
		pause.addEventListener( 'click', () => {
			stopped = ! stopped;
			sync();
			schedule();
		} );
		sync();
	}

	root.addEventListener( 'pointerenter', ( event ) => {
		if ( 'mouse' === event.pointerType ) {
			hovering = true;
			schedule();
		}
	} );
	root.addEventListener( 'pointerleave', () => {
		hovering = false;
		schedule();
	} );
	root.addEventListener( 'focusin', () => {
		focused = true;
		schedule();
	} );
	root.addEventListener( 'focusout', ( event ) => {
		if ( ! root.contains( event.relatedTarget ) ) {
			focused = false;
			schedule();
		}
	} );
	document.addEventListener( 'visibilitychange', schedule );

	controls.hidden = false;
	root.classList.add( 'is-ready' );
	setActive( 0 );
}

document.querySelectorAll( '.wub-slider' ).forEach( enhance );
