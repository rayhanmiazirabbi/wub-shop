/**
 * Account navigation and small-screen login / register tabs for guests
 * when registration is enabled.
 *
 * Without this module both forms stack. With it, below the desktop breakpoint a tablist
 * shows one form at a time; at desktop width the forms sit side by side and the tabs go away.
 */

const desktop = window.matchMedia( '(min-width: 783px)' );

/**
 * @param {HTMLElement} columns `.u-columns` wrapper holding both forms.
 */
function enhance( columns ) {
	const panels = [
		columns.querySelector( '.u-column1' ),
		columns.querySelector( '.u-column2' ),
	];
	if ( panels.some( ( panel ) => ! panel ) ) {
		return;
	}

	const list = document.createElement( 'div' );
	list.className = 'wub-account-tabs';
	list.setAttribute( 'role', 'tablist' );

	const tabs = panels.map( ( panel, index ) => {
		const heading = panel.querySelector( 'h2' );
		const tab = document.createElement( 'button' );
		tab.type = 'button';
		tab.className = 'wub-account-tabs__tab';
		tab.id = `wub-account-tab-${ index }`;
		tab.setAttribute( 'role', 'tab' );
		tab.setAttribute(
			'aria-controls',
			panel.id || `wub-account-panel-${ index }`
		);
		tab.textContent = heading?.textContent.trim() || String( index + 1 );
		panel.id = tab.getAttribute( 'aria-controls' );
		panel.setAttribute( 'role', 'tabpanel' );
		panel.setAttribute( 'aria-labelledby', tab.id );
		list.append( tab );
		return tab;
	} );

	/**
	 * @param {number}  index Tab to open.
	 * @param {boolean} focus Move focus to the tab.
	 */
	function select( index, focus ) {
		tabs.forEach( ( tab, i ) => {
			const on = i === index;
			tab.setAttribute( 'aria-selected', String( on ) );
			tab.tabIndex = on ? 0 : -1;
			panels[ i ].hidden = ! on && ! desktop.matches;
		} );
		if ( focus ) {
			tabs[ index ].focus();
		}
	}

	// A failed registration reloads the page with the register form's errors: open it.
	const start = panels[ 1 ].querySelector(
		'.woocommerce-error, .woocommerce-invalid'
	)
		? 1
		: 0;

	tabs.forEach( ( tab, index ) => {
		tab.addEventListener( 'click', () => select( index, false ) );
		tab.addEventListener( 'keydown', ( event ) => {
			const rtl = 'rtl' === window.getComputedStyle( list ).direction;
			const keys = {
				ArrowRight: rtl ? -1 : 1,
				ArrowLeft: rtl ? 1 : -1,
			};
			if ( 'Home' === event.key || 'End' === event.key ) {
				event.preventDefault();
				select( 'Home' === event.key ? 0 : tabs.length - 1, true );
			} else if ( event.key in keys ) {
				event.preventDefault();
				select(
					( index + keys[ event.key ] + tabs.length ) % tabs.length,
					true
				);
			}
		} );
	} );

	columns.before( list );
	const current = () =>
		Math.max(
			0,
			tabs.findIndex(
				( t ) => 'true' === t.getAttribute( 'aria-selected' )
			)
		);
	select( start, false );
	desktop.addEventListener( 'change', () => select( current(), false ) );
}

document
	.querySelectorAll( '.woocommerce-account .u-columns' )
	.forEach( ( el ) => {
		if ( ! el.classList.contains( 'woocommerce-Addresses' ) ) {
			enhance( el );
		}
	} );

// WooCommerce binds visibility buttons only once, on document ready.
function passwordButtons( panel ) {
	const labels = window.woocommerce_params;
	if ( ! labels ) {
		return;
	}
	panel
		.querySelectorAll( '.edit-account input[type=password]' )
		.forEach( ( input ) => {
			const wrapper = document.createElement( 'span' );
			wrapper.className = 'password-input';
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'show-password-input';
			button.setAttribute( 'aria-describedby', input.id );
			button.setAttribute( 'aria-label', labels.i18n_password_show );
			button.onclick = () => {
				const show = button.classList.toggle( 'display-password' );
				input.type = show ? 'text' : 'password';
				button.setAttribute(
					'aria-label',
					show ? labels.i18n_password_hide : labels.i18n_password_show
				);
			};
			input.replaceWith( wrapper );
			wrapper.append( input, button );
		} );
}

function accountNavigation( account ) {
	const nav = '.woocommerce-MyAccount-navigation';
	const content = '.woocommerce-MyAccount-content';
	const routes = new Set(
		Array.from(
			account.querySelectorAll(
				`${ nav } li:not(.woocommerce-MyAccount-navigation-link--customer-logout) a[href]`
			),
			( link ) => link.href
		)
	);
	let request;
	let current = window.location.href;

	function reveal() {
		account
			.querySelector( `${ nav } .is-active a` )
			?.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
	}

	async function load( href, push ) {
		request?.abort();
		request = new AbortController();
		const { signal } = request;
		account.setAttribute( 'aria-busy', 'true' );
		try {
			const response = await fetch( href, { signal, cache: 'no-store' } );
			const doc = new window.DOMParser().parseFromString(
				await response.text(),
				'text/html'
			);
			const next = doc.querySelector( nav )?.closest( '.woocommerce' );
			const panel = next?.querySelector( content );
			if ( signal.aborted ) {
				return;
			}
			if ( ! response.ok || ! panel || response.redirected ) {
				window.location.assign( href );
				return;
			}
			// The footer sprite contains only the icons used on the original page.
			doc.querySelectorAll( 'symbol[id^="wub-icon-"]' ).forEach(
				( icon ) => {
					if ( ! document.getElementById( icon.id ) ) {
						document
							.querySelector( 'symbol[id^="wub-icon-"]' )
							?.parentNode.append( icon );
					}
				}
			);
			if ( push ) {
				window.history.pushState(
					{ ...window.history.state, wubAccount: true },
					'',
					href
				);
			}
			current = href;
			document.title = doc.title;
			passwordButtons( panel );
			account.replaceChildren( ...next.childNodes );
			panel.tabIndex = -1;
			panel.focus( { preventScroll: true } );
			reveal();
		} catch {
			if ( ! signal.aborted ) {
				window.location.assign( href );
			}
		} finally {
			if ( ! signal.aborted ) {
				account.removeAttribute( 'aria-busy' );
			}
		}
	}

	account.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a[href]' );
		if (
			! link ||
			link.target ||
			link.origin !== window.location.origin ||
			event.defaultPrevented ||
			event.button ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		if (
			! routes.has( link.href ) &&
			! link.matches(
				'.woocommerce-pagination a, .woocommerce-orders-table a.view, .woocommerce-orders-table__cell-order-number a'
			)
		) {
			return;
		}
		event.preventDefault();
		load( link.href, true );
	} );

	// Handle our own history entries before the WordPress router reloads unknown URLs.
	window.history.replaceState(
		{ ...window.history.state, wubAccount: true },
		''
	);
	window.addEventListener(
		'popstate',
		( event ) => {
			if (
				event.state?.wubAccount &&
				( window.location.href !== current ||
					account.hasAttribute( 'aria-busy' ) )
			) {
				event.stopImmediatePropagation();
				load( window.location.href, false );
			}
		},
		true
	);
}
const accountRoot = document
	.querySelector( '.woocommerce-MyAccount-navigation' )
	?.closest( '.woocommerce' );
if ( accountRoot ) {
	accountNavigation( accountRoot );
}
