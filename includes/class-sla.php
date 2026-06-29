<?php
/**
 * SLA tracking: working-day due-date calculation, daily overdue check, cron scheduling.
 *
 * The core add_working_days() method is intentionally WP-free so it can be
 * exercised by the standalone smoke test without bootstrapping WordPress.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_SLA
 */
class Nera_CMP_SLA {

	/**
	 * Cron hook name.
	 */
	const CRON_HOOK = 'nera_cmp_sla_check';

	/**
	 * Register cron action and defensively reschedule if missing.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_daily_check' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Add a number of working days to a start timestamp.
	 *
	 * PURE: no get_option, no get_field, no WooCommerce — safe for unit tests.
	 * Falls back to UTC when wp_timezone() is not available (test environment).
	 *
	 * Skips Saturdays (ISO weekday 6), Sundays (ISO weekday 7), and any date
	 * whose Y-m-d string appears in $holidays.
	 *
	 * Returns the unix timestamp at 23:59:59 on the Nth working day.
	 *
	 * @param int   $start_ts  Unix timestamp of the reference date/time.
	 * @param int   $days      Number of working days to add (0 = same day).
	 * @param array $holidays  Array of Y-m-d strings to treat as non-working.
	 * @return int Unix timestamp at 23:59:59 of the result date.
	 */
	public static function add_working_days( int $start_ts, int $days, array $holidays = array() ): int {
		$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );

		// Build a set for O(1) holiday lookups.
		$holiday_set = array();
		foreach ( $holidays as $h ) {
			$holiday_set[ (string) $h ] = true;
		}

		// Start from the calendar day of $start_ts.
		$current = ( new DateTimeImmutable( '@' . $start_ts ) )->setTimezone( $tz )->setTime( 0, 0, 0 );

		$counted = 0;
		while ( $counted < $days ) {
			$current = $current->modify( '+1 day' );
			$dow     = (int) $current->format( 'N' ); // 1=Mon … 7=Sun
			$ymd     = $current->format( 'Y-m-d' );

			if ( 6 === $dow || 7 === $dow ) {
				continue; // Weekend — skip.
			}
			if ( isset( $holiday_set[ $ymd ] ) ) {
				continue; // Bank holiday — skip.
			}

			$counted++;
		}

