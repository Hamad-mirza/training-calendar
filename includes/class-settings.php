<?php
/**
 * Settings.
 *
 * @package Training_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Training Sessions > Settings.
 */
class TC_Settings {

	const OPTION = 'tc_settings';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Read a setting.
	 *
	 * @param string $key Setting.
	 * @return bool
	 */
	public static function get( $key ) {
		$defaults = array(
			'calendar_links' => 0, // As the README describes: events on the calendar are not clickable.
			'card_links'     => 1, // Today's cards keep their "View / Book" button.
			'allday_cards'   => 1, // Week and day views keep the summary card at the top.
		);
		$saved    = get_option( self::OPTION );
		$values   = array_merge( $defaults, is_array( $saved ) ? $saved : array() );
		return ! empty( $values[ $key ] );
	}

	/**
	 * Menu.
	 */
	public function menu() {
		add_submenu_page( 'edit.php?post_type=training_session', __( 'Training Calendar settings', 'training-calendar' ), __( 'Settings', 'training-calendar' ), 'manage_options', 'tc-settings', array( $this, 'render' ) );
	}

	/**
	 * Setting.
	 */
	public function register() {
		register_setting(
			'tc_settings',
			self::OPTION,
			array(
				'sanitize_callback' => function ( $input ) {
					$out = array();
					foreach ( array( 'calendar_links', 'card_links', 'allday_cards' ) as $key ) {
						$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
					}
					return $out;
				},
			)
		);
	}

	/**
	 * Screen.
	 */
	public function render() {
		$rows = array(
			'calendar_links' => array( __( 'Calendar', 'training-calendar' ), __( 'Clicking a session opens its linked product', 'training-calendar' ) ),
			'card_links'     => array( __( 'Today’s sessions', 'training-calendar' ), __( 'Show a “View / Book” button on sessions that have a product', 'training-calendar' ) ),
			'allday_cards'   => array( __( 'Week and day views', 'training-calendar' ), __( 'Also show each session as a card in the all-day row at the top', 'training-calendar' ) ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Training Calendar settings', 'training-calendar' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'tc_settings' ); ?>
				<table class="form-table">
					<?php foreach ( $rows as $key => $row ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $row[0] ); ?></th>
							<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION . "[$key]" ); ?>" value="1" <?php checked( self::get( $key ) ); ?>> <?php echo esc_html( $row[1] ); ?></label></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
			<p><?php esc_html_e( 'Shortcodes: [training_calendar] shows the calendar, [todays_training_events] shows today’s sessions.', 'training-calendar' ); ?></p>
		</div>
		<?php
	}
}
