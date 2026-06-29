<?php
/**
 * Uninstall handler for Nera – Complaints.
 *
 * Called by WordPress when the plugin is deleted from the Plugins screen.
 * Conditionally purges all complaint data; always removes custom capabilities.
 *
 * @package Nera_Complaints
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// ---------------------------------------------------------------------------
// Conditional data purge (only if the admin opted in).
// Read raw ACF storage key — ACF stores options-page fields as options_{field_name}.
// ---------------------------------------------------------------------------
$nera_cmp_purge = get_option( 'options_nera_cmp_purge_on_uninstall' );

if ( $nera_cmp_purge ) {

	// Delete all nera_complaint posts (force = bypass trash).
	$nera_cmp_complaint_ids = get_posts(
		array(
			'post_type'      => 'nera_complaint',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $nera_cmp_complaint_ids as $nera_cmp_post_id ) {
		wp_delete_post( (int) $nera_cmp_post_id, true );
	}

	// Delete complaint_status and complaint_category terms.
	$nera_cmp_taxonomies = array( 'complaint_status', 'complaint_category' );
	foreach ( $nera_cmp_taxonomies as $nera_cmp_taxonomy ) {
		$nera_cmp_terms = get_terms(
			array(
				'taxonomy'   => $nera_cmp_taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( is_array( $nera_cmp_terms ) ) {
			foreach ( $nera_cmp_terms as $nera_cmp_term_id ) {
				wp_delete_term( (int) $nera_cmp_term_id, $nera_cmp_taxonomy );
			}
		}
	}

	// Delete known scalar options.
	delete_option( 'nera_cmp_ref_counter' );
	delete_option( 'nera_cmp_page_id' );

	// Delete all options_nera_cmp_* rows (ACF options-page storage).
	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'options_nera_cmp_%'
		)
	);

	// Clear scheduled cron events.
	wp_clear_scheduled_hook( 'nera_cmp_sla_check' );
	wp_clear_scheduled_hook( 'nera_cmp_purge' );
}

// ---------------------------------------------------------------------------
// Always remove custom complaint capabilities from administrator + shop_manager.
// ---------------------------------------------------------------------------
$nera_cmp_caps = array(
	'edit_nera_complaint',
	'read_nera_complaint',
	'delete_nera_complaint',
	'edit_nera_complaints',
	'edit_others_nera_complaints',
	'delete_nera_complaints',
	'publish_nera_complaints',
	'read_private_nera_complaints',
);

$nera_cmp_roles = array( 'administrator', 'shop_manager' );

foreach ( $nera_cmp_roles as $nera_cmp_role_name ) {
	$nera_cmp_role = get_role( $nera_cmp_role_name );
	if ( $nera_cmp_role instanceof WP_Role ) {
		foreach ( $nera_cmp_caps as $nera_cmp_cap ) {
			$nera_cmp_role->remove_cap( $nera_cmp_cap );
		}
	}
}
