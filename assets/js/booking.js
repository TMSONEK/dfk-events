// Anmeldeformular: weitere Personen nur bei Bedarf einblenden. Ohne JavaScript sind alle Blöcke sichtbar.
const form = document.querySelector( '.dfk-booking' );

if ( form && form.querySelector( '.dfk-guest' ) ) {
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

// Coffeedate: Monatskalender statt der langen Terminliste. Ein Klick auf den Tag zeigt dessen Uhrzeiten.
const calendar = document.querySelector( '.dfk-calendar' );

if ( calendar ) {
	const months = Array.from( calendar.querySelectorAll( '.dfk-month' ) );
	const dayButtons = Array.from( calendar.querySelectorAll( '.dfk-day' ) );
	const dayLists = Array.from( document.querySelectorAll( '.dfk-slot-day' ) );

	const showMonth = ( current ) => months.forEach( ( month, index ) => {
		month.hidden = index !== current;
	} );
	const hint = document.querySelector( '.dfk-step-hint' );
	const summary = document.querySelector( '.dfk-slot-chosen' );

	const showChosen = () => {
		const slot = document.querySelector( '.dfk-slot input:checked' );
		summary.hidden = ! slot;
		if ( slot ) {
			summary.textContent = 'Ihr Termin: ' + slot.closest( '.dfk-slot-day' ).querySelector( '.dfk-slot-date' ).textContent + ', ' + slot.nextElementSibling.textContent;
		}
	};
	const showDay = ( day ) => {
		hint.hidden = Boolean( day );
		dayButtons.forEach( ( button ) => button.setAttribute( 'aria-pressed', String( button.dataset.day === day ) ) );
		dayLists.forEach( ( list ) => {
			list.hidden = list.dataset.day !== day;
			if ( list.hidden ) {
				// Kein unsichtbar ausgewählter Termin, wenn der Tag gewechselt wird
				list.querySelectorAll( 'input' ).forEach( ( input ) => { input.checked = false; } );
			}
		} );
		showChosen();
	};

	months.forEach( ( month, index ) => {
		const previous = month.querySelector( '.dfk-month-prev' );
		const next = month.querySelector( '.dfk-month-next' );
		previous.disabled = index === 0;
		next.disabled = index === months.length - 1;
		previous.addEventListener( 'click', () => showMonth( index - 1 ) );
		next.addEventListener( 'click', () => showMonth( index + 1 ) );
	} );
	dayButtons.forEach( ( button ) => button.addEventListener( 'click', () => showDay( button.dataset.day ) ) );

	dayLists.forEach( ( list ) => list.addEventListener( 'change', showChosen ) );

	// Start ohne Auswahl, damit klar ist, dass man wählen muss; nach einem Fehler bleibt der gewählte Termin.
	const chosen = document.querySelector( '.dfk-slot input:checked' )?.closest( '.dfk-slot-day' ).dataset.day;
	showMonth( Math.max( 0, months.findIndex( ( month ) => month.querySelector( '[data-day="' + chosen + '"]' ) ) ) );
	showDay( chosen );
	document.querySelector( '.dfk-step-time' ).hidden = false;
	calendar.hidden = false;
}
