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

// Wird die Veranstaltung kostenpflichtig, Stornobedingungen gleich mit anhaken (abwählbar).
const cancellation = document.getElementById( 'dfk-show-cancellation' );
const costAmount = document.getElementById( 'dfk-cost-amount' );
const isPaid = document.getElementById( 'dfk-is-paid' );

if ( cancellation && costAmount && isPaid ) {
	let paid = costAmount.value.trim() !== '' || isPaid.checked;
	const update = () => {
		const now = costAmount.value.trim() !== '' || isPaid.checked;
		if ( now && ! paid ) {
			cancellation.checked = true;
		}
		paid = now;
	};
	costAmount.addEventListener( 'input', update );
	isPaid.addEventListener( 'change', update );
}

// Neuer Ort, neuer Veranstalter: direkt in der Maske anlegen und auswählen, ohne die Eingaben zu verlieren.
document.querySelectorAll( '.dfk-quick' ).forEach( ( panel ) => {
	const open = document.querySelector( `[data-panel="${ panel.id }"]` );
	const save = panel.querySelector( '.dfk-quick-save' );
	const message = panel.parentElement.querySelector( '.dfk-quick-message' );
	const fields = Array.from( panel.querySelectorAll( '[data-field]' ) );

	function show( visible ) {
		panel.hidden = ! visible;
		open.hidden = visible;
		message.textContent = '';
	}

	async function submit() {
		const body = new FormData();
		body.set( 'action', panel.dataset.action );
		body.set( '_ajax_nonce', panel.dataset.nonce );
		fields.forEach( ( field ) => body.set( field.dataset.field, field.value ) );
		save.disabled = true;
		message.textContent = 'Wird gespeichert …';
		try {
			const response = await fetch( window.ajaxurl, { method: 'POST', body } );
			const result = await response.json();
			if ( ! result.success ) {
				message.textContent = result.data;
				return;
			}
			const select = document.getElementById( panel.dataset.target );
			select.add( new Option( result.data.label, result.data.id, true, true ) );
			fields.filter( ( field ) => field.matches( 'input:not([type="hidden"]), textarea' ) ).forEach( ( field ) => {
				field.value = '';
			} );
			show( false );
			message.textContent = result.data.message;
		} catch ( error ) {
			message.textContent = 'Das hat nicht geklappt. Bitte erneut versuchen.';
		} finally {
			save.disabled = false;
		}
	}

	open.hidden = false;
	open.addEventListener( 'click', () => {
		show( true );
		fields[ 0 ].focus();
	} );
	panel.querySelector( '.dfk-quick-cancel' ).addEventListener( 'click', () => show( false ) );
	save.addEventListener( 'click', submit );
	panel.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Enter' && event.target.matches( 'input' ) ) {
			event.preventDefault(); // sonst würde die Veranstaltung gespeichert
			if ( ! save.disabled ) {
				submit();
			}
		}
	} );
} );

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
