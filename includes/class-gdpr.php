<?php
/**
 * GDPR: retention purge cron, personal-data exporter, and personal-data eraser.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_GDPR
 */
class Nera_CMP_GDPR {

	/** Number of posts to process per batch in the retention purge. */
	const PURGE_BATCH = 100;

	/** Number of posts to process per page in the exporter / eraser. */
	const EXPORT_PAGE_SIZE = 20;

	/**
	 * Register hooks.
	 */
	public static function init() {
		// Cron purge action.
		add_action( 'nera_cmp_purge', array( __CLASS__, 'run_retention_purge' ) );

		// Defensively schedule the daily purge if it was never registered
		// (e.g. the activator ran before this class was loaded, or the event
		// was unscheduled externally).
		if ( ! wp_next_scheduled( 'nera_cmp_purge' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'daily', 'nera_cmp_purge' );
		}

		// WordPress privacy framework.
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	// ── Retention purge ────────────────────────────────────────────────────────

	/**
	 * Delete old resolved/closed complaints to satisfy the configured retention period.
	 *
	 * Runs on the nera_cmp_purge cron hook. Bails when retention is disabled (0).
	 */
	public static function run_retention_purge() {
		$months = Nera_CMP_Settings::retention_months();
		if ( $months <= 0 ) {
			return;
		}

		$cutoff = strtotime( "-{$months} months", current_time( 'timestamp' ) );

		$ids = self::query_purge_batch( $cutoff );

		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}

	/**
	 * Query up to PURGE_BATCH complaint IDs older than $cutoff in resolved/closed status.
	 *
	 * @param int $cutoff Unix timestamp.
	 * @return int[]
	 */
	protected static function query_purge_batch( $cutoff ) {
		$query = new WP_Query(
			array(
				'post_type'      => Nera_CMP_CPT::POST_TYPE,
				'post_status'    => 'private',
				'posts_per_page' => self::PURGE_BATCH,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_nera_cmp_received_at',
						'value'   => (int) $cutoff,
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
				'tax_query'      => array(
					array(
						'taxonomy' => Nera_CMP_CPT::TAX_STATUS,
						'field'    => 'slug',
						'terms'    => array( 'resolved', 'closed' ),
						'operator' => 'IN',
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	// ── Privacy exporter ──────────────────────────────────────────────────────

	/**
	 * Add the complaints exporter to the WP privacy exporter list.
	 *
	 * @param array $exporters Existing exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['nera-complaints'] = array(
			'exporter_friendly_name' => __( 'Complaints', 'nera-complaints' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Export complaint data for a given email address.
	 *
	 * @param string $email The email address whose data to export.
	 * @param int    $page  1-based page number.
	 * @return array WP privacy exporter return contract.
	 */
	public static function export( $email, $page = 1 ) {
		$email = sanitize_email( $email );
		$page  = max( 1, (int) $page );

		$query = new WP_Query(
			array(
				'post_type'      => Nera_CMP_CPT::POST_TYPE,
				'post_status'    => 'private',
				'posts_per_page' => self::EXPORT_PAGE_SIZE,
				'paged'          => $page,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_nera_cmp_customer_email',
						'value'   => $email,
						'compare' => '=',
					),
				),
			)
		);

		$export_items = array();

		foreach ( $query->posts as $post_id ) {
			$post_id   = (int) $post_id;
			$reference = get_post_meta( $post_id, '_nera_cmp_reference', true );
			$received  = get_post_meta( $post_id, '_nera_cmp_received_at', true );
			$received  = $received ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $received ) : '';

			// Resolve status term label.
			$status_terms = get_the_terms( $post_id, Nera_CMP_CPT::TAX_STATUS );
			$status       = ( is_array( $status_terms ) && ! empty( $status_terms ) ) ? $status_terms[0]->name : '';

			// Resolve category term label.
			$cat_terms = get_the_terms( $post_id, Nera_CMP_CPT::TAX_CATEGORY );
			$category  = ( is_array( $cat_terms ) && ! empty( $cat_terms ) ) ? $cat_terms[0]->name : '';

			$data = array(
				array(
					'name'  => __( 'Reference', 'nera-complaints' ),
					'value' => (string) $reference,
				),
				array(
					'name'  => __( 'Received', 'nera-complaints' ),
					'value' => (string) $received,
				),
				array(
					'name'  => __( 'Status', 'nera-complaints' ),
					'value' => (string) $status,
				),
				array(
					'name'  => __( 'Category', 'nera-complaints' ),
					'value' => (string) $category,
				),
				array(
					'name'  => __( 'Name', 'nera-complaints' ),
					'value' => (string) get_post_meta( $post_id, '_nera_cmp_customer_name', true ),
				),
				array(
					'name'  => __( 'Email', 'nera-complaints' ),
					'value' => (string) get_post_meta( $post_id, '_nera_cmp_customer_email', true ),
				),
				array(
					'name'  => __( 'Phone', 'nera-complaints' ),
					'value' => (string) get_post_meta( $post_id, '_nera_cmp_customer_phone', true ),
				),
				array(
					'name'  => __( 'Order Ref', 'nera-complaints' ),
					'value' => (string) get_post_meta( $post_id, '_nera_cmp_order_ref', true ),
				),
				array(
					'name'  => __( 'Message', 'nera-complaints' ),
					'value' => (string) get_post_meta( $post_id, '_nera_cmp_message', true ),
				),
			);

			$export_items[] = array(
				'group_id'    => 'complaint',
				'group_label' => __( 'Complaint', 'nera-complaints' ),
				'item_id'     => 'complaint-' . $post_id,
				'data'        => $data,
			);
		}

		$done = $page >= (int) $query->max_num_pages || 0 === (int) $query->max_num_pages;

		return array(
			'data' => $export_items,
			'done' => $done,
		);
	}

	// ── Privacy eraser ────────────────────────────────────────────────────────

	/**
	 * Add the complaints eraser to the WP privacy eraser list.
	 *
	 * @param array $erasers Existing erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['nera-complaints'] = array(
			'eraser_friendly_name' => __( 'Complaints', 'nera-complaints' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Anonymize complaint PII for a given email address in place.
	 *
	 * PII meta is blanked/replaced with '[erased]'. The post title is replaced
	 * with only the bare reference so the record still exists for audit purposes
	 * without exposing personal data.
	 *
	 * @param string $email The email address whose data to erase.
	 * @param int    $page  1-based page number.
	 * @return array WP privacy eraser return contract.
	 */
	public static function erase( $email, $page = 1 ) {
		$email = sanitize_email( $email );
		$page  = max( 1, (int) $page );

		$query = new WP_Query(
			array(
				'post_type'      => Nera_CMP_CPT::POST_TYPE,
				'post_status'    => 'private',
				'posts_per_page' => self::EXPORT_PAGE_SIZE,
				'paged'          => $page,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_nera_cmp_customer_email',
						'value'   => $email,
						'compare' => '=',
					),
				),
			)
		);

		$items_removed = false;

		foreach ( $query->posts as $post_id ) {
			$post_id   = (int) $post_id;
			$reference = (string) get_post_meta( $post_id, '_nera_cmp_reference', true );

			// Blank all PII meta fields.
			update_post_meta( $post_id, '_nera_cmp_customer_name', '' );
			update_post_meta( $post_id, '_nera_cmp_customer_email', '' );
			update_post_meta( $post_id, '_nera_cmp_customer_phone', '' );
			update_post_meta( $post_id, '_nera_cmp_order_ref', '' );
			update_post_meta( $post_id, '_nera_cmp_message', '[erased]' );

			// Replace post title with only the bare reference.
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => $reference,
				)
			);

			$items_removed = true;
		}

		$done = $page >= (int) $query->max_num_pages || 0 === (int) $query->max_num_pages;

		return array(
			'items_removed'  => $items_removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $done,
		);
	}
}
