<?php
/**
 * Shortcodes: [nera_complaints_timeframes] and [nera_complaints_adr].
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Shortcodes
 */
class Nera_CMP_Shortcodes {

	/**
	 * Register both shortcodes.
	 */
	public static function init() {
		add_shortcode( 'nera_complaints_timeframes', array( __CLASS__, 'render_timeframes' ) );
		add_shortcode( 'nera_complaints_adr', array( __CLASS__, 'render_adr' ) );
	}

	/**
	 * [nera_complaints_timeframes class=""]
	 *
	 * Returns a <div> containing a plain-English sentence describing the
	 * acknowledgement and full-response SLA timeframes configured in Settings.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML string.
	 */
	public static function render_timeframes( $atts ) {
		$atts = shortcode_atts(
			array( 'class' => '' ),
			$atts,
			'nera_complaints_timeframes'
		);

		$ack_days      = (int) Nera_CMP_Settings::ack_days();
		$response_days = (int) Nera_CMP_Settings::response_days();

		$extra_class = '' !== $atts['class'] ? ' ' . sanitize_html_class( $atts['class'] ) : '';

		/* translators: 1: number of working days to acknowledge, 2: number of working days for full response */
		$sentence = sprintf(
			esc_html__( 'We aim to acknowledge your complaint within %1$d working %2$s and to provide a full response within %3$d working %4$s.', 'nera-complaints' ),
			$ack_days,
			/* translators: singular/plural working day label for acknowledgement */
			1 === $ack_days ? esc_html__( 'day', 'nera-complaints' ) : esc_html__( 'days', 'nera-complaints' ),
			$response_days,
			/* translators: singular/plural working day label for response */
			1 === $response_days ? esc_html__( 'day', 'nera-complaints' ) : esc_html__( 'days', 'nera-complaints' )
		);

		return '<div class="nera-cmp-timeframes' . esc_attr( $extra_class ) . '">' . $sentence . '</div>';
	}

	/**
	 * [nera_complaints_adr]
	 *
	 * Returns the ADR provider contact block. Each piece of information is shown
	 * on its own line. Empty fields are omitted. Returns an empty string when
	 * all four fields (name, URL, email, phone) are blank.
	 *
	 * @return string HTML string, or '' when no ADR details are configured.
	 */
	public static function render_adr() {
		$name  = Nera_CMP_Settings::adr_name();
		$url   = Nera_CMP_Settings::adr_url();
		$email = Nera_CMP_Settings::adr_email();
		$phone = Nera_CMP_Settings::adr_phone();

		// Return nothing when all fields are empty.
		if ( '' === $name && '' === $url && '' === $email && '' === $phone ) {
			return '';
		}

		$lines = array();

		if ( '' !== $name ) {
			$lines[] = '<strong>' . esc_html( $name ) . '</strong>';
		}

		if ( '' !== $url ) {
			$lines[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>';
		}

		if ( '' !== $email ) {
			// antispambot obfuscates the address in the href and label.
			$obfuscated = antispambot( $email );
			$lines[]    = '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . $obfuscated . '</a>';
		}

		if ( '' !== $phone ) {
			$lines[] = esc_html( $phone );
		}

		return '<div class="nera-cmp-adr">' . implode( '<br>', $lines ) . '</div>';
	}
}
