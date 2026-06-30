<?php
/**
 * Fluent Forms bridge — captures form submissions as complaint records.
 *
 * Hooks onto `fluentform/submission_inserted` (priority 20) so that the
 * built-in Fluent notification pipeline has already run before we create
 * the complaint record. We also suppress Fluent's own email notifications
 * for our configured form via `fluentform/global_notification_active_types`
 * so the plugin owns all outbound email for that form.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Fluent_Bridge
 */
class Nera_CMP_Fluent_Bridge {

	/**
	 * Register hooks — only when Fluent Forms is active.
	 */
	public static function init() {
		if ( ! class_exists( '\FluentForm\App\Models\Form' ) ) {
			return;
		}

		add_action(
			'fluentform/submission_inserted',
			array( __CLASS__, 'on_submission' ),
			20,
			3
		);

		add_filter(
			'fluentform/global_notification_active_types',
			array( __CLASS__, 'suppress_fluent_notifications' ),
			10,
			2
		);

		// Mirror the Fluent entry status onto the linked complaint:
		//   read → Read, unread → New, trashed → Trashed.
		add_action(
			'fluentform/after_submission_status_update',
			array( __CLASS__, 'on_entry_status_update' ),
			10,
			2
		);
	}

	/**
	 * Sync a Fluent entry's status change to its linked complaint.
	 *
	 * Mapping: read → 'read', unread → 'new', trashed → 'trashed'. read/unread
	 * only apply while the complaint is still in an early state (new/read/trashed)
	 * so they never overwrite a manual workflow status (acknowledged/in-progress/
	 * resolved/escalated/closed). The complaint post itself is never trashed here —
	 * only its status — so real deletion stays a deliberate action in the list.
	 *
	 * @param int    $submissionId Fluent Forms entry ID.
	 * @param string $status       New Fluent entry status.
	 * @return void
	 */
	public static function on_entry_status_update( $submissionId, $status ) {
		$map = array(
			'read'    => 'read',
			'unread'  => 'new',
			'trashed' => 'trashed',
		);

		$status = (string) $status;
		if ( ! isset( $map[ $status ] ) ) {
			return; // favorites / other — ignore.
		}

		$post_id = Nera_CMP_Record::find_by_entry( (int) $submissionId );
		if ( $post_id <= 0 ) {
			return;
		}

		$target  = $map[ $status ];
		$current = Nera_CMP_Record::current_status( $post_id );

		// Guard read/unread so they don't clobber a manual workflow status.
		if ( 'trashed' !== $target ) {
			$early = array( '', 'new', 'read', 'trashed' );
			if ( ! in_array( $current, $early, true ) ) {
				return;
			}
		}

		Nera_CMP_Record::set_status( $post_id, $target, __( '(synced from Fluent Forms entry).', 'nera-complaints' ) );
	}

	// ── Public hook callbacks ─────────────────────────────────────────────────

	/**
	 * Handle a Fluent Form submission.
	 *
	 * @param int    $insertId  Fluent Forms submission/entry ID.
	 * @param array  $formData  Submitted form data (assoc array keyed by field name).
	 * @param object $form      Fluent Form object with an `id` property.
	 */
	public static function on_submission( $insertId, $formData, $form ) {
		$configured_id = Nera_CMP_Settings::form_id();

		// Bail if the feature is not configured or this is not our form.
		if ( $configured_id <= 0 || (int) $form->id !== $configured_id ) {
			return;
		}

		$map = Nera_CMP_Settings::field_map();

		// Resolve each field using the configured key first, then fallback keys.
		$name     = self::flatten_value(
			self::value_for(
				$formData,
				$map['name'],
				array( 'names', 'name', 'your_name' )
			)
		);
		$email    = self::flatten_value(
			self::value_for(
				$formData,
				$map['email'],
				array( 'email', 'email_address', 'your_email' )
			)
		);
		$phone    = self::flatten_value(
			self::value_for(
				$formData,
				$map['phone'],
				array( 'phone', 'phone_number' )
			)
		);
		$order    = self::flatten_value(
			self::value_for(
				$formData,
				$map['order'],
				array( 'order', 'order_id', 'order_number', 'order_ref', 'competition', 'competition_ref' )
			)
		);
		$category = self::flatten_value(
			self::value_for(
				$formData,
				$map['category'],
				array( 'category', 'complaint_category', 'subject' )
			)
		);
		$message  = self::flatten_value(
			self::value_for(
				$formData,
				$map['message'],
				array( 'message', 'complaint', 'details', 'your_message' )
			)
		);

		$data = array(
			'name'              => $name,
			'email'             => $email,
			'phone'             => $phone,
			'order_ref'         => $order,
			'message'           => $message,
			'category'          => $category,
			'fluent_form_id'    => (int) $form->id,
			'fluent_entry_id'   => (int) $insertId,
			'source'            => 'fluentform',
			'raw'               => $formData,
		);

		Nera_CMP_Record::create( $data );
	}

	/**
	 * Suppress Fluent's own notification pipeline for our configured form so
	 * the plugin controls all outbound email.
	 *
	 * @param array $types   Active notification type map (keyed by type slug).
	 * @param int   $form_id The form ID being processed.
	 * @return array
	 */
	public static function suppress_fluent_notifications( $types, $form_id ) {
		$configured_id = Nera_CMP_Settings::form_id();

		if ( $configured_id > 0 && (int) $form_id === $configured_id ) {
			unset( $types['notifications'] );
		}

		return $types;
	}

	// ── Private helpers ───────────────────────────────────────────────────────

	/**
	 * Look up a value in $formData using a configured key, then fallback keys.
	 *
	 * @param array    $formData     Submitted data.
	 * @param string   $configuredKey The key from the admin field map.
	 * @param string[] $fallbackKeys  Keys to try in order if the configured key is absent/empty.
	 * @return mixed|null
	 */
	private static function value_for( array $formData, $configuredKey, array $fallbackKeys ) {
		// Try the configured key first.
		if ( $configuredKey && isset( $formData[ $configuredKey ] ) && '' !== $formData[ $configuredKey ] ) {
			return $formData[ $configuredKey ];
		}

		// Walk the fallback list.
		foreach ( $fallbackKeys as $key ) {
			if ( isset( $formData[ $key ] ) && '' !== $formData[ $key ] ) {
				return $formData[ $key ];
			}
		}

		return null;
	}

	/**
	 * Flatten a Fluent Forms value to a plain string.
	 *
	 * Fluent Forms' `input_name` element returns an associative array with
	 * sub-keys like `first_name`, `middle_name`, `last_name`. Other fields
	 * may return an array of selected values (checkboxes, multi-select).
	 * We recursively collect non-empty leaf scalars and join them with ", ".
	 *
	 * @param mixed $value Raw value from $formData.
	 * @return string
	 */
	private static function flatten_value( $value ) {
		if ( null === $value || false === $value ) {
			return '';
		}

		if ( ! is_array( $value ) ) {
			return (string) $value;
		}

		$parts = array();
		foreach ( $value as $leaf ) {
			$flat = self::flatten_value( $leaf );
			if ( '' !== $flat ) {
				$parts[] = $flat;
			}
		}

		return implode( ', ', $parts );
	}
}
