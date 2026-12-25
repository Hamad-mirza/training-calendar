( function () {
	var config = window.tcCalendar;

	function line( className, text ) {
		var el = document.createElement( 'div' );
		el.className = className;
		el.textContent = text; // Never as HTML.
		return el;
	}

	function eventContent( arg ) {
		var props = arg.event.extendedProps;
		var card = document.createElement( 'div' );
		card.className = 'training-event';
		if ( props.time ) {
			card.appendChild( line( 'event-time', props.time ) );
		}
		card.appendChild( line( 'event-title', arg.event.title ) );
		if ( props.location ) {
			card.appendChild( line( 'event-location', '📍 ' + props.location ) );
		}
		return { domNodes: [ card ] };
	}

	function start( el ) {
		var message = line( 'tc-error', config.text.error );
		message.hidden = true;
		el.before( message );

		var calendar = new FullCalendar.Calendar( el, {
			initialView: 'dayGridMonth',
			headerToolbar: {
				left: 'prev,next today',
				center: 'title',
				right: 'dayGridMonth,timeGridWeek,timeGridDay'
			},
			buttonText: {
				today: config.text.today,
				month: config.text.month,
				week: config.text.week,
				day: config.text.day
			},
			height: 'auto',
			lazyFetching: false,
			events: function ( info, success, failure ) {
				var url = config.url + '&start=' + info.startStr.slice( 0, 10 ) + '&end=' + info.endStr.slice( 0, 10 );
				// Go by the range: while switching, calendar.view is still the previous view.
				var isTimeGrid = info.end - info.start < 8 * 24 * 60 * 60 * 1000;

				fetch( url, { credentials: 'same-origin' } )
					.then( function ( response ) {
						if ( ! response.ok ) {
							throw new Error( response.status );
						}
						return response.json();
					} )
					.then( function ( events ) {
						message.hidden = true;
						if ( ! config.allDayCards || ! isTimeGrid ) {
							return success( events );
						}
						// Week and day views: repeat timed sessions as a readable card in the top row.
						success( events.concat( events.filter( function ( event ) {
							return ! event.allDay;
						} ).map( function ( event ) {
							return Object.assign( {}, event, { start: event.start.slice( 0, 10 ), end: null, allDay: true } );
						} ) ) );
					} )
					.catch( function ( error ) {
						message.hidden = false;
						failure( error );
					} );
			},
			eventContent: eventContent
		} );

		calendar.render();
	}

	function init() {
		document.querySelectorAll( '.tc-calendar' ).forEach( start );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