		// Return 23:59:59 on the result day.
		$due = $current->setTime( 23, 59, 59 );
		return $due->getTimestamp();
	}

	/**
	 * Store ack and response due dates when a new complaint is created.
	 *
	 * @param int $post_id     The nera_complaint post ID.
	 * @param int $received_at Unix timestamp of receipt.
	 * @return void
	 */
	public static function on_complaint_created( int $post_id, int $received_at ): void {
		$ack_days      = class_exists( 'Nera_CMP_Settings' ) ? Nera_CMP_Settings::ack_days() : 5;
		$response_days = class_exists( 'Nera_CMP_Settings' ) ? Nera_CMP_Settings::response_days() : 40;
		$holidays      = class_exists( 'Nera_CMP_Settings' ) ? Nera_CMP_Settings::bank_holidays() : array();

		$ack_due      = self::add_working_days( $received_at, $ack_days, $holidays );
		$response_due = self::add_working_days( $received_at, $response_days, $holidays );

		update_post_meta( $post_id, '_nera_cmp_ack_due', $ack_due );
		update_post_meta( $post_id, '_nera_cmp_response_due', $response_due );
	}

	/**
	 * Compute the SLA state for ack and response on a single complaint post.
	 *
	 * States: 'ok' | 'due_soon' | 'overdue' | 'done'
	 * - ack done  → current status in {acknowledged, in-progress, resolved, escalated, closed}
	 * - response done → current status in {resolved, closed}
	 * - overdue   → now > due timestamp
	 * - due_soon  → due - now <= DAY_IN_SECONDS
	 * - ok        → otherwise
	 *
	 * @param int $post_id The nera_complaint post ID.
	 * @return array{ ack: string, response: string }
	 */
	public static function sla_state( int $post_id ): array {
		$status_slug = self::current_status_slug( $post_id );
		$now         = function_exists( 'current_time' ) ? current_time( 'timestamp' ) : time();
		$day_in_secs = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;

		// Ack is "done" when complaint has been acknowledged or moved on.
		$ack_done_slugs = array( 'acknowledged', 'in-progress', 'resolved', 'escalated', 'closed' );
		if ( in_array( $status_slug, $ack_done_slugs, true ) ) {
			$ack_state = 'done';
		} else {
			$ack_due = (int) get_post_meta( $post_id, '_nera_cmp_ack_due', true );
			if ( $ack_due > 0 && $now > $ack_due ) {
				$ack_state = 'overdue';
			} elseif ( $ack_due > 0 && ( $ack_due - $now ) <= $day_in_secs ) {
				$ack_state = 'due_soon';
			} else {
				$ack_state = 'ok';
			}
		}

		// Response is "done" only when fully resolved or closed.
		$response_done_slugs = array( 'resolved', 'closed' );
		if ( in_array( $status_slug, $response_done_slugs, true ) ) {
			$response_state = 'done';
		} else {
			$response_due = (int) get_post_meta( $post_id, '_nera_cmp_response_due', true );
			if ( $response_due > 0 && $now > $response_due ) {
				$response_state = 'overdue';
			} elseif ( $response_due > 0 && ( $response_due - $now ) <= $day_in_secs ) {
				$response_state = 'due_soon';
			} else {
				$response_state = 'ok';
			}
		}

		return array(
			'ack'      => $ack_state,
			'response' => $response_state,
		);
	}

	/**
	 * Read the current complaint_status taxonomy slug for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string Slug, or '' if not set.
	 */
	protected static function current_status_slug( int $post_id ): string {
		if ( ! function_exists( 'get_the_terms' ) ) {
			return '';
		}
		$tax   = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_STATUS : 'complaint_status';
		$terms = get_the_terms( $post_id, $tax );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			return (string) $terms[0]->slug;
		}
		return '';
	}

	/**
	 * Daily cron callback: find overdue complaints, emit digest, set flags.
	 *
	 * Queries for open complaints (status not resolved/closed) where ack or
	 * response due dates are in the past and the corresponding flag in
	 * _nera_cmp_overdue_emailed has not yet been set.
	 *
	 * @return void
	 */
	public static function run_daily_check(): void {
		if ( ! function_exists( 'get_posts' ) ) {
			return;
		}

		$now = function_exists( 'current_time' ) ? current_time( 'timestamp' ) : time();
		$tax = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::TAX_STATUS : 'complaint_status';
		$post_type = class_exists( 'Nera_CMP_CPT' ) ? Nera_CMP_CPT::POST_TYPE : 'nera_complaint';

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'private',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array(
					array(
						'taxonomy' => $tax,
						'field'    => 'slug',
						'terms'    => array( 'resolved', 'closed' ),
						'operator' => 'NOT IN',
					),
				),
			)
		);

		if ( empty( $posts ) ) {
			return;
		}

		$digest = array();

		foreach ( $posts as $post_id ) {
			$post_id         = (int) $post_id;
			$ack_due         = (int) get_post_meta( $post_id, '_nera_cmp_ack_due', true );
			$response_due    = (int) get_post_meta( $post_id, '_nera_cmp_response_due', true );
			$emailed_flags   = (string) get_post_meta( $post_id, '_nera_cmp_overdue_emailed', true );
			$reference       = (string) get_post_meta( $post_id, '_nera_cmp_reference', true );

			// Check ack breach.
			if ( $ack_due > 0 && $now > $ack_due && false === strpos( $emailed_flags, 'ack' ) ) {
				$digest[] = array(
					'post_id'   => $post_id,
					'reference' => $reference,
					'breach'    => 'ack',
				);
			}

			// Check response breach.
			if ( $response_due > 0 && $now > $response_due && false === strpos( $emailed_flags, 'response' ) ) {
				$digest[] = array(
					'post_id'   => $post_id,
					'reference' => $reference,
					'breach'    => 'response',
				);
			}
		}

		if ( empty( $digest ) ) {
			return;
		}

		// Send the digest email.
		if ( class_exists( 'Nera_CMP_Emails' ) && method_exists( 'Nera_CMP_Emails', 'send_overdue_digest' ) ) {
			Nera_CMP_Emails::send_overdue_digest( $digest );
		}

		// Set the emailed flags so we don't resend.
		foreach ( $digest as $item ) {
			$post_id = (int) $item['post_id'];
			$breach  = (string) $item['breach'];
			$current = (string) get_post_meta( $post_id, '_nera_cmp_overdue_emailed', true );

			if ( '' === $current ) {
				$new_flags = $breach;
			} else {
				$new_flags = $current . ',' . $breach;
			}
			update_post_meta( $post_id, '_nera_cmp_overdue_emailed', $new_flags );
		}
	}
}
