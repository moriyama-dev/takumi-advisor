/* Checking takes a few seconds: say so, and do not let it be started twice. */
document.querySelectorAll( '.tkadvisor-check' ).forEach( function ( form ) {
	form.addEventListener( 'submit', function () {
		var button = form.querySelector( '[type="submit"]' );
		button.value = form.dataset.busy;
		// After the form data has been collected.
		setTimeout( function () {
			button.disabled = true;
		}, 0 );
	} );
} );
