<?php
/**
 * Admin settings: "Nera Features" options sub-page under Theme Settings, with the
 * "Complaints" section, typed getters, and Fluent Form import handler.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Settings
 */
class Nera_CMP_Settings {

	const OPTIONS_SLUG    = 'nera-features';
	const OPTIONS_POST_ID = 'nera-features'; // ACF "post_id" for get_field() on this options page.
	const FIELD_GROUP_KEY = 'group_nera_cmp_settings';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'acf/init', array( __CLASS__, 'register_options_page' ) );
		add_action( 'acf/init', array( __CLASS__, 'register_fields' ) );
		add_action( 'admin_post_nera_cmp_import_form', array( __CLASS__, 'handle_import_form' ) );
		add_action( 'admin_notices', array( __CLASS__, 'import_notice' ) );
	}

	/**
	 * Render the admin notice after an import attempt (success/error feedback).
	 */
	public static function import_notice() {
		if ( empty( $_GET['nera_cmp_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['nera_cmp_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$messages = array(
			'imported'      => array( 'success', __( 'Complaints form imported and selected. Paste its [fluentform] shortcode into your Complaints page.', 'nera-complaints' ) ),
			'fluent_missing' => array( 'error', __( 'Fluent Forms is not active — install/activate it before importing the complaints form.', 'nera-complaints' ) ),
			'json_missing'  => array( 'error', __( 'Bundled form template file is missing from the plugin.', 'nera-complaints' ) ),
			'json_invalid'  => array( 'error', __( 'Bundled form template is invalid.', 'nera-complaints' ) ),
			'create_failed' => array( 'error', __( 'Could not create the Fluent Form. Check Fluent Forms is active and try again.', 'nera-complaints' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $notice ][0] ),
			esc_html( $messages[ $notice ][1] )
		);
	}

	/**
	 * Register the "Nera Features" sub-page beneath the theme's "Theme Settings" parent.
	 * Mirrors the idiom in the spending-limit plugin (defensive guard on both pages).
	 */
	public static function register_options_page() {
		if ( ! function_exists( 'acf_add_options_sub_page' ) ) {
			return;
		}

		// Ensure the shared Theme Settings parent exists (the theme normally creates it).
		if ( function_exists( 'acf_add_options_page' ) &&
			( ! function_exists( 'acf_get_options_page' ) || ! acf_get_options_page( 'theme-settings' ) ) ) {
			acf_add_options_page(
				array(
					'page_title' => 'Theme Settings',
					'menu_title' => 'Theme Settings',
					'menu_slug'  => 'theme-settings',
					'capability' => 'edit_posts',
					'redirect'   => false,
				)
			);
		}

		// Only register the sub-page once (guard against double-registration when the
		// spending-limit plugin or theme already created it).
		if ( function_exists( 'acf_get_options_page' ) && acf_get_options_page( self::OPTIONS_SLUG ) ) {
			return;
		}

		acf_add_options_sub_page(
			array(
				'page_title'  => __( 'Nera Features', 'nera-complaints' ),
				'menu_title'  => __( 'Nera Features', 'nera-complaints' ),
				'menu_slug'   => self::OPTIONS_SLUG,
				'parent_slug' => 'theme-settings',
				'capability'  => 'manage_options',
				'post_id'     => self::OPTIONS_POST_ID,
			)
		);
	}

	/**
	 * Build Fluent Form choices for the form_id select field.
	 *
	 * @return array id => label map, or empty array with an instruction entry.
	 */
	protected static function fluent_form_choices() {
		if ( ! class_exists( '\FluentForm\App\Models\Form' ) ) {
			return array(
				'' => __( 'Install and activate Fluent Forms to populate this list.', 'nera-complaints' ),
			);
		}

		$forms   = \FluentForm\App\Models\Form::select( array( 'id', 'title' ) )->get();
		$choices = array();
		foreach ( $forms as $form ) {
			$choices[ (int) $form->id ] = sprintf( '#%d – %s', (int) $form->id, $form->title );
		}
		return $choices;
	}

	/**
	 * Register the Complaints field group.
	 */
	public static function register_fields() {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		$form_choices = self::fluent_form_choices();

		$import_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=nera_cmp_import_form' ),
			'nera_cmp_import_form'
		);

		$fields = array(

			// ── Section heading ──────────────────────────────────────────────
			array(
				'key'       => 'field_nera_cmp_section',
				'label'     => __( 'Complaints', 'nera-complaints' ),
				'name'      => '',
				'type'      => 'message',
				'message'   => __( 'Configure the complaints-handling feature. When enabled, Fluent Form submissions are captured as private complaint posts with SLA tracking.', 'nera-complaints' ),
				'new_lines' => 'wpautop',
				'esc_html'  => 0,
			),

			// ── Master switch ─────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_enabled',
				'label'         => __( 'Enable Complaints', 'nera-complaints' ),
				'name'          => 'nera_cmp_enabled',
				'type'          => 'true_false',
				'instructions'  => __( 'Master switch. When off, the Fluent Form bridge is inactive.', 'nera-complaints' ),
				'ui'            => 1,
				'ui_on_text'    => __( 'Yes', 'nera-complaints' ),
				'ui_off_text'   => __( 'No', 'nera-complaints' ),
				'default_value' => 1,
				'wrapper'       => array( 'width' => '100' ),
			),

			// ── Fluent Form ID ────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_form_id',
				'label'         => __( 'Complaints Form', 'nera-complaints' ),
				'name'          => 'nera_cmp_form_id',
				'type'          => 'select',
				'instructions'  => __( 'Select the Fluent Form that captures complaints. Use the "Import Form" button below to create one automatically.', 'nera-complaints' ),
				'choices'       => $form_choices,
				'allow_null'    => 1,
				'multiple'      => 0,
				'ui'            => 1,
				'return_format' => 'value',
				'default_value' => '',
				'wrapper'       => array( 'width' => '100' ),
			),

			// ── Import button ─────────────────────────────────────────────────
			array(
				'key'       => 'field_nera_cmp_import',
				'label'     => __( 'Import Complaints Form', 'nera-complaints' ),
				'name'      => '',
				'type'      => 'message',
				'message'   => '<a href="' . esc_url( $import_url ) . '" class="button button-primary">'
					. esc_html__( 'Import Complaints Form', 'nera-complaints' ) . '</a>'
					. '<p class="description">'
					. esc_html__( 'Creates a ready-made Fluent Form (name, email, phone, order reference, category, message), selects it above, and fills the field map below. Then paste its [fluentform id="…"] shortcode into your Complaints page.', 'nera-complaints' )
					. '</p>',
				'esc_html'  => 0,
				'new_lines' => '',
			),

			// ── Field map ─────────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_map_name',
				'label'         => __( 'Field Map: Customer Name', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_name',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name (input name attribute) for the customer\'s full name.', 'nera-complaints' ),
				'default_value' => 'names',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_map_email',
				'label'         => __( 'Field Map: Email', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_email',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name for the customer\'s email address.', 'nera-complaints' ),
				'default_value' => 'email',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_map_phone',
				'label'         => __( 'Field Map: Phone', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_phone',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name for the customer\'s phone number.', 'nera-complaints' ),
				'default_value' => 'phone',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_map_order',
				'label'         => __( 'Field Map: Order Reference', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_order',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name for the order reference.', 'nera-complaints' ),
				'default_value' => 'order_ref',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_map_category',
				'label'         => __( 'Field Map: Category', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_category',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name for the complaint category.', 'nera-complaints' ),
				'default_value' => 'complaint_category',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_map_message',
				'label'         => __( 'Field Map: Message', 'nera-complaints' ),
				'name'          => 'nera_cmp_map_message',
				'type'          => 'text',
				'instructions'  => __( 'Fluent Form field name for the complaint message/details.', 'nera-complaints' ),
				'default_value' => 'message',
				'wrapper'       => array( 'width' => '50' ),
			),

			// ── SLA days ─────────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_ack_days',
				'label'         => __( 'Acknowledgement Days', 'nera-complaints' ),
				'name'          => 'nera_cmp_ack_days',
				'type'          => 'number',
				'instructions'  => __( 'Number of working days within which a complaint must be acknowledged.', 'nera-complaints' ),
				'default_value' => 5,
				'min'           => 0,
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_response_days',
				'label'         => __( 'Full Response Days', 'nera-complaints' ),
				'name'          => 'nera_cmp_response_days',
				'type'          => 'number',
				'instructions'  => __( 'Number of working days within which a full response must be sent.', 'nera-complaints' ),
				'default_value' => 40,
				'min'           => 0,
				'wrapper'       => array( 'width' => '50' ),
			),

			// ── Bank holidays ─────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_bank_holidays',
				'label'         => __( 'Bank Holidays', 'nera-complaints' ),
				'name'          => 'nera_cmp_bank_holidays',
				'type'          => 'textarea',
				'instructions'  => __( 'One date per line in Y-m-d format (e.g. 2025-12-25). These days are excluded from SLA working-day counts.', 'nera-complaints' ),
				'default_value' => '',
				'rows'          => 6,
				'new_lines'     => '',
				'wrapper'       => array( 'width' => '100' ),
			),

			// ── Notification email ────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_notify_email',
				'label'         => __( 'Notification Email', 'nera-complaints' ),
				'name'          => 'nera_cmp_notify_email',
				'type'          => 'email',
				'instructions'  => __( 'Where to send new-complaint notifications and overdue digests. Leave blank to use the site admin email.', 'nera-complaints' ),
				'default_value' => '',
				'wrapper'       => array( 'width' => '100' ),
			),

			// ── ADR details ───────────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_adr_name',
				'label'         => __( 'ADR Body Name', 'nera-complaints' ),
				'name'          => 'nera_cmp_adr_name',
				'type'          => 'text',
				'instructions'  => __( 'Name of the Alternative Dispute Resolution body.', 'nera-complaints' ),
				'default_value' => '',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_adr_url',
				'label'         => __( 'ADR Body URL', 'nera-complaints' ),
				'name'          => 'nera_cmp_adr_url',
				'type'          => 'url',
				'instructions'  => __( 'Website URL of the ADR body.', 'nera-complaints' ),
				'default_value' => '',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_adr_email',
				'label'         => __( 'ADR Body Email', 'nera-complaints' ),
				'name'          => 'nera_cmp_adr_email',
				'type'          => 'email',
				'instructions'  => __( 'Contact email for the ADR body.', 'nera-complaints' ),
				'default_value' => '',
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_adr_phone',
				'label'         => __( 'ADR Body Phone', 'nera-complaints' ),
				'name'          => 'nera_cmp_adr_phone',
				'type'          => 'text',
				'instructions'  => __( 'Contact phone number for the ADR body.', 'nera-complaints' ),
				'default_value' => '',
				'wrapper'       => array( 'width' => '50' ),
			),

			// ── Retention / GDPR ─────────────────────────────────────────────
			array(
				'key'           => 'field_nera_cmp_retention_months',
				'label'         => __( 'Retention Period (months)', 'nera-complaints' ),
				'name'          => 'nera_cmp_retention_months',
				'type'          => 'number',
				'instructions'  => __( 'Resolved/closed complaints older than this many months are purged by the daily cron. Set to 0 to disable automatic purging.', 'nera-complaints' ),
				'default_value' => 0,
				'min'           => 0,
				'wrapper'       => array( 'width' => '50' ),
			),
			array(
				'key'           => 'field_nera_cmp_purge_on_uninstall',
				'label'         => __( 'Purge All Data on Uninstall', 'nera-complaints' ),
				'name'          => 'nera_cmp_purge_on_uninstall',
				'type'          => 'true_false',
				'instructions'  => __( 'When on, uninstalling the plugin will delete ALL complaint posts, terms, and options. This cannot be undone.', 'nera-complaints' ),
				'ui'            => 1,
				'ui_on_text'    => __( 'Yes', 'nera-complaints' ),
				'ui_off_text'   => __( 'No', 'nera-complaints' ),
				'default_value' => 0,
				'wrapper'       => array( 'width' => '50' ),
			),
		);

		acf_add_local_field_group(
			array(
				'key'                   => self::FIELD_GROUP_KEY,
				'title'                 => __( 'Complaints', 'nera-complaints' ),
				'fields'                => $fields,
				'location'              => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => self::OPTIONS_SLUG,
						),
					),
				),
				'menu_order'            => 20,
				'position'              => 'normal',
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
				'active'                => true,
				'description'           => '',
			)
		);
	}

	// ── Protected getter ──────────────────────────────────────────────────────

	/**
	 * Read a field from this options page with a fallback (safe before ACF is present/saved).
	 *
	 * @param string $name     ACF field name.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	protected static function get( $name, $fallback ) {
		if ( ! function_exists( 'get_field' ) ) {
			return $fallback;
		}
		$value = get_field( $name, self::OPTIONS_POST_ID );
		if ( null === $value || '' === $value || false === $value ) {
			return $fallback;
		}
		return $value;
	}

	// ── Public typed getters ──────────────────────────────────────────────────

	/**
	 * Whether the complaints feature is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		if ( ! function_exists( 'get_field' ) ) {
			return false;
		}
		return (bool) get_field( 'nera_cmp_enabled', self::OPTIONS_POST_ID );
	}

	/**
	 * The Fluent Form ID to listen to. Returns 0 when not configured.
	 *
	 * @return int
	 */
	public static function form_id() {
		return (int) self::get( 'nera_cmp_form_id', 0 );
	}

	/**
	 * Fluent Form field-name map.
	 *
	 * @return array {
	 *   @type string $name     Field name for customer name.
	 *   @type string $email    Field name for email.
	 *   @type string $phone    Field name for phone.
	 *   @type string $order    Field name for order reference.
	 *   @type string $category Field name for complaint category.
	 *   @type string $message  Field name for message/details.
	 * }
	 */
	public static function field_map() {
		return array(
			'name'     => (string) self::get( 'nera_cmp_map_name', 'names' ),
			'email'    => (string) self::get( 'nera_cmp_map_email', 'email' ),
			'phone'    => (string) self::get( 'nera_cmp_map_phone', 'phone' ),
			'order'    => (string) self::get( 'nera_cmp_map_order', 'order_ref' ),
			'category' => (string) self::get( 'nera_cmp_map_category', 'complaint_category' ),
			'message'  => (string) self::get( 'nera_cmp_map_message', 'message' ),
		);
	}

	/**
	 * Acknowledgement SLA in working days.
	 *
	 * @return int
	 */
	public static function ack_days() {
		return max( 0, (int) self::get( 'nera_cmp_ack_days', 5 ) );
	}

	/**
	 * Full-response SLA in working days.
	 *
	 * @return int
	 */
	public static function response_days() {
		return max( 0, (int) self::get( 'nera_cmp_response_days', 40 ) );
	}

	/**
	 * Bank / public holidays excluded from SLA counts.
	 *
	 * @return string[] Array of Y-m-d strings.
	 */
	public static function bank_holidays() {
		$raw  = (string) self::get( 'nera_cmp_bank_holidays', '' );
		$days = array();
		foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $line ) ) {
				$days[] = $line;
			}
		}
		return $days;
	}

	/**
	 * Email address to receive new-complaint notifications and overdue digests.
	 *
	 * @return string
	 */
	public static function notify_email() {
		$email = (string) self::get( 'nera_cmp_notify_email', '' );
		if ( '' === $email || ! is_email( $email ) ) {
			$email = (string) get_option( 'admin_email', '' );
		}
		return $email;
	}

	/**
	 * ADR body name.
	 *
	 * @return string
	 */
	public static function adr_name() {
		return (string) self::get( 'nera_cmp_adr_name', '' );
	}

	/**
	 * ADR body URL.
	 *
	 * @return string
	 */
	public static function adr_url() {
		return (string) self::get( 'nera_cmp_adr_url', '' );
	}

	/**
	 * ADR body email.
	 *
	 * @return string
	 */
	public static function adr_email() {
		return (string) self::get( 'nera_cmp_adr_email', '' );
	}

	/**
	 * ADR body phone.
	 *
	 * @return string
	 */
	public static function adr_phone() {
		return (string) self::get( 'nera_cmp_adr_phone', '' );
	}

	/**
	 * Retention period in months. 0 means disabled.
	 *
	 * @return int
	 */
	public static function retention_months() {
		return max( 0, (int) self::get( 'nera_cmp_retention_months', 0 ) );
	}

	// ── Import handler ────────────────────────────────────────────────────────

	/**
	 * Handle the "Import Complaints Form" admin-post action.
	 *
	 * Reads the bundled JSON, creates a Fluent Form, persists the new form ID
	 * into the ACF option, and seeds the field-map defaults when they are empty.
	 */
	public static function handle_import_form() {
		// Security checks.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'nera-complaints' ) );
		}
		check_admin_referer( 'nera_cmp_import_form' );

		// Redirect target — back to the referring page (the options screen).
		$redirect = wp_get_referer();
		if ( ! $redirect ) {
			$redirect = admin_url( 'admin.php?page=' . self::OPTIONS_SLUG );
		}

		// Guard: Fluent Forms must be active.
		if ( ! class_exists( '\FluentForm\App\Models\Form' ) ) {
			wp_safe_redirect(
				add_query_arg( 'nera_cmp_notice', 'fluent_missing', $redirect )
			);
			exit;
		}

		// Read the bundled form JSON.
		$json_path = defined( 'NERA_CMP_PLUGIN_DIR' ) ? NERA_CMP_PLUGIN_DIR . 'assets/fluent-form-complaints.json' : '';
		if ( ! $json_path || ! file_exists( $json_path ) ) {
			wp_safe_redirect(
				add_query_arg( 'nera_cmp_notice', 'json_missing', $redirect )
			);
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local filesystem read, not HTTP.
		$raw = file_get_contents( $json_path );
		$json = json_decode( $raw, true );

		if ( ! is_array( $json ) || empty( $json['title'] ) || empty( $json['form_fields'] ) ) {
			wp_safe_redirect(
				add_query_arg( 'nera_cmp_notice', 'json_invalid', $redirect )
			);
			exit;
		}

		// Create the Fluent Form via FormService::store() rather than a bare
		// Form::create(). store() runs the full create flow: Form::prepare() (which
		// sets created_by / created_at / updated_at) AND writes the default FormMeta
		// rows (formSettings, notifications) — without those meta rows the form does
		// not render or submit correctly. We create a blank form, then stamp our
		// bundled complaint fields onto it. Verified against
		// fluentform/app/Services/Form/FormService.php::store() and the 'blank_form'
		// predefined template in app/Models/Traits/PredefinedForms.php.
		$title = sanitize_text_field( $json['title'] );
		$form  = null;

		try {
			$service = new \FluentForm\App\Services\Form\FormService();
			$form    = $service->store(
				array(
					'title'      => $title,
					'predefined' => 'blank_form',
				)
			);

			if ( $form && ! empty( $form->id ) ) {
				// store() appends " (#id)" to the title; reset it and apply our fields.
				$form->title       = $title;
				$form->form_fields = wp_json_encode( $json['form_fields'] );
				$form->save();
			}
		} catch ( \Exception $e ) {
			$form = null;
		}

		if ( ! $form || empty( $form->id ) ) {
			wp_safe_redirect(
				add_query_arg( 'nera_cmp_notice', 'create_failed', $redirect )
			);
			exit;
		}

		$new_id = (int) $form->id;

		// Persist the new form ID into the ACF option.
		if ( function_exists( 'update_field' ) ) {
			update_field( 'nera_cmp_form_id', $new_id, self::OPTIONS_POST_ID );
		} else {
			update_option( 'options_nera_cmp_form_id', $new_id );
		}

		// Seed field-map defaults only when currently empty (do not overwrite user config).
		$defaults = array(
			'nera_cmp_map_name'     => 'names',
			'nera_cmp_map_email'    => 'email',
			'nera_cmp_map_phone'    => 'phone',
			'nera_cmp_map_order'    => 'order_ref',
			'nera_cmp_map_category' => 'complaint_category',
			'nera_cmp_map_message'  => 'message',
		);

		foreach ( $defaults as $field_name => $default_value ) {
			$current = function_exists( 'get_field' )
				? get_field( $field_name, self::OPTIONS_POST_ID )
				: get_option( 'options_' . $field_name );

			if ( empty( $current ) ) {
				if ( function_exists( 'update_field' ) ) {
					update_field( $field_name, $default_value, self::OPTIONS_POST_ID );
				} else {
					update_option( 'options_' . $field_name, $default_value );
				}
			}
		}

		wp_safe_redirect(
			add_query_arg( 'nera_cmp_notice', 'imported', $redirect )
		);
		exit;
	}
}
