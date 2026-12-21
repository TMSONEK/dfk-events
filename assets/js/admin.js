// Metabox „Veranstaltungsdaten“: Ort und Veranstalter ausblenden, wenn die Veranstaltung rein online ist.
const format = document.getElementById( 'dfk-format' );

function toggleOnline() {
	document.querySelectorAll( '.dfk-not-online' ).forEach( ( row ) => {
		row.hidden = format.value === 'online';
	} );
}

if ( format ) {
	format.addEventListener( 'change', toggleOnline );
	toggleOnline();
}

// Coffeedate: weiterer Termin, vorbelegt mit dem Ende des letzten.
const addSlot = document.getElementById( 'dfk-add-slot' );

if ( addSlot ) {
	const list = document.getElementById( 'dfk-slots' );
	addSlot.hidden = false;
	addSlot.addEventListener( 'click', () => {
		const filled = Array.from( list.querySelectorAll( 'input' ) ).filter( ( input ) => input.value );
		let input = list.querySelector( 'p:last-child input' );
		if ( input.value ) {
			const row = input.closest( 'p' ).cloneNode( true );
			list.append( row );
			input = row.querySelector( 'input' );
			input.value = '';
		}
		if ( filled.length ) {
			// Als UTC rechnen, damit die Zeitzone des Browsers keine Rolle spielt.
			const next = new Date( filled.at( -1 ).value + 'Z' );
			next.setUTCMinutes( next.getUTCMinutes() + Number( document.getElementById( 'dfk-slot-minutes' ).value ) );
			input.value = next.toISOString().slice( 0, 16 );
		}
		input.focus();
	} );
}

// Zusatzfelder: weitere leere Zeile aus der Vorlage anhängen.
const addField = document.getElementById( 'dfk-add-extra-field' );
const fieldTemplate = document.getElementById( 'dfk-extra-field-template' );

if ( addField && fieldTemplate ) {
	const body = document.querySelector( '.dfk-extra-fields tbody' );
	let next = body.rows.length;
	addField.hidden = false;
	addField.addEventListener( 'click', () => {
		body.insertAdjacentHTML( 'beforeend', fieldTemplate.innerHTML.replaceAll( '__index__', String( next++ ) ) );
		body.lastElementChild.querySelector( 'input[type="text"]' ).focus();
	} );
}
