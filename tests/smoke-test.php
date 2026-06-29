<?php
/**
 * Standalone smoke test for the WP-free complaints logic.
 *
 * Run:  php tests/smoke-test.php
 *
 * Stubs the minimal WP constructs the class files need, forces UTC for
 * deterministic date math, and exercises:
 *   - Nera_CMP_Reference::format()  (6-digit zero-pad, year prefix)
 *   - Nera_CMP_SLA::add_working_days() (weekend skip, holiday skip, year-end, 0 days)
 *
 * @package Nera_Complaints
 */

error_reporting( E_ALL );
date_default_timezone_set( 'UTC' ); // phpcs:ignore -- deterministic test math; wp_timezone() intentionally absent.

define( 'ABSPATH', __DIR__ . '/' ); // Satisfy the file guard.

// -----------------------------------------------------------------------
// Minimal WP stubs needed so the class files load without fataling.
// -----------------------------------------------------------------------
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

// wp_timezone() is intentionally NOT stubbed here so that add_working_days()
// falls back to new DateTimeZone('UTC') — matching the test timezone.

// add_action() stub (Nera_CMP_SLA::init() registers a hook; we never call init()).
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		// no-op stub.
	}
}

// wp_next_scheduled() stub — returns false so the reschedule branch is skipped.
if ( ! function_exists( 'wp_next_scheduled' ) ) {
	function wp_next_scheduled( $hook ) {
		return false;
	}
}

// wp_schedule_event() stub.
if ( ! function_exists( 'wp_schedule_event' ) ) {
	function wp_schedule_event( $timestamp, $recurrence, $hook ) {
		// no-op stub.
	}
}

// -----------------------------------------------------------------------
// Load only the two pure classes — no WP bootstrap required.
// -----------------------------------------------------------------------
require __DIR__ . '/../includes/class-reference.php';
require __DIR__ . '/../includes/class-sla.php';

// -----------------------------------------------------------------------
// Tiny assert harness (mirrors spending plugin smoke test).
// -----------------------------------------------------------------------
$GLOBALS['pass'] = 0;
$GLOBALS['fail'] = 0;

function check( $label, $got, $expected ) {
	$ok   = ( $got === $expected );
	$gs   = is_bool( $got )     ? ( $got ? 'true' : 'false' )      : ( null === $got      ? 'null' : (string) $got );
	$es   = is_bool( $expected ) ? ( $expected ? 'true' : 'false' ) : ( null === $expected ? 'null' : (string) $expected );
	$mark = $ok ? 'PASS' : 'FAIL';
	if ( $ok ) {
		$GLOBALS['pass']++;
	} else {
		$GLOBALS['fail']++;
	}
	printf( "  [%s] %-58s got=%-22s exp=%s\n", $mark, $label, $gs, $es );
}

function fmt( $ts ) {
	return gmdate( 'Y-m-d H:i:s', $ts );
}

// -----------------------------------------------------------------------
echo "== Nera_CMP_Reference::format() ==\n";

check( 'seq 1 pads to 6 digits',         Nera_CMP_Reference::format( 2026, 1 ),      'CMP-2026-000001' );
check( 'seq 123 pads to 6 digits',       Nera_CMP_Reference::format( 2026, 123 ),    'CMP-2026-000123' );
check( 'seq 999999 exactly 6 digits',    Nera_CMP_Reference::format( 2026, 999999 ), 'CMP-2026-999999' );
check( 'seq 1000000 expands beyond 6',   Nera_CMP_Reference::format( 2026, 1000000 ),'CMP-2026-1000000' );
check( 'year 2025 in format',            Nera_CMP_Reference::format( 2025, 42 ),     'CMP-2025-000042' );
check( 'year 2027 (rollover year)',       Nera_CMP_Reference::format( 2027, 1 ),      'CMP-2027-000001' );

// -----------------------------------------------------------------------
echo "\n== Nera_CMP_SLA::add_working_days() — weekend skip ==\n";

// 2026-06-19 is a Friday. +1 working day must skip Sat+Sun → Monday 2026-06-22.
$fri = gmmktime( 9, 0, 0, 6, 19, 2026 ); // Friday
$result = Nera_CMP_SLA::add_working_days( $fri, 1 );
check( 'Fri +1 wd = Mon date',           gmdate( 'Y-m-d', $result ), '2026-06-22' );
check( 'result time = 23:59:59',         gmdate( 'H:i:s', $result ), '23:59:59' );

