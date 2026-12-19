/**
 * Product short description: clamp it to a few lines and offer an inline
 * "See more" / "See less" toggle, but only when the text really overflows.
 */

/**
 * @param {HTMLElement} root Excerpt wrapper.
 */
function setup( root ) {
	const text = root.querySelector( '.wub-excerpt__text' );
	const toggle = root.querySelector( '.wub-excerpt__toggle' );
	if ( ! text || ! toggle ) {
		return;
	}

	const measure = () => {
		if ( root.classList.contains( 'is-open' ) ) {
			return;
		}
		root.classList.add( 'is-ready' );
		toggle.hidden = text.scrollHeight <= text.clientHeight + 1;
		if ( toggle.hidden ) {
			root.classList.remove( 'is-ready' );
		}
	};

	toggle.addEventListener( 'click', () => {
		const open = ! root.classList.contains( 'is-open' );
		root.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', String( open ) );
		toggle.textContent = open
			? ( toggle.dataset.less ?? '' )
			: ( toggle.dataset.more ?? '' );
	} );

	measure();
	window.addEventListener( 'resize', measure );
	document.fonts?.ready.then( measure );
}

document.querySelectorAll( '[data-wub-excerpt]' ).forEach( setup );
