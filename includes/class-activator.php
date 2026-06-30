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
		return '[nera_complaints_page]';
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
	 * One-time migration: replace the legacy "paste your Fluent Form shortcode"
	 * placeholder comment on the Complaints page with the [nera_complaints_form]
	 * shortcode, so the form renders without the admin editing the page.
	 *
	 * Idempotent and guarded by an option so it runs at most once. Leaves the page
	 * untouched if the admin has already customised it (no placeholder comment) or
	 * the shortcode is already present.
	 *
	 * @return void
	 */
	public static function maybe_migrate_page_form() {
		if ( get_option( 'nera_cmp_page_form_migrated' ) ) {
			return;
		}

		$page_id = (int) get_option( 'nera_cmp_page_id', 0 );
		if ( $page_id <= 0 ) {
			$page    = get_page_by_path( 'complaints' );
			$page_id = $page ? (int) $page->ID : 0;
		}

		if ( $page_id <= 0 ) {
			update_option( 'nera_cmp_page_form_migrated', 1 );
			return;
		}

		$post = get_post( $page_id );
		if ( ! $post ) {
			update_option( 'nera_cmp_page_form_migrated', 1 );
			return;
		}

		$content = (string) $post->post_content;

		// Already has the shortcode, or admin removed the placeholder — leave it.
		if ( false === strpos( $content, '[nera_complaints_form]' )
			&& preg_match( '/<!--\s*ADMIN:.*?-->/s', $content ) ) {
			$new = preg_replace( '/<!--\s*ADMIN:.*?-->/s', '[nera_complaints_form]', $content, 1 );
			if ( $new && $new !== $content ) {
				wp_update_post(
					array(
						'ID'           => $page_id,
						'post_content' => $new,
					)
				);
			}
		}

		update_option( 'nera_cmp_page_form_migrated', 1 );
	}

	/**
	 * One-time migration: replace legacy plain-HTML complaints page content with
	 * the styled [nera_complaints_page] shortcode.
	 *
	 * @return void
	 */
	public static function maybe_migrate_page_design() {
		if ( get_option( 'nera_cmp_page_design_migrated' ) ) {
			return;
		}

		$page_id = (int) get_option( 'nera_cmp_page_id', 0 );
		if ( $page_id <= 0 ) {
			$page    = get_page_by_path( 'complaints' );
			$page_id = $page ? (int) $page->ID : 0;
		}

		if ( $page_id <= 0 ) {
			update_option( 'nera_cmp_page_design_migrated', 1 );
			return;
		}

		$post = get_post( $page_id );
		if ( ! $post ) {
			update_option( 'nera_cmp_page_design_migrated', 1 );
			return;
		}

		$content = (string) $post->post_content;

		if ( has_shortcode( $content, 'nera_complaints_page' ) ) {
			update_option( 'nera_cmp_page_design_migrated', 1 );
			return;
		}

		// Only replace the plugin's default HTML layout — leave customised pages alone.
		if ( false !== strpos( $content, 'Our complaints process' ) ) {
			wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => self::default_page_content(),
				)
			);
		}

		update_option( 'nera_cmp_page_design_migrated', 1 );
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
