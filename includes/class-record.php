<?php
/**
 * Record creation and retrieval for nera_complaint posts.
 *
 * Handles idempotency, meta storage, taxonomy assignment, SLA kick-off,
 * initial audit note, and the creation action hook.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Record
 */
class Nera_CMP_Record {

	/**
	 * Create a new complaint post from raw submission data.
	 *
	 * @param array $data {
	 *   @type string $name            Customer full name.
	 *   @type string $email           Customer email address.
	 *   @type string $phone           Customer phone number.
	 *   @type string $order_ref       Order / competition reference.
	 *   @type string $message         Complaint message body.
	 *   @type string $category        Raw category label or slug.
	 *   @type int    $fluent_form_id  Fluent Form ID.
	 *   @type int    $fluent_entry_id Fluent Form entry ID (idempotency key).
	 *   @type string $source          Originating source, e.g. 'fluentform'.
	 *   @type array  $raw             Optional raw payload for debugging.
	 * }
	 * @return int|WP_Error New post ID on success, WP_Error on failure.
	 */
	public static function create( array $data ): int|\WP_Error {

		// ------------------------------------------------------------------
		// 1. Idempotency check: if a fluent_entry_id was supplied and a post
		//    already carries it, return that existing post's ID.
		// ------------------------------------------------------------------
		$fluent_entry_id = isset( $data['fluent_entry_id'] ) ? absint( $data['fluent_entry_id'] ) : 0;

		if ( $fluent_entry_id > 0 ) {
			$existing = get_posts(
				array(
					'post_type'      => self::post_type(),
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => array(
						array(
							'key'   => '_nera_cmp_fluent_entry_id',
							'value' => $fluent_entry_id,
						),
					),
				)
			);
			if ( ! empty( $existing ) ) {
				return (int) $existing[0];
			}
		}

		// ------------------------------------------------------------------
		// 2. Sanitize inputs.
		// ------------------------------------------------------------------
		$name      = sanitize_text_field( $data['name'] ?? '' );
		$email     = sanitize_email( $data['email'] ?? '' );
		$phone     = sanitize_text_field( $data['phone'] ?? '' );
		$order_ref = sanitize_text_field( $data['order_ref'] ?? '' );
		$message   = sanitize_textarea_field( $data['message'] ?? '' );
		$category  = sanitize_text_field( $data['category'] ?? '' );
		$source    = sanitize_text_field( $data['source'] ?? '' );
		$fluent_form_id = isset( $data['fluent_form_id'] ) ? absint( $data['fluent_form_id'] ) : 0;
		$raw_json  = isset( $data['raw'] ) && is_array( $data['raw'] )
			? wp_json_encode( $data['raw'] )
			: '';

		// ------------------------------------------------------------------
		// 3. Generate reference number.
		// ------------------------------------------------------------------
		$ref = Nera_CMP_Reference::next();

		// ------------------------------------------------------------------
		// 4. Build post title.
		// ------------------------------------------------------------------
		$title_subject = $name ?: ( $email ?: __( 'Complaint', 'nera-complaints' ) );
		$post_title    = $ref['reference'] . ' — ' . $title_subject;

		// ------------------------------------------------------------------
		// 5. Insert post.
		// ------------------------------------------------------------------
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::post_type(),
				'post_status' => 'private',
				'post_title'  => $post_title,
				'post_author' => 0,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// ------------------------------------------------------------------
		// 6. Save all meta keys (none autoloaded).
		// ------------------------------------------------------------------
		$received_at = current_time( 'timestamp' );

		$meta = array(
			'_nera_cmp_reference'       => $ref['reference'],
			'_nera_cmp_seq'             => $ref['seq'],
			'_nera_cmp_customer_name'   => $name,
			'_nera_cmp_customer_email'  => $email,
			'_nera_cmp_customer_phone'  => $phone,
			'_nera_cmp_order_ref'       => $order_ref,
			'_nera_cmp_message'         => $message,
			'_nera_cmp_fluent_form_id'  => $fluent_form_id,
			'_nera_cmp_fluent_entry_id' => $fluent_entry_id,
			'_nera_cmp_source'          => $source,
			'_nera_cmp_received_at'     => $received_at,
			'_nera_cmp_overdue_emailed' => '',
		);

		if ( '' !== $raw_json ) {
			$meta['_nera_cmp_raw'] = $raw_json;
		}

		foreach ( $meta as $key => $value ) {
			add_post_meta( $post_id, $key, $value, true ); // unique=true; no autoload default.
		}

		// ------------------------------------------------------------------
		// 7. Assign taxonomy terms.
		// ------------------------------------------------------------------
		// Status → 'new'.
		$status_tax = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_STATUS : 'complaint_status';
		$status_slug = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::STATUS_NEW_SLUG : 'new';

		if ( class_exists( 'Nera_CMP_CPT' ) ) {
			Nera_CMP_CPT::ensure_term( $status_slug, $status_tax );
		}
		wp_set_object_terms( $post_id, $status_slug, $status_tax );

		// Category → case-insensitive match, fallback to 'other'.
		$category_tax   = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_CATEGORY : 'complaint_category';
		$category_slug  = self::resolve_category_slug( $category, $category_tax );
		wp_set_object_terms( $post_id, $category_slug, $category_tax );

		// ------------------------------------------------------------------
		// 8. SLA kick-off.
		// ------------------------------------------------------------------
		Nera_CMP_SLA::on_complaint_created( $post_id, $received_at );

		// ------------------------------------------------------------------
		// 9. Insert initial audit note as a comment.
		// ------------------------------------------------------------------
		wp_insert_comment(
			array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => __( 'Complaint received', 'nera-complaints' ),
				'comment_type'     => 'nera_cmp_note',
				'user_id'          => 0,
				'comment_approved' => 1,
			)
		);

