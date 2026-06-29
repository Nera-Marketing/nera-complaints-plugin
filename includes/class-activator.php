<?php
/**
 * Plugin activation and deactivation routines.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Activator
 */
class Nera_CMP_Activator {

	/**
	 * Default content for the auto-created Complaints page.
	 *
	 * Plain HTML — no Gutenberg block comments required, but they won't break
	 * anything if the block editor parses them as classic-block fallback.
	 *
	 * @return string
	 */
	protected static function default_page_content() {
		return '
<h2>Our complaints process</h2>
<p>We take all complaints seriously and aim to resolve them as quickly and fairly as possible. This page explains how to raise a complaint, what you can expect from us at each stage, and what to do if you remain dissatisfied after our final response.</p>

<h3>How to raise a complaint</h3>
<p>You can submit a complaint using the form below. Alternatively, you can email or write to us using the contact details found in our <a href="/terms-and-conditions/">Terms and Conditions</a>. All complaints are logged, tracked, and handled by a dedicated member of our team.</p>

<h3>What to include in your complaint</h3>
<p>To help us investigate quickly, please include:</p>
<ul>
<li>Your full name and contact details (email address and phone number).</li>
<li>Your order reference number, if applicable.</li>
<li>A clear description of what went wrong and when it happened.</li>
<li>Details of any steps you have already taken to resolve the issue.</li>
<li>What outcome you are seeking.</li>
</ul>

<h3>What happens next</h3>
<p>Once we receive your complaint we will review it and keep you updated throughout the process. Our target timeframes are:</p>

[nera_complaints_timeframes]

<p>If your complaint is complex and we need longer to investigate, we will contact you to explain why and give you a revised timescale.</p>

<h3>Submit your complaint</h3>
<p>Please use the form below to submit your complaint. All fields marked as required must be completed before we can begin an investigation.</p>

<!-- ADMIN: paste your Fluent Form shortcode here, e.g. [fluentform id="1"] — replace the ID with the one generated after importing the bundled complaints form via the plugin settings page. -->

<h3>If you are still not satisfied</h3>
<p>If you have received our final response and remain dissatisfied, you have the right to refer your complaint to an independent Alternative Dispute Resolution (ADR) body. Our designated ADR provider is shown below. You must refer your complaint to the ADR body within 12 months of receiving our final response.</p>

[nera_complaints_adr]

<p>Using the ADR service is free of charge to consumers. Referring a complaint to the ADR body does not affect your statutory rights.</p>
';
	}

	/**
	 * Run on plugin activation.
	 *
	 * 1. Registers the CPT and seeds taxonomy terms.
	 * 2. Flushes rewrite rules.
	 * 3. Grants custom capabilities to administrator and shop_manager roles.
	 * 4. Schedules the SLA check and retention purge cron events.
	 * 5. Auto-creates a published Complaints page (slug: complaints) when none exists.
	 */
	public static function activate() {
		// Ensure CPT + taxonomy are registered before flush / seed.
		Nera_CMP_CPT::register();
		Nera_CMP_CPT::seed_terms();
		flush_rewrite_rules();

		// ── Grant caps to roles ────────────────────────────────────────────────
		$caps  = Nera_CMP_CPT::caps();
		$roles = array( 'administrator', 'shop_manager' );

		foreach ( $roles as $role_slug ) {
			$role = get_role( $role_slug );
			if ( null === $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}

		// ── Schedule cron events ──────────────────────────────────────────────
		if ( ! wp_next_scheduled( 'nera_cmp_sla_check' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'nera_cmp_sla_check' );
		}

		if ( ! wp_next_scheduled( 'nera_cmp_purge' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'daily', 'nera_cmp_purge' );
		}

		// ── Auto-create Complaints page ────────────────────────────────────────
		$existing_page_id = (int) get_option( 'nera_cmp_page_id', 0 );

		if ( $existing_page_id > 0 ) {
			// Option already set — nothing to do.
			return;
		}

		// Check whether a page with the slug 'complaints' already exists.
		if ( null !== get_page_by_path( 'complaints' ) ) {
			// A page exists but option is missing — leave it alone; the admin
			// can link it manually.
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Complaints',
				'post_name'    => 'complaints',
				'post_content' => self::default_page_content(),
				'post_author'  => 0,
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'nera_cmp_page_id', (int) $page_id );
		}
	}

	/**
	 * Run on plugin deactivation.
	 *
	 * Clears scheduled cron hooks and flushes rewrite rules.
	 * Does NOT remove data, options, or capabilities.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'nera_cmp_sla_check' );
		wp_clear_scheduled_hook( 'nera_cmp_purge' );
		flush_rewrite_rules();
	}
}
