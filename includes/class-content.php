<?php
/**
 * Content — complaints page rendering.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the public-facing Complaints page.
 */
class Nera_CMP_Content {

	/**
	 * Render the full complaints page HTML.
	 *
	 * @return string
	 */
	public static function render_page() {
		$terms_url = self::terms_url();

		$html  = '<div class="nera-cmp-page">' . "\n";

		$html .= '<header class="nera-cmp-hero">' . "\n";
		$html .= '<p class="nera-cmp-hero__eyebrow">' . esc_html__( 'Your rights', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '<h2 class="nera-cmp-hero__title">' . esc_html__( 'Raising a complaint', 'nera-complaints' ) . '</h2>' . "\n";
		$html .= '<p class="nera-cmp-hero__lede">' . esc_html__( 'We take every complaint seriously and aim to resolve it as quickly and fairly as possible. This page explains how to raise a complaint, what happens at each stage, and what to do if you remain dissatisfied after our final response.', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '</header>' . "\n";

		$html .= '<section class="nera-cmp-section" aria-labelledby="nera-cmp-how-heading">' . "\n";
		$html .= '<h3 id="nera-cmp-how-heading" class="nera-cmp-section__title">' . esc_html__( 'How to raise a complaint', 'nera-complaints' ) . '</h3>' . "\n";
		$html .= '<p class="nera-cmp-section__intro">' . esc_html__( 'Use the form below, or contact us by email or post using the details in our Terms and Conditions. Every complaint is logged, tracked, and handled by a dedicated member of our team.', 'nera-complaints' ) . '</p>' . "\n";
		if ( $terms_url ) {
			$html .= '<p class="nera-cmp-terms-link"><a href="' . esc_url( $terms_url ) . '">' . esc_html__( 'View Terms and Conditions', 'nera-complaints' ) . '</a></p>' . "\n";
		}
		$html .= '</section>' . "\n";

		$html .= '<section class="nera-cmp-section" aria-labelledby="nera-cmp-include-heading">' . "\n";
		$html .= '<h3 id="nera-cmp-include-heading" class="nera-cmp-section__title">' . esc_html__( 'What to include', 'nera-complaints' ) . '</h3>' . "\n";
		$html .= '<p class="nera-cmp-section__intro">' . esc_html__( 'The more detail you provide, the faster we can investigate.', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '<ul class="nera-cmp-checklist">' . "\n";
		$html .= '<li class="nera-cmp-checklist__item">' . esc_html__( 'Your full name and contact details (email and phone number).', 'nera-complaints' ) . '</li>' . "\n";
		$html .= '<li class="nera-cmp-checklist__item">' . esc_html__( 'Your order reference number, if applicable.', 'nera-complaints' ) . '</li>' . "\n";
		$html .= '<li class="nera-cmp-checklist__item">' . esc_html__( 'A clear description of what went wrong and when it happened.', 'nera-complaints' ) . '</li>' . "\n";
		$html .= '<li class="nera-cmp-checklist__item">' . esc_html__( 'Any steps you have already taken to resolve the issue.', 'nera-complaints' ) . '</li>' . "\n";
		$html .= '<li class="nera-cmp-checklist__item">' . esc_html__( 'The outcome you are seeking.', 'nera-complaints' ) . '</li>' . "\n";
		$html .= '</ul>' . "\n";
		$html .= '</section>' . "\n";

		$html .= '<section class="nera-cmp-section" aria-labelledby="nera-cmp-process-heading">' . "\n";
		$html .= '<h3 id="nera-cmp-process-heading" class="nera-cmp-section__title">' . esc_html__( 'What happens next', 'nera-complaints' ) . '</h3>' . "\n";
		$html .= '<ol class="nera-cmp-process">' . "\n";
		$html .= '<li class="nera-cmp-process__step"><span class="nera-cmp-process__label">' . esc_html__( 'We receive your complaint', 'nera-complaints' ) . '</span><span class="nera-cmp-process__detail">' . esc_html__( 'Your submission is logged and assigned a reference number.', 'nera-complaints' ) . '</span></li>' . "\n";
		$html .= '<li class="nera-cmp-process__step"><span class="nera-cmp-process__label">' . esc_html__( 'We acknowledge it', 'nera-complaints' ) . '</span><span class="nera-cmp-process__detail">' . esc_html__( 'You receive confirmation with your reference and our target response times.', 'nera-complaints' ) . '</span></li>' . "\n";
		$html .= '<li class="nera-cmp-process__step"><span class="nera-cmp-process__label">' . esc_html__( 'We investigate', 'nera-complaints' ) . '</span><span class="nera-cmp-process__detail">' . esc_html__( 'A team member reviews the details and keeps you updated if we need more information.', 'nera-complaints' ) . '</span></li>' . "\n";
		$html .= '<li class="nera-cmp-process__step"><span class="nera-cmp-process__label">' . esc_html__( 'We respond', 'nera-complaints' ) . '</span><span class="nera-cmp-process__detail">' . esc_html__( 'You receive our findings and, where appropriate, the steps we will take.', 'nera-complaints' ) . '</span></li>' . "\n";
		$html .= '</ol>' . "\n";
		$html .= Nera_CMP_Shortcodes::render_timeframes();
		$html .= '<p class="nera-cmp-section__note">' . esc_html__( 'If your complaint is complex and we need longer to investigate, we will contact you to explain why and give you a revised timescale.', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '</section>' . "\n";

		$html .= '<section class="nera-cmp-section nera-cmp-section--form" aria-labelledby="nera-cmp-form-heading">' . "\n";
		$html .= '<h3 id="nera-cmp-form-heading" class="nera-cmp-section__title">' . esc_html__( 'Submit your complaint', 'nera-complaints' ) . '</h3>' . "\n";
		$html .= '<p class="nera-cmp-section__intro">' . esc_html__( 'Complete all required fields so we can begin an investigation.', 'nera-complaints' ) . '</p>' . "\n";
		$html .= '<div class="nera-cmp-form-card">' . Nera_CMP_Shortcodes::render_form() . '</div>' . "\n";
		$html .= '</section>' . "\n";

		$adr = Nera_CMP_Shortcodes::render_adr();
		if ( '' !== $adr ) {
			$html .= '<section class="nera-cmp-section nera-cmp-section--adr" aria-labelledby="nera-cmp-adr-heading">' . "\n";
			$html .= '<h3 id="nera-cmp-adr-heading" class="nera-cmp-section__title">' . esc_html__( 'If you are still not satisfied', 'nera-complaints' ) . '</h3>' . "\n";
			$html .= '<p class="nera-cmp-section__intro">' . esc_html__( 'After our final response, you may refer your complaint to an independent Alternative Dispute Resolution (ADR) body within 12 months. Using the ADR service is free of charge and does not affect your statutory rights.', 'nera-complaints' ) . '</p>' . "\n";
			$html .= $adr;
			$html .= '</section>' . "\n";
		} else {
			$html .= '<section class="nera-cmp-section nera-cmp-section--adr" aria-labelledby="nera-cmp-adr-heading">' . "\n";
			$html .= '<h3 id="nera-cmp-adr-heading" class="nera-cmp-section__title">' . esc_html__( 'If you are still not satisfied', 'nera-complaints' ) . '</h3>' . "\n";
			$html .= '<p class="nera-cmp-section__intro">' . esc_html__( 'After our final response, you may refer your complaint to an independent Alternative Dispute Resolution (ADR) body within 12 months. Using the ADR service is free of charge and does not affect your statutory rights.', 'nera-complaints' ) . '</p>' . "\n";
			$html .= '</section>' . "\n";
		}

		$html .= '</div>' . "\n";

		return $html;
	}

	/**
	 * Resolve the Terms and Conditions page permalink.
	 *
	 * @return string Empty when not found.
	 */
	protected static function terms_url() {
		$page = get_page_by_path( 'terms-and-conditions' );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return '';
		}

		$url = get_permalink( $page->ID );
		return $url ? $url : '';
	}
}