		// ------------------------------------------------------------------
		// 10. Fire the creation action.
		// ------------------------------------------------------------------
		do_action( 'nera_cmp_complaint_created', $post_id, $data );

		return $post_id;
	}

	/**
	 * Retrieve a complaint's record fields by post ID.
	 *
	 * @param int $post_id The nera_complaint post ID.
	 * @return array Associative array of field values.
	 */
	public static function get( int $post_id ): array {
		return array(
			'post_id'          => $post_id,
			'reference'        => (string) get_post_meta( $post_id, '_nera_cmp_reference', true ),
			'seq'              => (int)    get_post_meta( $post_id, '_nera_cmp_seq', true ),
			'customer_name'    => (string) get_post_meta( $post_id, '_nera_cmp_customer_name', true ),
			'customer_email'   => (string) get_post_meta( $post_id, '_nera_cmp_customer_email', true ),
			'customer_phone'   => (string) get_post_meta( $post_id, '_nera_cmp_customer_phone', true ),
			'order_ref'        => (string) get_post_meta( $post_id, '_nera_cmp_order_ref', true ),
			'message'          => (string) get_post_meta( $post_id, '_nera_cmp_message', true ),
			'fluent_form_id'   => (int)    get_post_meta( $post_id, '_nera_cmp_fluent_form_id', true ),
			'fluent_entry_id'  => (int)    get_post_meta( $post_id, '_nera_cmp_fluent_entry_id', true ),
			'source'           => (string) get_post_meta( $post_id, '_nera_cmp_source', true ),
			'received_at'      => (int)    get_post_meta( $post_id, '_nera_cmp_received_at', true ),
			'ack_due'          => (int)    get_post_meta( $post_id, '_nera_cmp_ack_due', true ),
			'response_due'     => (int)    get_post_meta( $post_id, '_nera_cmp_response_due', true ),
			'overdue_emailed'  => (string) get_post_meta( $post_id, '_nera_cmp_overdue_emailed', true ),
			'status_changed_at'  => (int)  get_post_meta( $post_id, '_nera_cmp_status_changed_at', true ),
			'status_changed_by'  => (int)  get_post_meta( $post_id, '_nera_cmp_status_changed_by', true ),
		);
	}

	/**
	 * Find a complaint post ID by its originating Fluent Forms entry ID.
	 *
	 * @param int $entry_id Fluent Forms submission/entry ID.
	 * @return int Complaint post ID, or 0 when not found.
	 */
	public static function find_by_entry( int $entry_id ): int {
		if ( $entry_id <= 0 ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'      => self::post_type(),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_nera_cmp_fluent_entry_id',
						'value' => $entry_id,
					),
				),
			)
		);
		return ! empty( $ids ) ? (int) $ids[0] : 0;
	}

	/**
	 * Current complaint_status slug for a post ('' when none).
	 *
	 * @param int $post_id Complaint post ID.
	 * @return string
	 */
	public static function current_status( int $post_id ): string {
		$tax   = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_STATUS : 'complaint_status';
		$terms = wp_get_object_terms( $post_id, $tax, array( 'fields' => 'slugs' ) );
		return ( is_array( $terms ) && ! empty( $terms ) ) ? (string) $terms[0] : '';
	}

	/**
	 * Set a complaint's status, logging an audit note when it actually changes.
	 *
	 * @param int    $post_id  Complaint post ID.
	 * @param string $new_slug Target complaint_status slug (term is auto-created if missing).
	 * @param string $context  Optional suffix appended to the audit note (e.g. provenance).
	 * @return bool True when the status changed, false otherwise.
	 */
	public static function set_status( int $post_id, string $new_slug, string $context = '' ): bool {
		$tax = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_STATUS : 'complaint_status';

		if ( class_exists( 'Nera_CMP_CPT' ) ) {
			Nera_CMP_CPT::ensure_term( $new_slug, $tax );
		}

		$new_term = get_term_by( 'slug', $new_slug, $tax );
		if ( ! $new_term || is_wp_error( $new_term ) ) {
			return false;
		}

		$old_slug = self::current_status( $post_id );
		if ( $old_slug === $new_slug ) {
			return false;
		}

		wp_set_object_terms( $post_id, $new_slug, $tax, false );

		$old_term  = $old_slug ? get_term_by( 'slug', $old_slug, $tax ) : null;
		$old_label = ( $old_term && ! is_wp_error( $old_term ) ) ? $old_term->name : ( '' !== $old_slug ? $old_slug : __( '(none)', 'nera-complaints' ) );

		$note = sprintf(
			/* translators: 1: old status label, 2: new status label */
			__( 'Status changed from %1$s to %2$s', 'nera-complaints' ),
			$old_label,
			$new_term->name
		);
		if ( '' !== $context ) {
			$note .= ' ' . $context;
		}

		$uid = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;

		wp_insert_comment(
			array(
				'comment_post_ID'  => $post_id,
				'comment_type'     => 'nera_cmp_note',
				'comment_content'  => $note,
				'user_id'          => $uid,
				'comment_approved' => 1,
			)
		);

		update_post_meta( $post_id, '_nera_cmp_status_changed_at', current_time( 'timestamp' ) );
		update_post_meta( $post_id, '_nera_cmp_status_changed_by', $uid );

		return true;
	}

	// ------------------------------------------------------------------
	// Helpers
	// ------------------------------------------------------------------

	/**
	 * Resolve a raw category string to a valid complaint_category slug.
	 *
	 * Tries a case-insensitive match against existing term names and slugs;
	 * falls back to CATEGORY_OTHER_SLUG (or 'other').
	 *
	 * @param string $raw_category Raw category string from submission.
	 * @param string $taxonomy     The taxonomy machine name.
	 * @return string Resolved slug.
	 */
	protected static function resolve_category_slug( string $raw_category, string $taxonomy ): string {
		$fallback = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::CATEGORY_OTHER_SLUG : 'other';

		if ( '' === $raw_category ) {
			return $fallback;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'all',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return $fallback;
		}

		$needle = strtolower( $raw_category );
		foreach ( $terms as $term ) {
			if ( strtolower( $term->name ) === $needle || strtolower( $term->slug ) === $needle ) {
				return $term->slug;
			}
		}

		return $fallback;
	}

	/**
	 * Return the CPT post type slug defensively.
	 *
	 * @return string
	 */
	protected static function post_type(): string {
		return class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::POST_TYPE : 'nera_complaint';
	}
}
