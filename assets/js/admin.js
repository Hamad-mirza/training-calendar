( function () {
	var wrapper = document.getElementById( 'training-schedule-wrapper' );
	var template = document.getElementById( 'training-row-template' );
	var button = document.getElementById( 'add-training-row' );

	if ( ! wrapper || ! template || ! button ) {
		return;
	}

	button.addEventListener( 'click', function () {
		wrapper.appendChild( template.content.cloneNode( true ) );
	} );

	wrapper.addEventListener( 'click', function ( event ) {
		if ( event.target.classList.contains( 'tc-remove-row' ) ) {
			event.target.closest( '.training-row' ).remove();
		}
	} );
} )();
