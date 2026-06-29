<?php
/**
 * Reference number generator for complaints.
 *
 * Generates sequential CMP-YYYY-NNNNNN references with year rollover.
 * Uses a short transient lock to avoid duplicate sequences under concurrency.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Reference
 */
class Nera_CMP_Reference {

	/**
	 * Option key storing ['year'=>int,'seq'=>int].
	 */
	const OPTION_KEY = 'nera_cmp_ref_counter';

	/**
	 * Transient lock key for atomic-ish get/update.
	 */
	const LOCK_KEY = 'nera_cmp_ref_lock';

	/**
	 * Generate the next reference, with year rollover.
	 *
	 * Uses a short transient lock (up to 3 spin attempts) around the
	 * get_option / update_option pair to reduce the chance of duplicate
	 * sequence numbers under concurrent requests.
	 *
	 * @return array{ reference: string, seq: int }
	 */
	public static function next(): array {
		$current_year = (int) wp_date( 'Y' );
		$acquired     = false;

		for ( $try = 0; $try < 3; $try++ ) {
			// Try to acquire the transient lock (5-second TTL).
			if ( false === get_transient( self::LOCK_KEY ) ) {
				set_transient( self::LOCK_KEY, 1, 5 );
				$acquired = true;
				break;
			}
		}

		$stored = get_option( self::OPTION_KEY, array() );

		if (
			! is_array( $stored )
			|| ! isset( $stored['year'] )
			|| (int) $stored['year'] !== $current_year
		) {
			// First ever call, or new year — reset to seq 1.
			$new_seq = 1;
		} else {
			$new_seq = (int) $stored['seq'] + 1;
		}

		update_option(
			self::OPTION_KEY,
			array(
				'year' => $current_year,
				'seq'  => $new_seq,
			),
			false // Do not autoload.
		);

		if ( $acquired ) {
			delete_transient( self::LOCK_KEY );
		}

		return array(
			'reference' => self::format( $current_year, $new_seq ),
			'seq'       => $new_seq,
		);
	}

	/**
	 * Pure (WP-free) formatter — safe to call from unit tests.
	 *
	 * @param int $year Four-digit year.
	 * @param int $seq  Sequence number.
	 * @return string   e.g. 'CMP-2026-000042'
	 */
	public static function format( int $year, int $seq ): string {
		return sprintf( 'CMP-%d-%06d', $year, $seq );
	}
}
