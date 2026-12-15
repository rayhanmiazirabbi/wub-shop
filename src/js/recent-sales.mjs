/**
 * "Someone just bought" toast. Every entry is a real recent order supplied by
 * PHP (WubShop\WooCommerce\RecentSales). Each purchase shows at most once per
 * browser session; when the list runs out the toast stops. Times are the real
 * order times, formatted relative to now. No live region: repeated
 * announcements would interrupt screen reader users.
 */

const config = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/recent-sales' )
		?.textContent ?? '{}'
);

const SEEN = 'wub-recent-sales:seen';
const OFF = 'wub-recent-sales:off';
const VISIBLE_MS = 6000;

/**
 * @param {string} name Storage key.
 * @return {string[]} Stored list.
 */
function readList( name ) {
	try {
		return JSON.parse( window.sessionStorage.getItem( name ) ?? '[]' );
	} catch {
		return [];
	}
}

function write( name, value ) {
	try {
		window.sessionStorage.setItem( name, JSON.stringify( value ) );
	} catch {}
}

/**
 * @param {number} seconds Unix order time.
 * @return {string} e.g. "3 hours ago".
 */
function ago( seconds ) {
	const diff = Math.round( seconds - Date.now() / 1000 );
	const rtf = new Intl.RelativeTimeFormat(
		document.documentElement.lang || undefined,
		{
			numeric: 'auto',
		}
	);
	const steps = [
		[ 60, 'second' ],
		[ 3600, 'minute', 60 ],
		[ 86400, 'hour', 3600 ],
		[ Infinity, 'day', 86400 ],
	];
	for ( const [ limit, unit, size = 1 ] of steps ) {
		if ( Math.abs( diff ) < limit ) {
			return rtf.format( Math.round( diff / size ), unit );
		}
	}
	return '';
}

function start() {
	const i18n = config.i18n ?? {};
	const now = Date.now() / 1000;
	const seen = readList( SEEN );
	const queue = ( config.sales ?? [] ).filter(
		( sale ) =>
			! seen.includes( sale.key ) &&
			now - sale.time <= ( config.maxAge ?? 0 ) &&
			sale.time <= now + 60
	);
	if ( ! queue.length || readList( OFF ) === true ) {
		return;
	}

	const toast = document.createElement( 'aside' );
	toast.className = 'wub-sales';
	toast.setAttribute( 'aria-label', i18n.region ?? 'Recent purchases' );
	toast.hidden = true;

	const link = document.createElement( 'a' );
	link.className = 'wub-sales__link';
	const img = document.createElement( 'img' );
	img.className = 'wub-sales__image';
	img.alt = '';
	img.width = 56;
	img.height = 56;
	img.loading = 'lazy';
	img.decoding = 'async';
	const body = document.createElement( 'span' );
	body.className = 'wub-sales__body';
	const lead = document.createElement( 'span' );
	lead.className = 'wub-sales__lead';
	const name = document.createElement( 'strong' );
	name.className = 'wub-sales__name';
	const time = document.createElement( 'time' );
	time.className = 'wub-sales__time';
	body.append( lead, name, time );
	link.append( img, body );

	const close = document.createElement( 'button' );
	close.type = 'button';
	close.className = 'wub-sales__close';
	close.setAttribute( 'aria-label', i18n.close ?? 'Dismiss' );
	close.textContent = '×';

	toast.append( link, close );
	document.body.append( toast );

	let timer = 0;
	let paused = false;
	let stopped = false;

	const hide = () => toast.classList.remove( 'is-visible' );

	const showNext = () => {
		if ( stopped || paused ) {
			return;
		}
		const sale = queue.shift();
		if ( ! sale ) {
			toast.remove();
			return;
		}
		lead.textContent = sale.city
			? ( i18n.city ?? 'Someone in %s purchased' ).replace(
					'%s',
					sale.city
				)
			: ( i18n.anon ?? 'Someone purchased' );
		name.textContent = sale.name;
		time.dateTime = new Date( sale.time * 1000 ).toISOString();
		time.textContent = ago( sale.time );
		link.href = sale.url;
		img.hidden = ! sale.image;
		if ( sale.image ) {
			img.src = sale.image;
		}
		seen.push( sale.key );
		write( SEEN, seen );

		toast.hidden = false;
		window.requestAnimationFrame( () =>
			toast.classList.add( 'is-visible' )
		);
		timer = window.setTimeout( () => {
			hide();
			timer = window.setTimeout(
				showNext,
				Math.max( 5, config.interval ?? 15 ) * 1000
			);
		}, VISIBLE_MS );
	};

	// Hovering or focusing keeps the current toast up (WCAG 2.2.1).
	const pause = () => {
		paused = true;
		window.clearTimeout( timer );
	};
	const resume = () => {
		paused = false;
		window.clearTimeout( timer );
		timer = window.setTimeout( () => {
			hide();
			timer = window.setTimeout(
				showNext,
				Math.max( 5, config.interval ?? 15 ) * 1000
			);
		}, 2000 );
	};
	toast.addEventListener( 'mouseenter', pause );
	toast.addEventListener( 'mouseleave', resume );
	toast.addEventListener( 'focusin', pause );
	toast.addEventListener( 'focusout', resume );

	close.addEventListener( 'click', () => {
		stopped = true;
		window.clearTimeout( timer );
		write( OFF, true );
		toast.remove();
	} );

	timer = window.setTimeout(
		showNext,
		Math.max( 0, config.delay ?? 8 ) * 1000
	);
}

start();
