// Move the engine form intact so its submission handler and feedback survive.
const labels = JSON.parse(
	document.getElementById( 'wp-script-module-data-@wub-shop/product-qa' )
		?.textContent ?? '{}'
);

document.querySelectorAll( '.wub-qa' ).forEach( ( section ) => {
	const form = section.querySelector( '.wub-qa__form' );
	const dialog = document.createElement( 'dialog' );
	if ( ! form || ! dialog.showModal || ! labels.ask ) {
		return;
	}

	const trigger = document.createElement( 'button' );
	trigger.type = 'button';
	trigger.className = 'wub-qa__ask';
	trigger.textContent = labels.ask;
	trigger.setAttribute( 'aria-haspopup', 'dialog' );

	dialog.className = 'wub-qa__dialog';
	dialog.setAttribute( 'aria-label', labels.ask );
	const title = document.createElement( 'h2' );
	title.textContent = labels.ask;
	const close = document.createElement( 'button' );
	close.type = 'button';
	close.className = 'wub-qa__close';
	close.textContent = '×';
	close.setAttribute( 'aria-label', labels.close );
	form.querySelector( '.wub-qa__submit' ).textContent = labels.submit;
	form.querySelector( '[name="name"]' ).autofocus = true;
	dialog.append( close, title, form );
	section.append( trigger, dialog );

	trigger.addEventListener( 'click', () => dialog.showModal() );
	close.addEventListener( 'click', () => dialog.close() );
	dialog.setAttribute( 'closedby', 'any' );
} );
