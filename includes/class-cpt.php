<?php
/**
 * Training Sessions in wp-admin.
 *
 * @package Training_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post type and edit box.
 */
class TC_CPT {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_action( 'add_meta_boxes_training_session', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_training_session', array( $this, 'save_meta' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
	}

	/**
	 * Post type.
	 */
	public function register_cpt() {
		register_post_type(
			'training_session',
			array(
				'labels'    => array(
					'name'          => __( 'Training Sessions', 'training-calendar' ),
					'singular_name' => __( 'Training Session', 'training-calendar' ),
					'add_new_item'  => __( 'Add New Training Session', 'training-calendar' ),
					'edit_item'     => __( 'Edit Training Session', 'training-calendar' ),
					'search_items'  => __( 'Search Training Sessions', 'training-calendar' ),
					'not_found'     => __( 'No training sessions found.', 'training-calendar' ),
				),
				'public'    => true,
				'menu_icon' => 'dashicons-calendar',
				'supports'  => array( 'title' ),
			)
		);
	}

	/**
	 * Script for the edit screen only.
	 */
	public function scripts() {
		$screen = get_current_screen();
		if ( $screen && 'post' === $screen->base && 'training_session' === $screen->post_type ) {
			wp_enqueue_script( 'training-calendar-admin', TC_PLUGIN_URL . 'assets/js/admin.js', array(), TC_VERSION, true );
		}
	}

	/**
	 * Edit box.
	 */
	public function add_meta_boxes() {
		add_meta_box( 'training_details', __( 'Training Details', 'training-calendar' ), array( $this, 'render_meta' ), 'training_session' );
	}

