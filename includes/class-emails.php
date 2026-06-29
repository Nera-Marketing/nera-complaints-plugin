<?php
/**
 * Email notifications for the complaints plugin.
 *
 * Sends an acknowledgement to the customer and a notification to staff
 * whenever a new complaint record is created, and a digest email when
 * complaints become overdue.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Emails
 */
class Nera_CMP_Emails {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action(
			'nera_cmp_complaint_created',
			array( __CLASS__, 'on_created' ),
			10,
			2
		);
	}

	// ── Public hook callbacks ─────────────────────────────────────────────────

	/**
	 * Fired when a new complaint record is created.
	 *
	 * Sends an acknowledgement to the customer (if a valid email is available)
	 * and a notification to the configured staff address.
	 *
	 * @param int   $post_id Complaint post ID.
	 * @param array $data    Data array originally passed to Nera_CMP_Record::create().
	 */
	public static function on_created( $post_id, $data ) {
		$post_id = (int) $post_id;

		// Build the token map from post meta + settings.
		// Includes all fields consumed by either email template.
		$tokens = array(
			'reference'      => (string) get_post_meta( $post_id, '_nera_cmp_reference', true ),
			'customer_name'  => (string) get_post_meta( $post_id, '_nera_cmp_customer_name', true ),
			'customer_email' => (string) get_post_meta( $post_id, '_nera_cmp_customer_email', true ),
			'customer_phone' => (string) get_post_meta( $post_id, '_nera_cmp_customer_phone', true ),
			'ack_days'       => (int) Nera_CMP_Settings::ack_days(),
			'response_days'  => (int) Nera_CMP_Settings::response_days(),
			'adr_name'       => (string) Nera_CMP_Settings::adr_name(),
			'adr_url'        => (string) Nera_CMP_Settings::adr_url(),
			'adr_email'      => (string) Nera_CMP_Settings::adr_email(),
			'adr_phone'      => (string) Nera_CMP_Settings::adr_phone(),
			'site_name'      => (string) get_bloginfo( 'name' ),
			'order_ref'      => (string) get_post_meta( $post_id, '_nera_cmp_order_ref', true ),
			'message'        => (string) get_post_meta( $post_id, '_nera_cmp_message', true ),
			'category'       => (string) isset( $data['category'] ) ? $data['category'] : '',
			'edit_link'      => (string) get_edit_post_link( $post_id, '' ),
		);

		/**
		 * Filter the token map before emails are sent.
		 *
		 * @param array $tokens  Associative array of template tokens.
		 * @param int   $post_id Complaint post ID.
		 * @param array $data    Original create() data array.
		 */
		$tokens = apply_filters( 'nera_cmp_email_tokens', $tokens, $post_id, $data );

		// ── Acknowledgement to customer ───────────────────────────────────────
		$customer_email = (string) get_post_meta( $post_id, '_nera_cmp_customer_email', true );

		if ( is_email( $customer_email ) ) {
			$ack_subject = sanitize_text_field(
				sprintf(
					/* translators: %1$s: site name, %2$s: complaint reference */
					__( '[%1$s] Complaint received – %2$s', 'nera-complaints' ),
					$tokens['site_name'],
					$tokens['reference']
				)
			);

			$ack_body = self::render_template( 'email-acknowledgement', $tokens );

			if ( '' !== $ack_body ) {
				self::send_html( $customer_email, $ack_subject, $ack_body );
			}
		}

		// ── Staff notification ────────────────────────────────────────────────
		$notify_email = Nera_CMP_Settings::notify_email();

		if ( is_email( $notify_email ) ) {
			$notify_subject = sanitize_text_field(
				sprintf(
					/* translators: %1$s: complaint reference */
					__( 'New complaint received – %s', 'nera-complaints' ),
					$tokens['reference']
				)
			);

			$notify_body = self::render_template( 'email-notification', $tokens );

			if ( '' !== $notify_body ) {
				self::send_html( $notify_email, $notify_subject, $notify_body );
			}
		}
	}

	/**
	 * Send a digest email to staff listing overdue complaints.
	 *
	 * @param array $list Array of arrays, each with at minimum 'post_id' and 'reference'.
	 */
	public static function send_overdue_digest( array $list ) {
		if ( empty( $list ) ) {
			return;
		}

		$notify_email = Nera_CMP_Settings::notify_email();

		if ( ! is_email( $notify_email ) ) {
			return;
		}

		$site_name = (string) get_bloginfo( 'name' );

		$subject = sanitize_text_field(
			sprintf(
				/* translators: %s: site name */
				__( '[%s] Overdue complaints digest', 'nera-complaints' ),
				$site_name
			)
		);

		// Build a simple HTML list.
		$rows = '';
		foreach ( $list as $item ) {
			$ref       = esc_html( isset( $item['reference'] ) ? (string) $item['reference'] : '' );
			$edit_url  = isset( $item['post_id'] ) ? get_edit_post_link( (int) $item['post_id'], '' ) : '';
			$edit_link = $edit_url
				? '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'nera-complaints' ) . '</a>'
				: '';
			$rows .= '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;">'
				. $ref
				. '</td><td style="padding:6px 12px;border-bottom:1px solid #eee;">'
				. $edit_link
				. '</td></tr>';
		}

		$body = '<!DOCTYPE html><html><body style="font-family:sans-serif;color:#333;">'
			. '<h2 style="color:#c0392b;">' . esc_html__( 'Overdue Complaints', 'nera-complaints' ) . '</h2>'
			. '<p>' . esc_html(
				sprintf(
					/* translators: %d: number of overdue complaints */
					_n(
						'The following %d complaint is overdue and requires attention:',
						'The following %d complaints are overdue and require attention:',
						count( $list ),
						'nera-complaints'
					),
					count( $list )
				)
			) . '</p>'
			. '<table style="border-collapse:collapse;width:100%;">'
			. '<thead><tr>'
			. '<th style="text-align:left;padding:6px 12px;background:#f5f5f5;">' . esc_html__( 'Reference', 'nera-complaints' ) . '</th>'
			. '<th style="text-align:left;padding:6px 12px;background:#f5f5f5;">' . esc_html__( 'Action', 'nera-complaints' ) . '</th>'
			. '</tr></thead>'
			. '<tbody>' . $rows . '</tbody>'
			. '</table>'
			. '</body></html>';

		self::send_html( $notify_email, $subject, $body );
	}

	// ── Private helpers ───────────────────────────────────────────────────────

	/**
	 * Render a PHP email template to a string.
	 *
	 * Supports theme overrides: a file at `{theme}/nera-complaints/{name}.php`
	 * takes precedence over the plugin's bundled template.
	 *
	 * @param string $name Template name without ".php" (e.g. 'email-acknowledgement').
	 * @param array  $vars Variables to extract into template scope.
	 * @return string Rendered HTML, or empty string on failure.
	 */
	private static function render_template( $name, array $vars ) {
		// Allow theme override.
		$theme_file = locate_template( array( 'nera-complaints/' . $name . '.php' ) );

		if ( $theme_file ) {
			$template_file = $theme_file;
		} else {
			$template_file = NERA_CMP_PLUGIN_DIR . 'templates/' . $name . '.php';
		}

		if ( ! file_exists( $template_file ) ) {
			return '';
		}

		ob_start();
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- intentional template pattern.
		extract( $vars, EXTR_SKIP );
		include $template_file;
		return (string) ob_get_clean();
	}

	/**
	 * Send an HTML email.
	 *
	 * Sets and removes the `wp_mail_content_type` filter inline to avoid
	 * permanently changing the global mail content type. Uses a finally block
	 * to guarantee the filter is removed even on exception.
	 *
	 * @param string $to      Recipient email address (validated before calling).
	 * @param string $subject Email subject (must be pre-sanitized with sanitize_text_field).
	 * @param string $body    HTML email body.
	 */
	private static function send_html( $to, $subject, $body ) {
		if ( ! is_email( $to ) ) {
			return;
		}

		$site_name   = (string) get_bloginfo( 'name' );
		$admin_email = (string) get_option( 'admin_email', '' );
		$from_header = 'From: ' . $site_name . ' <' . $admin_email . '>';

		$content_type_filter = static function () {
			return 'text/html';
		};

		add_filter( 'wp_mail_content_type', $content_type_filter );

		try {
			wp_mail( $to, $subject, $body, array( $from_header ) );
		} finally {
			remove_filter( 'wp_mail_content_type', $content_type_filter );
		}
	}
}
