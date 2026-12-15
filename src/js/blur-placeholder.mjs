/**
 * Drop the blurred placeholder background once a lazy image has loaded, so
 * transparent images do not show it through. Without JavaScript the
 * placeholder simply stays behind the opaque image.
 */

/**
 * @param {EventTarget|null} img Candidate image.
 */
function done( img ) {
	if (
		img instanceof window.HTMLImageElement &&
		img.classList.contains( 'wub-lqip' )
	) {
		img.classList.add( 'is-loaded' );
	}
}

// Load events do not bubble, so listen in the capture phase.
document.addEventListener( 'load', ( event ) => done( event.target ), true );

document.querySelectorAll( 'img.wub-lqip' ).forEach( ( img ) => {
	if ( img.complete && img.naturalWidth > 0 ) {
		done( img );
	}
} );
