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
