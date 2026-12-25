<?php
/**
 * Front-end calendar and today's sessions.
 *
 * @package Training_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes and the event feed.
 */
class TC_Calendar {

	/**
	 * Calendars on the current page.
	 *
	 * @var int
	 */
	private $count = 0;

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_shortcode( 'training_calendar', array( $this, 'calendar_shortcode' ) );
		add_shortcode( 'todays_training_events', array( $this, 'todays_events_shortcode' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'wp_ajax_get_training_sessions', array( $this, 'get_sessions' ) );
		add_action( 'wp_ajax_nopriv_get_training_sessions', array( $this, 'get_sessions' ) );
	}

	/**
	 * Registered everywhere, loaded only on pages that use a shortcode.
	 *
	 * On init, because block themes run shortcodes before wp_enqueue_scripts.
	 */
	public function register_assets() {
		wp_register_script( 'tc-fullcalendar', TC_PLUGIN_URL . 'assets/vendor/fullcalendar/index.global.min.js', array(), '6.1.22', true );
		wp_register_script( 'training-calendar-js', TC_PLUGIN_URL . 'assets/js/calendar.js', array( 'tc-fullcalendar' ), TC_VERSION, true );
		wp_register_style( 'training-calendar-css', TC_PLUGIN_URL . 'assets/css/calendar.css', array(), TC_VERSION );
	}

	/**
	 * [training_calendar]
	 *
	 * @return string
	 */
	public function calendar_shortcode() {
		wp_enqueue_style( 'training-calendar-css' );
		wp_enqueue_script( 'training-calendar-js' );

		if ( ! $this->count ) {
			wp_localize_script(
				'training-calendar-js',
				'tcCalendar',
				array(
					'url'         => admin_url( 'admin-ajax.php?action=get_training_sessions' ),
					'links'       => TC_Settings::get( 'calendar_links' ),
					'allDayCards' => TC_Settings::get( 'allday_cards' ),
					'text'        => array(
						'today' => __( 'Today', 'training-calendar' ),
						'month' => __( 'Month', 'training-calendar' ),
						'week'  => __( 'Week', 'training-calendar' ),
						'day'   => __( 'Day', 'training-calendar' ),
						'error' => __( 'The sessions could not be loaded. Please refresh the page.', 'training-calendar' ),
					),
				)
			);
		}

		++$this->count;
		$id = 1 === $this->count ? 'training-calendar' : 'training-calendar-' . $this->count;
		return '<div id="' . esc_attr( $id ) . '" class="tc-calendar"></div>';
	}

	/**
	 * Event feed. Public, read-only information, so it needs no nonce and works on cached pages.
	 */
	public function get_sessions() {
		// phpcs:disable WordPress.Security.NonceVerification
		$from = TC_Schedule::clean_date( isset( $_REQUEST['start'] ) ? substr( sanitize_text_field( wp_unslash( $_REQUEST['start'] ) ), 0, 10 ) : '' );
		$to   = TC_Schedule::clean_date( isset( $_REQUEST['end'] ) ? substr( sanitize_text_field( wp_unslash( $_REQUEST['end'] ) ), 0, 10 ) : '' );
		// phpcs:enable

		$from = $from ? $from : current_time( 'Y-m-01' );
		$max  = ( new DateTimeImmutable( $from ) )->modify( '+100 days' )->format( 'Y-m-d' );
		$to   = $to ? min( $to, $max ) : $max;

		$links  = TC_Settings::get( 'calendar_links' );
		$events = array();

		foreach ( TC_Schedule::events( $from, $to ) as $item ) {
			$event = array(
				'title'         => $item['title'],
				'start'         => $item['start'] ? $item['date'] . 'T' . $item['start'] : $item['date'],
				'allDay'        => ! $item['start'],
				'extendedProps' => array(
					'time'     => $item['time'],
					'location' => $item['location'],
				),
			);

			if ( $item['end'] ) {
				// An end before the start means the session runs past midnight.
				$end_date     = $item['end'] > $item['start'] ? $item['date'] : ( new DateTimeImmutable( $item['date'] ) )->modify( '+1 day' )->format( 'Y-m-d' );
				$event['end'] = $end_date . 'T' . $item['end'];
			}
			if ( $links && $item['link'] ) {
				$event['url'] = $item['link'];
			}
			$events[] = $event;
		}

		wp_send_json( $events );
	}

	/**
	 * [todays_training_events]
	 *
	 * @return string
	 */
	public function todays_events_shortcode() {
		wp_enqueue_style( 'training-calendar-css' );

		$today  = current_time( 'Y-m-d' ); // The site's time zone, not the server's.
		$events = TC_Schedule::events( $today, $today );
		$links  = TC_Settings::get( 'card_links' );

		ob_start();
		echo '<div class="today-events-wrapper">';

		foreach ( $events as $event ) {
			echo '<div class="today-event-card"><h4>' . esc_html( $event['title'] ) . '</h4>';
			if ( $event['time'] ) {
				echo '<p><strong>' . esc_html__( 'Time:', 'training-calendar' ) . '</strong> ' . esc_html( $event['time'] ) . '</p>';
			}
			if ( $event['location'] ) {
				echo '<p><strong>' . esc_html__( 'Location:', 'training-calendar' ) . '</strong> ' . esc_html( $event['location'] ) . '</p>';
			}
			if ( $links && $event['link'] ) {
				echo '<a href="' . esc_url( $event['link'] ) . '" class="event-btn">' . esc_html__( 'View / Book', 'training-calendar' ) . '</a>';
			}
			echo '</div>';
		}

		if ( ! $events ) {
			echo '<p>' . esc_html__( 'No training sessions today.', 'training-calendar' ) . '</p>';
		}

		echo '</div>';
		return ob_get_clean();
	}
}
