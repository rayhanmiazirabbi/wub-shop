/**
 * Product video facade: swap the poster button for the player on click.
 *
 * The embed URL comes from PHP, which only emits YouTube and Vimeo hosts. The
 * origin is checked again here before an iframe is created.
 */

const ALLOWED = [ 'www.youtube-nocookie.com', 'player.vimeo.com' ];

/**
 * @param {HTMLElement} facade Element with a `data-embed` URL.
 */
function activate( facade ) {
	let url;
	try {
		url = new URL( facade.dataset.embed ?? '' );
	} catch {
		return;
	}
	if ( url.protocol !== 'https:' || ! ALLOWED.includes( url.hostname ) ) {
		return;
	}

	const frame = document.createElement( 'iframe' );
	frame.src = url.href;
	frame.title = facade.querySelector( 'button' )?.ariaLabel ?? '';
	frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
	frame.allowFullscreen = true;
	frame.referrerPolicy = 'strict-origin-when-cross-origin';
	facade.replaceChildren( frame );
	frame.focus();
}

document.addEventListener( 'click', ( event ) => {
	const button = event.target.closest?.( '.wub-video__play' );
	if ( button ) {
		activate( button.closest( '.wub-video' ) );
	}
} );
