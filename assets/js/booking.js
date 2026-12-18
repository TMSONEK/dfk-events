// Anmeldeformular: weitere Personen nur bei Bedarf einblenden. Ohne JavaScript sind alle Blöcke sichtbar.
const form = document.querySelector( '.dfk-booking' );

if ( form ) {
	const max = Number( form.dataset.max );
	const attends = form.querySelector( 'input[name="dfk_booking[attends]"]' );
	const guests = Array.from( form.querySelectorAll( '.dfk-guest' ) );
	const addButton = form.querySelector( '.dfk-add-guest' );

	const isFilled = ( block ) => Array.from( block.querySelectorAll( 'input, select' ) ).some( ( field ) => field.value !== '' );
	const allowedGuests = () => max - ( attends.checked ? 1 : 0 );

	// Bereits ausgefüllte Blöcke (z. B. nach einem Fehler) bleiben sichtbar.
	let visible = guests.filter( isFilled ).length;

	const update = () => {
		visible = Math.min( visible, allowedGuests() );
		guests.forEach( ( block, index ) => {
			block.hidden = index >= visible;
			block.querySelectorAll( 'input, select' ).forEach( ( field ) => {
				field.disabled = block.hidden; // ausgeblendete Blöcke werden nicht mitgeschickt
			} );
		} );
		if ( addButton ) {
			addButton.hidden = visible >= allowedGuests();
		}
	};

	if ( addButton ) {
		addButton.addEventListener( 'click', () => {
			visible++;
			update();
			guests[ visible - 1 ]?.querySelector( 'input' )?.focus();
		} );
	}
	attends.addEventListener( 'change', update );
	update();
}
