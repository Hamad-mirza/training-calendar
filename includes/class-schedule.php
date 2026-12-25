<?php
/**
 * Works out when sessions happen.
 *
 * @package Training_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * The one place that turns saved sessions into dated events, used by the calendar and today's cards.
 *
 * Dates and times are plain local values, exactly as typed by the admin. No time zone conversion.
 */
class TC_Schedule {

	/**
	 * Events from one date up to and including another.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array[] Sorted by start.
	 */
	public static function events( $from, $to ) {
		$sessions = get_posts(
			array(
				'post_type'      => 'training_session',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			)
		);

		$events = array();
		foreach ( $sessions as $session ) {
			$base = array(
				'title'    => self::title( $session ),
				'location' => (string) get_post_meta( $session->ID, '_training_location', true ),
				'link'     => self::product_link( $session->ID ),
			);

			foreach ( self::dates( $session->ID, $from, $to ) as $slot ) {
				$events[] = array_merge( $base, $slot );
			}
		}

		usort(
			$events,
			function ( $a, $b ) {
				return strcmp( $a['date'] . $a['start'], $b['date'] . $b['start'] );
			}
		);

		return $events;
	}

	/**
	 * Date slots of one session within the range.
	 *
	 * @param int    $id   Session ID.
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array[]
	 */
	private static function dates( $id, $from, $to ) {
		$slots  = array();
		$manual = get_post_meta( $id, '_training_schedule', true );

		foreach ( is_array( $manual ) ? $manual : array() as $row ) {
			$date = self::clean_date( isset( $row['date'] ) ? $row['date'] : '' );
			if ( $date && $date >= $from && $date <= $to ) {
				$slots[] = self::slot( $date, isset( $row['time'] ) ? $row['time'] : '', isset( $row['end_time'] ) ? $row['end_time'] : '' );
			}
		}

		$rule  = get_post_meta( $id, '_training_recurring', true );
		$rule  = is_array( $rule ) ? $rule : array();
		$first = self::clean_date( isset( $rule['start_date'] ) ? $rule['start_date'] : '' );
		$last  = self::clean_date( isset( $rule['end_date'] ) ? $rule['end_date'] : '' );
		$days  = array_map( 'intval', isset( $rule['days'] ) ? (array) $rule['days'] : array() );

		if ( $first && $last && $days ) {
			$day = new DateTimeImmutable( max( $first, $from ) );
			$end = min( $last, $to );

			while ( $day->format( 'Y-m-d' ) <= $end ) {
				if ( in_array( (int) $day->format( 'w' ), $days, true ) ) {
					$slots[] = self::slot( $day->format( 'Y-m-d' ), isset( $rule['start_time'] ) ? $rule['start_time'] : '', isset( $rule['end_time'] ) ? $rule['end_time'] : '' );
				}
				$day = $day->modify( '+1 day' );
			}
		}

		return $slots;
	}

	/**
	 * One slot.
	 *
	 * @param string $date  Y-m-d.
	 * @param string $start H:i or empty.
	 * @param string $end   H:i or empty.
	 * @return array
	 */
	private static function slot( $date, $start, $end ) {
		$start = self::clean_time( $start );
		$end   = $start ? self::clean_time( $end ) : '';
		$label = self::time_label( $start );

		return array(
			'date'  => $date,
			'start' => $start,
			'end'   => $end,
			'time'  => $end ? $label . ' - ' . self::time_label( $end ) : $label,
		);
	}

	/**
	 * The session's own title. Falls back to the product name only when it has none.
	 *
	 * @param WP_Post $session Session.
	 * @return string Plain text.
	 */
	private static function title( $session ) {
		$title = trim( $session->post_title );
		if ( '' === $title ) {
			$product = absint( get_post_meta( $session->ID, '_training_product', true ) );
			$title   = $product && get_post( $product ) ? get_post( $product )->post_title : '';
		}
		return '' !== $title ? $title : __( 'Training session', 'training-calendar' );
	}

	/**
	 * Address of the linked product, if there is one that customers can open.
	 *
	 * @param int $id Session ID.
	 * @return string
	 */
	private static function product_link( $id ) {
		$product = absint( get_post_meta( $id, '_training_product', true ) );
		if ( ! $product || 'product' !== get_post_type( $product ) || 'publish' !== get_post_status( $product ) ) {
			return '';
		}
		return (string) get_permalink( $product );
	}

	/**
	 * Valid Y-m-d date or empty string.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function clean_date( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
	}

	/**
	 * Valid H:i time or empty string.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function clean_time( $value ) {
		return is_string( $value ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d/', trim( $value ), $match ) ? $match[0] : '';
	}

	/**
	 * Time for display.
	 *
	 * @param string $time H:i.
	 * @return string
	 */
	private static function time_label( $time ) {
		/* translators: PHP time format for session times. */
		return $time ? ( new DateTimeImmutable( $time ) )->format( __( 'g:i A', 'training-calendar' ) ) : '';
	}
}
