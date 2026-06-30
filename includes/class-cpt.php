<?php
/**
 * Registers the nera_complaint Custom Post Type and its two taxonomies.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_CPT
 */
class Nera_CMP_CPT {

	const POST_TYPE           = 'nera_complaint';
	const TAX_STATUS          = 'complaint_status';
	const TAX_CATEGORY        = 'complaint_category';
	const STATUS_NEW_SLUG     = 'new';
	const CATEGORY_OTHER_SLUG = 'other';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register taxonomies and CPT.
	 *
	 * Taxonomies are registered first so WordPress can wire up the rewrite rules
	 * and admin columns in the correct order.
	 */
	public static function register() {
		// ── Complaint Status taxonomy ─────────────────────────────────────────
		register_taxonomy(
			self::TAX_STATUS,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'              => _x( 'Complaint Statuses', 'taxonomy general name', 'nera-complaints' ),
					'singular_name'     => _x( 'Complaint Status', 'taxonomy singular name', 'nera-complaints' ),
					'search_items'      => __( 'Search Complaint Statuses', 'nera-complaints' ),
					'all_items'         => __( 'All Complaint Statuses', 'nera-complaints' ),
					'edit_item'         => __( 'Edit Complaint Status', 'nera-complaints' ),
					'update_item'       => __( 'Update Complaint Status', 'nera-complaints' ),
					'add_new_item'      => __( 'Add New Complaint Status', 'nera-complaints' ),
					'new_item_name'     => __( 'New Complaint Status Name', 'nera-complaints' ),
					'menu_name'         => __( 'Complaint Statuses', 'nera-complaints' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'rewrite'           => false,
				'capabilities'      => array(
					'manage_terms' => 'edit_nera_complaints',
					'edit_terms'   => 'edit_nera_complaints',
					'delete_terms' => 'edit_nera_complaints',
					'assign_terms' => 'edit_nera_complaints',
				),
			)
		);

		// ── Complaint Category taxonomy ───────────────────────────────────────
		register_taxonomy(
			self::TAX_CATEGORY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'              => _x( 'Complaint Categories', 'taxonomy general name', 'nera-complaints' ),
					'singular_name'     => _x( 'Complaint Category', 'taxonomy singular name', 'nera-complaints' ),
					'search_items'      => __( 'Search Complaint Categories', 'nera-complaints' ),
					'all_items'         => __( 'All Complaint Categories', 'nera-complaints' ),
					'edit_item'         => __( 'Edit Complaint Category', 'nera-complaints' ),
					'update_item'       => __( 'Update Complaint Category', 'nera-complaints' ),
					'add_new_item'      => __( 'Add New Complaint Category', 'nera-complaints' ),
					'new_item_name'     => __( 'New Complaint Category Name', 'nera-complaints' ),
					'menu_name'         => __( 'Complaint Categories', 'nera-complaints' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'rewrite'           => false,
				'capabilities'      => array(
					'manage_terms' => 'edit_nera_complaints',
					'edit_terms'   => 'edit_nera_complaints',
					'delete_terms' => 'edit_nera_complaints',
					'assign_terms' => 'edit_nera_complaints',
				),
			)
		);

		// ── nera_complaint CPT ────────────────────────────────────────────────
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => _x( 'Complaints', 'post type general name', 'nera-complaints' ),
					'singular_name'      => _x( 'Complaint', 'post type singular name', 'nera-complaints' ),
					'add_new'            => __( 'Add New', 'nera-complaints' ),
					'add_new_item'       => __( 'Add New Complaint', 'nera-complaints' ),
					'edit_item'          => __( 'Edit Complaint', 'nera-complaints' ),
					'new_item'           => __( 'New Complaint', 'nera-complaints' ),
					'view_item'          => __( 'View Complaint', 'nera-complaints' ),
					'view_items'         => __( 'View Complaints', 'nera-complaints' ),
					'search_items'       => __( 'Search Complaints', 'nera-complaints' ),
					'not_found'          => __( 'No complaints found.', 'nera-complaints' ),
					'not_found_in_trash' => __( 'No complaints found in Trash.', 'nera-complaints' ),
					'all_items'          => __( 'All Complaints', 'nera-complaints' ),
					'archives'           => __( 'Complaint Archives', 'nera-complaints' ),
					'menu_name'          => __( 'Complaints', 'nera-complaints' ),
					'name_admin_bar'     => _x( 'Complaint', 'add new on admin bar', 'nera-complaints' ),
				),
				'description'         => __( 'Customer complaint records managed by the Nera Complaints plugin.', 'nera-complaints' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-feedback',
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'capability_type'     => array( 'nera_complaint', 'nera_complaints' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'create_posts' => 'do_not_allow',
				),
				'taxonomies'          => array( self::TAX_STATUS, self::TAX_CATEGORY ),
			)
		);
	}

	/**
	 * Default term sets for the two taxonomies.
	 *
	 * Returns a map of taxonomy => [ label => slug ] pairs.
	 *
	 * @return array {
	 *   @type array $status   Label-to-slug map for complaint_status terms.
	 *   @type array $category Label-to-slug map for complaint_category terms.
	 * }
	 */
	public static function default_terms() {
		return array(
			'status'   => array(
				'New'          => 'new',
				'Read'         => 'read',
				'Acknowledged' => 'acknowledged',
				'In Progress'  => 'in-progress',
				'Resolved'     => 'resolved',
				'Escalated'    => 'escalated',
				'Closed'       => 'closed',
				'Trashed'      => 'trashed',
			),
			'category' => array(
				'Payment'   => 'payment',
				'Prize'     => 'prize',
				'Conduct'   => 'conduct',
				'Technical' => 'technical',
				'Other'     => 'other',
			),
		);
	}

	/**
	 * Idempotently insert all default terms.
	 *
	 * Safe to call on every activation; term_exists() guards against duplicates.
	 */
	public static function seed_terms() {
		$defaults = self::default_terms();

		$taxonomy_map = array(
			'status'   => self::TAX_STATUS,
			'category' => self::TAX_CATEGORY,
		);

		foreach ( $taxonomy_map as $group => $taxonomy ) {
			foreach ( $defaults[ $group ] as $label => $slug ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term(
						$label,
						$taxonomy,
						array( 'slug' => $slug )
					);
				}
			}
		}
	}

	/**
	 * Ensure a specific term exists, re-seeding all defaults if it is absent.
	 *
	 * Used by the Fluent Bridge and Record classes as a lazy re-seed helper
	 * to recover from accidental term deletion without requiring a full
	 * re-activation.
	 *
	 * @param string $slug     Term slug to check.
	 * @param string $taxonomy Taxonomy to check within.
	 */
	public static function ensure_term( $slug, $taxonomy ) {
		if ( ! term_exists( $slug, $taxonomy ) ) {
			self::seed_terms();
		}
	}

	/**
	 * The 8 role capabilities used by this plugin.
	 *
	 * Exposes a single source of truth consumed by the Activator (grant on
	 * activation) and uninstall.php (revoke on uninstall).
	 *
	 * Note: create_* is intentionally absent — new complaints are created only
	 * programmatically via the Fluent Form bridge (create_posts => do_not_allow).
	 *
	 * @return string[]
	 */
	public static function caps() {
		return array(
			'edit_nera_complaint',
			'read_nera_complaint',
			'delete_nera_complaint',
			'edit_nera_complaints',
			'edit_others_nera_complaints',
			'delete_nera_complaints',
			'publish_nera_complaints',
			'read_private_nera_complaints',
		);
	}
}
