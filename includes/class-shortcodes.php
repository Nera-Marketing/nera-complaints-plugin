<?php
/**
 * Shortcodes: complaints page, timeframes, ADR, and form.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Shortcodes
 */
class Nera_CMP_Shortcodes {

	/**
	 * Register shortcodes.
	 */
	public static function init() {
		add_shortcode( 'nera_complaints_page', array( __CLASS__, 'render_page' ) );
		add_shortcode( 'nera_complaints_timeframes', array( __CLASS__, 'render_timeframes' ) );
		add_shortcode( 'nera_complaints_adr', array( __CLASS__, 'render_adr' ) );
		add_shortcode( 'nera_complaints_form', array( __CLASS__, 'render_form' ) );
	}

	/**
	 * [nera_complaints_page]
	 *
	 * Renders the full styled complaints page.
	 *
	 * @return string
	 */
	public static function render_page() {
		Nera_CMP_Assets::enqueue_styles();
		return Nera_CMP_Content::render_page();
	}

	/**
	 * [nera_complaints_form]
	 *
	 * Renders the Fluent Form linked in Settings.
	 *
	 * @return string
	 */
	public static function render_form() {
		Nera_CMP_Assets::enqueue_styles();

		$form_id = (int) Nera_CMP_Settings::form_id();

		$is_admin_user = function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );

		$notice = static function ( $msg ) use ( $is_admin_user ) {
			if ( ! $is_admin_user ) {
				return '';
			}
			return '<div class="nera-cmp-form-notice" role="alert">' . esc_html( $msg ) . '</div>';
		};

		if ( ! Nera_CMP_Settings::is_enabled() ) {
			return $notice( __( 'Complaints feature is disabled (Theme Settings → Nera Features → Complaints).', 'nera-complaints' ) );
		}

		if ( $form_id <= 0 ) {
			return $notice( __( 'No complaints form is linked yet. Set it under Theme Settings → Nera Features → Complaints, or click Import Form.', 'nera-complaints' ) );
		}

		if ( ! function_exists( 'do_shortcode' ) || ! shortcode_exists( 'fluentform' ) ) {
			return $notice( __( 'Fluent Forms is not active, so the complaints form cannot be displayed.', 'nera-complaints' ) );
		}

		return do_shortcode( '[fluentform id="' . $form_id . '"]' );
	}

	/**
	 * [nera_complaints_timeframes class=""]
	 *
	 * SLA acknowledgement and response timeframes.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_timeframes( $atts = array() ) {
		Nera_CMP_Assets::enqueue_styles();

		$atts = shortcode_atts(
			array( 'class' => '' ),
			$atts,
			'nera_complaints_timeframes'
		);

		$ack_days      = (int) Nera_CMP_Settings::ack_days();
		$response_days = (int) Nera_CMP_Settings::response_days();
		$extra_class   = '' !== $atts['class'] ? ' ' . sanitize_html_class( $atts['class'] ) : '';

		$ack_unit = 1 === $ack_days
			? esc_html__( 'working day', 'nera-complaints' )
			: esc_html__( 'working days', 'nera-complaints' );

		$response_unit = 1 === $response_days
			? esc_html__( 'working day', 'nera-complaints' )
			: esc_html__( 'working days', 'nera-complaints' );

		$html  = '<div class="nera-cmp-sla' . esc_attr( $extra_class ) . '">' . "\n";
		$html .= '<div class="nera-cmp-sla__grid">' . "\n";

		$html .= '<div class="nera-cmp-sla__item">' . "\n";
		$html .= '<span class="nera-cmp-sla__value">' . esc_html( (string) $ack_days ) . '</span>' . "\n";
		$html .= '<span class="nera-cmp-sla__unit">' . esc_html( $ack_unit ) . '</span>' . "\n";
		$html .= '<span class="nera-cmp-sla__label">' . esc_html__( 'Acknowledgement', 'nera-complaints' ) . '</span>' . "\n";
		$html .= '</div>' . "\n";

		$html .= '<div class="nera-cmp-sla__item">' . "\n";
		$html .= '<span class="nera-cmp-sla__value">' . esc_html( (string) $response_days ) . '</span>' . "\n";
		$html .= '<span class="nera-cmp-sla__unit">' . esc_html( $response_unit ) . '</span>' . "\n";
		$html .= '<span class="nera-cmp-sla__label">' . esc_html__( 'Full response', 'nera-complaints' ) . '</span>' . "\n";
		$html .= '</div>' . "\n";

		$html .= '</div>' . "\n";

		/* translators: 1: acknowledgement days, 2: response days */
		$summary = sprintf(
			esc_html__( 'We aim to acknowledge your complaint within %1$d working %2$s and provide a full response within %3$d working %4$s.', 'nera-complaints' ),
			$ack_days,
			1 === $ack_days ? esc_html__( 'day', 'nera-complaints' ) : esc_html__( 'days', 'nera-complaints' ),
			$response_days,
			1 === $response_days ? esc_html__( 'day', 'nera-complaints' ) : esc_html__( 'days', 'nera-complaints' )
		);

		$html .= '<p class="nera-cmp-sla__summary">' . $summary . '</p>' . "\n";
		$html .= '</div>' . "\n";

		return $html;
	}

	/**
	 * [nera_complaints_adr]
	 *
	 * ADR provider contact block.
	 *
	 * @return string Empty when no ADR details are configured.
	 */
	public static function render_adr() {
		Nera_CMP_Assets::enqueue_styles();

		$name  = Nera_CMP_Settings::adr_name();
		$url   = Nera_CMP_Settings::adr_url();
		$email = Nera_CMP_Settings::adr_email();
		$phone = Nera_CMP_Settings::adr_phone();

		if ( '' === $name && '' === $url && '' === $email && '' === $phone ) {
			return '';
		}

		$html  = '<div class="nera-cmp-adr-card">' . "\n";
		$html .= '<p class="nera-cmp-adr-card__heading">' . esc_html__( 'Independent dispute resolution provider', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '<dl class="nera-cmp-adr-card__details">' . "\n";

		if ( '' !== $name ) {
			$html .= '<div class="nera-cmp-adr-card__row"><dt>' . esc_html__( 'Provider', 'nera-complaints' ) . '</dt><dd>' . esc_html( $name ) . '</dd></div>' . "\n";
		}

		if ( '' !== $url ) {
			$html .= '<div class="nera-cmp-adr-card__row"><dt>' . esc_html__( 'Website', 'nera-complaints' ) . '</dt><dd><a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></dd></div>' . "\n";
		}

		if ( '' !== $email ) {
			$obfuscated = antispambot( $email );
			$html      .= '<div class="nera-cmp-adr-card__row"><dt>' . esc_html__( 'Email', 'nera-complaints' ) . '</dt><dd><a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . $obfuscated . '</a></dd></div>' . "\n";
		}

		if ( '' !== $phone ) {
			$html .= '<div class="nera-cmp-adr-card__row"><dt>' . esc_html__( 'Phone', 'nera-complaints' ) . '</dt><dd><a href="tel:' . esc_attr( preg_replace( '/\s+/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></dd></div>' . "\n";
		}

		$html .= '</dl>' . "\n";
		$html .= '</div>' . "\n";

		return $html;
	}
}
