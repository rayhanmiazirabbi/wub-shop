/**
 * Login / register tabs for small screens. Loaded only on the My Account page for guests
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
