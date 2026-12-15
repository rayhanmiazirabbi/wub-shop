/**
 * Product video facade: swap the poster button for the player on click.
 *
 * The player URL comes from PHP (WubShop\WooCommerce\ProductVideo), which only
 * emits known provider hosts. The origin is checked again here before an
 * iframe is created. Direct video files play in a native <video> element.
 */

const ALLOWED = [
	'www.youtube-nocookie.com',
	'player.vimeo.com',
	'www.tiktok.com',
	'www.instagram.com',
	'www.facebook.com',
	'www.dailymotion.com',
	'www.loom.com',
	'streamable.com',
];

/**
 * @param {HTMLElement} facade Element with a `data-embed` URL.
 */
function activate( facade ) {
	let url;
	try {
		url = new URL( facade.dataset.embed ?? '', window.location.href );
	} catch {
		return;
	}
	const label = facade.querySelector( 'button' )?.ariaLabel ?? '';

	if ( facade.dataset.kind === 'file' ) {
		if ( ! [ 'https:', 'http:' ].includes( url.protocol ) ) {
			return;
		}
		const video = document.createElement( 'video' );
		video.src = url.href;
		video.controls = true;
		video.autoplay = true;
		video.playsInline = true;
		video.preload = 'metadata';
		video.setAttribute( 'aria-label', label );
		facade.replaceChildren( video );
		video.focus();
		video.play?.().catch( () => {} );
		return;
	}

	if ( url.protocol !== 'https:' || ! ALLOWED.includes( url.hostname ) ) {
		return;
	}

	const frame = document.createElement( 'iframe' );
	frame.src = url.href;
	frame.title = label;
	frame.allow =
		'autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write; web-share';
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