	/**
	 * One manual date row.
	 *
	 * @param array $row Values.
	 */
	private function render_row( $row = array() ) {
		$row = wp_parse_args(
			$row,
			array(
				'date'     => '',
				'time'     => '',
				'end_time' => '',
			)
		);
		?>
		<div class="training-row" style="margin-bottom:6px">
			<input type="date" name="training_dates[]" value="<?php echo esc_attr( $row['date'] ); ?>" aria-label="<?php esc_attr_e( 'Date', 'training-calendar' ); ?>">
			<input type="time" name="training_times[]" value="<?php echo esc_attr( $row['time'] ); ?>" aria-label="<?php esc_attr_e( 'Start time', 'training-calendar' ); ?>">
			<input type="time" name="training_end_times[]" value="<?php echo esc_attr( $row['end_time'] ); ?>" aria-label="<?php esc_attr_e( 'End time', 'training-calendar' ); ?>">
			<button type="button" class="button-link button-link-delete tc-remove-row"><?php esc_html_e( 'Remove', 'training-calendar' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Edit box content.
	 *
	 * @param WP_Post $post Session.
	 */
	public function render_meta( $post ) {
		wp_nonce_field( 'save_training_schedule', 'training_nonce' );

		$schedule  = get_post_meta( $post->ID, '_training_schedule', true );
		$schedule  = is_array( $schedule ) && $schedule ? $schedule : array( array() );
		$recurring = get_post_meta( $post->ID, '_training_recurring', true );
		$recurring = is_array( $recurring ) ? $recurring : array();
		$selected  = array_map( 'intval', isset( $recurring['days'] ) ? (array) $recurring['days'] : array() );
		$fields    = array(
			'start_date' => array( 'date', __( 'Start Date', 'training-calendar' ) ),
			'end_date'   => array( 'date', __( 'End Date', 'training-calendar' ) ),
			'start_time' => array( 'time', __( 'Start Time', 'training-calendar' ) ),
			'end_time'   => array( 'time', __( 'End Time', 'training-calendar' ) ),
		);
		$days      = array(
			1 => __( 'Monday', 'training-calendar' ),
			2 => __( 'Tuesday', 'training-calendar' ),
			3 => __( 'Wednesday', 'training-calendar' ),
			4 => __( 'Thursday', 'training-calendar' ),
			5 => __( 'Friday', 'training-calendar' ),
			6 => __( 'Saturday', 'training-calendar' ),
			0 => __( 'Sunday', 'training-calendar' ),
		);
		?>
		<p class="description"><?php esc_html_e( 'The title above is what visitors see on the calendar.', 'training-calendar' ); ?></p>

		<h3><?php esc_html_e( 'Manual Dates', 'training-calendar' ); ?></h3>
		<div id="training-schedule-wrapper">
			<?php array_map( array( $this, 'render_row' ), array_values( $schedule ) ); ?>
		</div>
		<template id="training-row-template"><?php $this->render_row(); ?></template>
		<button type="button" class="button" id="add-training-row"><?php esc_html_e( 'Add Another Day', 'training-calendar' ); ?></button>

		<hr>
		<h3><?php esc_html_e( 'Recurring Training', 'training-calendar' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Needs a start date, an end date and at least one day.', 'training-calendar' ); ?></p>
		<?php foreach ( $fields as $key => $field ) : ?>
			<p>
				<label for="rec_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[1] ); ?></label><br>
				<input type="<?php echo esc_attr( $field[0] ); ?>" id="rec_<?php echo esc_attr( $key ); ?>" name="rec_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( isset( $recurring[ $key ] ) ? $recurring[ $key ] : '' ); ?>">
			</p>
		<?php endforeach; ?>
		<p><strong><?php esc_html_e( 'Select Days', 'training-calendar' ); ?></strong></p>
		<?php foreach ( $days as $key => $label ) : ?>
			<label><input type="checkbox" name="rec_days[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $selected, true ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
		<?php endforeach; ?>

		<hr>
		<p>
			<label for="training_location"><?php esc_html_e( 'Location', 'training-calendar' ); ?></label><br>
			<input type="text" class="regular-text" id="training_location" name="training_location" value="<?php echo esc_attr( get_post_meta( $post->ID, '_training_location', true ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Street 10, London', 'training-calendar' ); ?>">
		</p>
		<?php
		$this->render_product_field( absint( get_post_meta( $post->ID, '_training_product', true ) ) );
	}

	/**
	 * Optional product. Hidden without WooCommerce; a saved product is then left as it is.
	 *
	 * @param int $current Linked product.
	 */
	private function render_product_field( $current ) {
		if ( ! post_type_exists( 'product' ) ) {
			return;
		}

		$products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		// Keep showing a linked product that is no longer published.
		if ( $current && ! in_array( $current, wp_list_pluck( $products, 'ID' ), true ) && get_post( $current ) ) {
			$products[] = get_post( $current );
		}
		?>
		<p>
			<label for="training_product"><?php esc_html_e( 'WooCommerce Product (optional)', 'training-calendar' ); ?></label><br>
			<select id="training_product" name="training_product">
				<option value="0"><?php esc_html_e( 'None', 'training-calendar' ); ?></option>
				<?php foreach ( $products as $product ) : ?>
					<option value="<?php echo esc_attr( $product->ID ); ?>" <?php selected( $current, $product->ID ); ?>><?php echo esc_html( $product->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Save.
	 *
	 * @param int $post_id Session.
	 */
	public function save_meta( $post_id ) {
		$nonce = isset( $_POST['training_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['training_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'save_training_schedule' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$dates    = $this->posted_list( 'training_dates' );
		$times    = $this->posted_list( 'training_times' );
		$ends     = $this->posted_list( 'training_end_times' );
		$schedule = array();

		foreach ( $dates as $i => $date ) {
			$date = TC_Schedule::clean_date( $date );
			if ( $date ) {
				$schedule[] = array(
					'date'     => $date,
					'time'     => TC_Schedule::clean_time( isset( $times[ $i ] ) ? $times[ $i ] : '' ),
					'end_time' => TC_Schedule::clean_time( isset( $ends[ $i ] ) ? $ends[ $i ] : '' ),
				);
			}
		}
		update_post_meta( $post_id, '_training_schedule', $schedule );

		$days = array_values( array_intersect( range( 0, 6 ), array_map( 'intval', $this->posted_list( 'rec_days' ) ) ) );
		update_post_meta(
			$post_id,
			'_training_recurring',
			array(
				'start_date' => TC_Schedule::clean_date( $this->posted( 'rec_start_date' ) ),
				'end_date'   => TC_Schedule::clean_date( $this->posted( 'rec_end_date' ) ),
				'start_time' => TC_Schedule::clean_time( $this->posted( 'rec_start_time' ) ),
				'end_time'   => TC_Schedule::clean_time( $this->posted( 'rec_end_time' ) ),
				'days'       => $days,
			)
		);

		update_post_meta( $post_id, '_training_location', wp_slash( $this->posted( 'training_location' ) ) );

		if ( isset( $_POST['training_product'] ) ) {
			update_post_meta( $post_id, '_training_product', absint( $_POST['training_product'] ) );
		}
	}

	/**
	 * Posted text. The nonce is checked in save_meta().
	 *
	 * @param string $key Field.
	 * @return string
	 */
	private function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Posted list. The nonce is checked in save_meta().
	 *
	 * @param string $key Field.
	 * @return string[]
	 */
	private function posted_list( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		return isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? array_values( array_map( 'sanitize_text_field', wp_unslash( $_POST[ $key ] ) ) ) : array();
	}
}
