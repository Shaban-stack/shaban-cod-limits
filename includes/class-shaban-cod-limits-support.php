<?php
/**
 * Support form on the settings page.
 *
 * @package ShabanCodLimits
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lets an administrator email the developer from the settings page.
 *
 * Nothing is sent automatically. A message is only emailed when someone fills
 * in the form and clicks "Send message". It goes out through the site's own
 * email system (wp_mail), so no external service is involved.
 */
class Shaban_COD_Limits_Support {

	/**
	 * Admin-post action and nonce name.
	 */
	const ACTION = 'shaban_cod_limits_support';

	/**
	 * Where support messages are delivered.
	 */
	const EMAIL = 'sitebyshaban@gmail.com';

	/**
	 * Longest message accepted, in characters.
	 */
	const MAX_LENGTH = 5000;

	/**
	 * Hook the form handler (logged-in users only).
	 */
	public function __construct() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Topics offered in the form.
	 *
	 * @return string[] Key => label.
	 */
	public static function topics() {
		return array(
			'hiding'   => __( 'Cash on delivery is not hidden (or is hidden when it should not be)', 'shaban-cod-limits' ),
			'amount'   => __( 'The wrong amount is being compared', 'shaban-cod-limits' ),
			'settings' => __( 'A problem with the settings page', 'shaban-cod-limits' ),
			'other'    => __( 'Something else', 'shaban-cod-limits' ),
		);
	}

	/**
	 * What the optional technical details contain (shown to the user before sending).
	 *
	 * @return string[]
	 */
	public static function diagnostics_labels() {
		return array(
			__( 'Your site address', 'shaban-cod-limits' ),
			__( 'Plugin, WordPress, WooCommerce and PHP versions', 'shaban-cod-limits' ),
			__( 'Active theme name and version', 'shaban-cod-limits' ),
			__( 'Site language and store currency', 'shaban-cod-limits' ),
			__( "This plugin's own settings", 'shaban-cod-limits' ),
		);
	}

	/**
	 * Turn a status code from the redirect into a message for the page.
	 *
	 * @param string $status Status code.
	 * @return array|null Array with 'type' (ok|error) and 'text', or null.
	 */
	public static function flash( $status ) {
		$messages = array(
			'sent'   => array( 'ok', __( 'Thank you. Your message has been sent and we will reply to the email address you entered.', 'shaban-cod-limits' ) ),
			'failed' => array(
				'error',
				sprintf(
					/* translators: %s: support email address. */
					__( 'Your site could not send the email. Please email %s directly instead.', 'shaban-cod-limits' ),
					self::EMAIL
				),
			),
			'email'  => array( 'error', __( 'Please enter a valid email address so we can reply.', 'shaban-cod-limits' ) ),
			'short'  => array( 'error', __( 'Please describe the problem in a little more detail.', 'shaban-cod-limits' ) ),
			'long'   => array( 'error', __( 'That message is too long. Please keep it under 5,000 characters.', 'shaban-cod-limits' ) ),
			'wait'   => array( 'error', __( 'You just sent a message. Please wait a minute before sending another.', 'shaban-cod-limits' ) ),
		);

		if ( ! isset( $messages[ $status ] ) ) {
			return null;
		}

		return array(
			'type' => $messages[ $status ][0],
			'text' => $messages[ $status ][1],
		);
	}

	/**
	 * Handle the form post.
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'shaban-cod-limits' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ACTION, 'shaban_cod_limits_support_nonce' );

		$name    = isset( $_POST['scl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['scl_name'] ) ) : '';
		$email   = isset( $_POST['scl_email'] ) ? sanitize_email( wp_unslash( $_POST['scl_email'] ) ) : '';
		$topic   = isset( $_POST['scl_topic'] ) ? sanitize_key( wp_unslash( $_POST['scl_topic'] ) ) : 'other';
		$message = isset( $_POST['scl_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['scl_message'] ) ) : '';
		$extra   = isset( $_POST['scl_diagnostics'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['scl_diagnostics'] ) );

		$topics = self::topics();
		if ( ! isset( $topics[ $topic ] ) ) {
			$topic = 'other';
		}

		if ( ! is_email( $email ) ) {
			$this->back( 'email' );
		}

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $message ) : strlen( $message );
		if ( $length < 10 ) {
			$this->back( 'short' );
		}
		if ( $length > self::MAX_LENGTH ) {
			$this->back( 'long' );
		}

		// One message per minute per user.
		$throttle = 'shaban_cod_limits_support_' . get_current_user_id();
		if ( get_transient( $throttle ) ) {
			$this->back( 'wait' );
		}

		// Names go into a mail header, so keep only letters, numbers and simple punctuation.
		$header_name = preg_replace( '/[^\p{L}\p{N} .\'\-]/u', '', $name );
		$header_name = is_string( $header_name ) ? trim( $header_name ) : '';
		$reply_to    = '' !== $header_name ? $header_name . ' <' . $email . '>' : $email;

		$subject = sprintf( '[Shaban COD Limits] Support request (%s)', $topic );

		$body  = 'Name: ' . $name . "\n";
		$body .= 'Email: ' . $email . "\n";
		$body .= 'Topic: ' . $topic . ' - ' . $topics[ $topic ] . "\n\n";
		$body .= "Message:\n" . $message . "\n";

		if ( $extra ) {
			$body .= "\n--\nTechnical details (included by the sender)\n" . $this->diagnostics() . "\n";
		}

		$sent = wp_mail( self::EMAIL, $subject, $body, array( 'Reply-To: ' . $reply_to ) );

		if ( $sent ) {
			set_transient( $throttle, 1, MINUTE_IN_SECONDS );
		}

		$this->back( $sent ? 'sent' : 'failed' );
	}

	/**
	 * Technical details, only added when the sender ticks the box.
	 *
	 * @return string
	 */
	private function diagnostics() {
		$theme = wp_get_theme();

		$lines = array(
			'Site: ' . home_url(),
			'Plugin: ' . SHABAN_COD_LIMITS_VERSION,
			'WordPress: ' . get_bloginfo( 'version' ),
			'WooCommerce: ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : 'n/a' ),
			'PHP: ' . PHP_VERSION,
			'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'Locale: ' . get_locale(),
			'Currency: ' . ( function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'n/a' ),
			'Settings: ' . wp_json_encode( Shaban_COD_Limits_Settings::get() ),
		);

		return implode( "\n", $lines );
	}

	/**
	 * Go back to the settings page with a status message.
	 *
	 * @param string $status Status code.
	 */
	private function back( $status ) {
		$url = add_query_arg(
			array(
				'page'        => Shaban_COD_Limits_Admin::SLUG,
				'scl_support' => $status,
			),
			admin_url( 'admin.php' )
		) . '#scl-support';

		wp_safe_redirect( $url );
		exit;
	}
}
