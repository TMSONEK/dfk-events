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