// 2026-06-19 (Fri) +5 wd should skip a full weekend → 2026-06-26 (Fri).
$result5 = Nera_CMP_SLA::add_working_days( $fri, 5 );
check( 'Fri +5 wd = next Fri',           gmdate( 'Y-m-d', $result5 ), '2026-06-26' );

// -----------------------------------------------------------------------
echo "\n== Nera_CMP_SLA::add_working_days() — holiday skip ==\n";

// Mon 2026-06-22. Holiday on Mon 2026-06-22 and Tue 2026-06-23 → +1 wd = Wed 2026-06-24.
$mon = gmmktime( 9, 0, 0, 6, 22, 2026 ); // Monday
$holidays = array( '2026-06-22', '2026-06-23' );
$result_h = Nera_CMP_SLA::add_working_days( $mon, 1, $holidays );
check( 'Mon +1wd, Mon+Tue holiday = Wed', gmdate( 'Y-m-d', $result_h ), '2026-06-24' );

// A holiday that falls on a weekend should have no extra effect.
$sat = gmmktime( 9, 0, 0, 6, 20, 2026 ); // Saturday
$holidays_sat = array( '2026-06-20', '2026-06-21' ); // Sat+Sun as holidays (redundant).
$result_sat_h = Nera_CMP_SLA::add_working_days( $sat, 1 );
$result_sat_hb = Nera_CMP_SLA::add_working_days( $sat, 1, $holidays_sat );
check( 'Sat+Sun holiday same as no holiday', $result_sat_h, $result_sat_hb );

// -----------------------------------------------------------------------
echo "\n== Nera_CMP_SLA::add_working_days() — year-end boundary ==\n";

// 2026-12-31 is a Thursday. +1 wd = Friday 2027-01-01.
// But check: is 2027-01-01 a holiday?  Not in $holidays, so it counts.
$dec31 = gmmktime( 9, 0, 0, 12, 31, 2026 ); // Thursday
$result_ye = Nera_CMP_SLA::add_working_days( $dec31, 1 );
check( 'Thu Dec31 +1wd = Fri Jan1',      gmdate( 'Y-m-d', $result_ye ), '2027-01-01' );

// With Jan 1 as a holiday: +1 wd from Dec 31 (Thu) → Jan 4 Mon (skip Fri holiday, skip Sat, skip Sun).
$result_ye_h = Nera_CMP_SLA::add_working_days( $dec31, 1, array( '2027-01-01' ) );
check( 'Thu Dec31 +1wd, Jan1 holiday = Mon Jan4', gmdate( 'Y-m-d', $result_ye_h ), '2027-01-04' );

// Multi-day across year-end: Thu Dec31 +3 wd = Wed Jan6 (skip Fri Jan1 holiday, skip Sat+Sun, count Mon Jan4+Tue Jan5+Wed Jan6).
$result_ye_3 = Nera_CMP_SLA::add_working_days( $dec31, 3, array( '2027-01-01' ) );
check( 'Thu Dec31 +3wd, Jan1 holiday = Wed Jan6', gmdate( 'Y-m-d', $result_ye_3 ), '2027-01-06' );

// -----------------------------------------------------------------------
echo "\n== Nera_CMP_SLA::add_working_days() — 0 days ==\n";

// 0 working days should return 23:59:59 of the START day (no iteration).
$wed = gmmktime( 9, 0, 0, 6, 17, 2026 ); // Wednesday
$result0 = Nera_CMP_SLA::add_working_days( $wed, 0 );
check( '0 wd from Wed = same Wed date',  gmdate( 'Y-m-d', $result0 ), '2026-06-17' );
check( '0 wd time = 23:59:59',           gmdate( 'H:i:s', $result0 ), '23:59:59' );

// 0 wd from a Saturday: should return 23:59:59 of THAT Saturday (no forward skip).
$sat2 = gmmktime( 12, 0, 0, 6, 20, 2026 ); // Saturday
$result0s = Nera_CMP_SLA::add_working_days( $sat2, 0 );
check( '0 wd from Sat = same Sat date',  gmdate( 'Y-m-d', $result0s ), '2026-06-20' );

// -----------------------------------------------------------------------
echo "\n----------------------------------------------------------\n";
printf( "RESULT: %d passed, %d failed\n", $GLOBALS['pass'], $GLOBALS['fail'] );
exit( $GLOBALS['fail'] > 0 ? 1 : 0 );
