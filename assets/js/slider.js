// Veranstaltungs-Slider: Pfeile blättern um eine Bildschirmbreite. Wischen und Scrollen gehen auch ohne.
document.querySelectorAll( '.dfk-slider' ).forEach( ( slider ) => {
	const track = slider.querySelector( '.dfk-slider-track' );
	const prev = slider.querySelector( '.dfk-slider-prev' );
	const next = slider.querySelector( '.dfk-slider-next' );

	const update = () => {
		const max = track.scrollWidth - track.clientWidth;
		prev.hidden = max <= 0;
		next.hidden = max <= 0;
		// am Anfang bzw. Ende den jeweiligen Pfeil ausblenden
		prev.classList.toggle( 'dfk-slider-off', track.scrollLeft <= 8 );
		next.classList.toggle( 'dfk-slider-off', track.scrollLeft >= max - 8 );
	};

	prev.addEventListener( 'click', () => track.scrollBy( { left: -track.clientWidth, behavior: 'smooth' } ) );
	next.addEventListener( 'click', () => track.scrollBy( { left: track.clientWidth, behavior: 'smooth' } ) );
	track.addEventListener( 'scroll', update, { passive: true } );
	window.addEventListener( 'resize', update );
	update();
} );
