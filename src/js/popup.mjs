/**
 * Promotional popup banner. Opens the server-rendered <dialog> once per
 * campaign version, after a delay or on exit intent, and remembers the
 * dismissal for the configured number of days (0 = until the tab closes).
 */

const config = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/popup' )
		?.textContent ?? '{}'
);

const dialog = document.querySelector( 'dialog[data-wub-popup]' );
const key = `wub-popup:${ config.version ?? '' }`;
const DAY = 86400000;

/**
 * @return {Storage|null} Storage for the dismissal, or null if blocked.
 */
function store() {
	try {
		return config.frequency > 0
			? window.localStorage
			: window.sessionStorage;
	} catch {
		return null;
	}
}

function dismissed() {
	const until = Number( store()?.getItem( key ) ?? 0 );
	return until > Date.now();
}

function remember() {
	const days = config.frequency > 0 ? config.frequency : 1;
	try {
		store()?.setItem( key, String( Date.now() + days * DAY ) );
	} catch {}
}

let opened = false;

function open() {
	if ( opened || ! dialog || dialog.open || dismissed() ) {
		return;
	}
	// Never stack on top of another open modal (login, search).
	if ( document.querySelector( 'dialog[open]' ) ) {
		window.setTimeout( open, 5000 );
		return;
	}
	opened = true;
	dialog.showModal();
}

if ( dialog && ! dismissed() ) {
	dialog.addEventListener( 'close', remember );
	dialog.addEventListener( 'click', ( event ) => {
		// Click on the backdrop (outside the dialog box) closes it.
		if ( event.target === dialog ) {
			dialog.close();
		}
		if ( event.target.closest?.( '[data-wub-popup-cta]' ) ) {
			remember();
		}
	} );

	const delay = Math.max( 0, Number( config.delay ) || 0 ) * 1000;
	const finePointer = window.matchMedia(
		'(hover: hover) and (pointer: fine)'
	).matches;

	if ( config.trigger === 'exit' && finePointer ) {
		const onLeave = ( event ) => {
			if ( ! event.relatedTarget && event.clientY <= 0 ) {
				document.removeEventListener( 'mouseout', onLeave );
				open();
			}
		};
		// Short grace period so an immediate mouse-out on load does not count.
		window.setTimeout(
			() => document.addEventListener( 'mouseout', onLeave ),
			2000
		);
	} else {
		// Touch devices have no exit intent: fall back to the delay.
		window.setTimeout( open, delay );
	}
}
