/**
 * @param {HTMLElement} root    Carousel wrapper.
 * @param {HTMLElement} track   Scrolling content.
 * @param {() => void}  advance Move to next item.
 * @return {() => void} Reset the playback delay after navigation.
 */
export function autoplay( root, track, advance ) {
	const delay = Number( root.dataset.autoplay );
	if ( ! ( delay > 0 ) ) {
		return () => {};
	}
	const reduceMotion = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	);

	let timer = 0;
	let hovering = false;
	let focused = false;
	let visible = true;

	const playing = () =>
		track.scrollWidth > track.clientWidth + 1 &&
		! reduceMotion.matches &&
		! hovering &&
		! focused &&
		visible &&
		! document.hidden;

	function schedule() {
		window.clearTimeout( timer );
		const on = playing();
		track.setAttribute( 'aria-live', on ? 'off' : 'polite' );
		if ( on ) {
			timer = window.setTimeout( () => {
				advance();
				schedule();
			}, delay );
		}
	}
	new window.IntersectionObserver( ( [ entry ] ) => {
		visible = entry.isIntersecting;
		schedule();
	} ).observe( root );

	reduceMotion.addEventListener( 'change', schedule );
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

	return schedule;
}
