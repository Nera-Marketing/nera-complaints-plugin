<?php
/**
 * Admin UI: list columns, sortable/filterable columns, status meta box,
 * CSV export, and asset enqueues for the nera_complaint CPT.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_CMP_Admin
 */
class Nera_CMP_Admin {

	/**
	 * Register all admin hooks.
	 *
	 * The admin_post handler is registered unconditionally (runs on frontend/admin
	 * post.php requests). Everything else is guarded by is_admin().
	 *
	 * @return void
	 */
	public static function init() {
		// Always register: admin-post handler (runs on non-admin contexts too when
		// the request targets admin-post.php directly).
		add_action( 'admin_post_nera_cmp_export_csv', array( __CLASS__, 'export_csv' ) );

		// Open-entry redirect: marks the complaint Read, then sends the admin to
		// the Fluent Forms entry. Registered unconditionally (admin-post.php).
		add_action( 'admin_post_nera_cmp_open_entry', array( __CLASS__, 'open_entry' ) );

		if ( ! is_admin() ) {
			return;
		}

		// List table columns.
		add_filter( 'manage_nera_complaint_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_nera_complaint_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-nera_complaint_sortable_columns', array( __CLASS__, 'sortable_columns' ) );

		// Filtering.
		add_action( 'restrict_manage_posts', array( __CLASS__, 'restrict_filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'pre_get_posts' ) );

		// Row action: link straight to the Fluent Forms entry.
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );

		// Meta box.
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_nera_complaint', array( __CLASS__, 'save' ), 10, 2 );

		// Assets.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );

		// Disable block editor for this CPT.
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'disable_block_editor' ), 10, 2 );
	}

	// -------------------------------------------------------------------------
	// List table columns
	// -------------------------------------------------------------------------

	/**
	 * Rebuild column list: drop default title + date, add our custom columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function columns( array $columns ): array {
		$new = array();

		// Checkbox must stay first.
		if ( isset( $columns['cb'] ) ) {
			$new['cb'] = $columns['cb'];
		}

		$new['nera_cmp_reference']                        = esc_html__( 'Reference', 'nera-complaints' );
		$new['nera_cmp_customer']                         = esc_html__( 'Customer', 'nera-complaints' );
		$new[ 'taxonomy-' . Nera_CMP_CPT::TAX_CATEGORY ] = esc_html__( 'Category', 'nera-complaints' );
		$new[ 'taxonomy-' . Nera_CMP_CPT::TAX_STATUS ]   = esc_html__( 'Status', 'nera-complaints' );
		$new['nera_cmp_received']                         = esc_html__( 'Received', 'nera-complaints' );
		$new['nera_cmp_sla']                              = esc_html__( 'SLA', 'nera-complaints' );

		return $new;
	}

	/**
	 * Render a custom column cell.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'nera_cmp_reference':
				$ref = (string) get_post_meta( $post_id, '_nera_cmp_reference', true );
				$url = self::open_entry_url( $post_id );
				if ( '' !== $url ) {
					echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><strong>' . esc_html( $ref ) . '</strong></a>';
				} else {
					echo '<strong>' . esc_html( $ref ) . '</strong>';
				}
				break;

			case 'nera_cmp_customer':
				$name  = (string) get_post_meta( $post_id, '_nera_cmp_customer_name', true );
				$email = (string) get_post_meta( $post_id, '_nera_cmp_customer_email', true );
				if ( $name ) {
					echo esc_html( $name );
				}
				if ( $email ) {
					if ( $name ) {
						echo '<br>';
					}
					// antispambot obfuscates email in HTML output.
					echo antispambot( $email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- antispambot produces safe HTML entities
				}
				if ( ! $name && ! $email ) {
					echo '&mdash;';
				}
				break;

			case 'nera_cmp_received':
				$ts = (int) get_post_meta( $post_id, '_nera_cmp_received_at', true );
				if ( $ts > 0 ) {
					echo esc_html( wp_date( 'j M Y, H:i', $ts ) );
				} else {
					echo '&mdash;';
				}
				break;

			case 'nera_cmp_sla':
				self::render_sla_badges( $post_id );
				break;
		}
	}

	/**
	 * Build the Fluent Forms entries URL for a complaint.
	 *
	 * Deep-links to the specific entry when the form + entry IDs are stored;
	 * otherwise to the linked form's entries list; '' when no form is resolvable.
	 *
	 * @param int $post_id Complaint post ID.
	 * @return string
	 */
	private static function fluent_entry_url( int $post_id ): string {
		$form_id = (int) get_post_meta( $post_id, '_nera_cmp_fluent_form_id', true );
		if ( $form_id <= 0 && class_exists( 'Nera_CMP_Settings' ) ) {
			$form_id = (int) Nera_CMP_Settings::form_id();
		}
		if ( $form_id <= 0 ) {
			return '';
		}

		$entries_url = admin_url( 'admin.php?page=fluent_forms&route=entries&form_id=' . $form_id );
		$entry_id    = (int) get_post_meta( $post_id, '_nera_cmp_fluent_entry_id', true );

		return $entry_id > 0 ? $entries_url . '#/entries/' . $entry_id : $entries_url;
	}

	/**
	 * Nonced admin-post URL that marks the complaint Read, then redirects to the
	 * Fluent entry. Returns '' when there is no Fluent entry to open.
	 *
	 * @param int $post_id Complaint post ID.
	 * @return string
	 */
	private static function open_entry_url( int $post_id ): string {
		if ( '' === self::fluent_entry_url( $post_id ) ) {
			return '';
		}
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=nera_cmp_open_entry&complaint=' . $post_id ),
			'nera_cmp_open_entry_' . $post_id
		);
	}

	/**
	 * admin-post handler: mark the complaint Read (first open only) and redirect
	 * to its Fluent Forms entry.
	 *
	 * @return void
	 */
	public static function open_entry(): void {
		$post_id = isset( $_GET['complaint'] ) ? absint( $_GET['complaint'] ) : 0;

		// Use the complaints management cap (private CPT posts make the per-post
		// edit_post meta cap require edit_private_nera_complaints, which is not granted).
		if ( $post_id <= 0 || ! current_user_can( 'edit_nera_complaints' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this entry.', 'nera-complaints' ) );
		}

		check_admin_referer( 'nera_cmp_open_entry_' . $post_id );

		// Mark Read on first open — never override a later workflow status.
		if ( class_exists( 'Nera_CMP_Record' ) ) {
			$current = Nera_CMP_Record::current_status( $post_id );
			if ( in_array( $current, array( '', 'new' ), true ) ) {
				Nera_CMP_Record::set_status( $post_id, 'read', __( '(opened Fluent Forms entry).', 'nera-complaints' ) );
			}
		}

		$target = self::fluent_entry_url( $post_id );
		if ( '' === $target ) {
			$target = (string) get_edit_post_link( $post_id, '' );
		}

		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Add a "View Fluent entry" row action on the complaints list.
	 *
	 * @param array    $actions Existing row actions.
	 * @param \WP_Post $post    Current post.
	 * @return array
	 */
	public static function row_actions( array $actions, \WP_Post $post ): array {
		if ( Nera_CMP_CPT::POST_TYPE !== $post->post_type ) {
			return $actions;
		}

		$url = self::open_entry_url( (int) $post->ID );
		if ( '' !== $url ) {
			$actions['nera_cmp_view_entry'] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'View Fluent entry', 'nera-complaints' ) . '</a>';
		}

		return $actions;
	}

	/**
	 * Render SLA ack + response badges for the given post.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private static function render_sla_badges( int $post_id ): void {
		if ( ! class_exists( 'Nera_CMP_SLA' ) ) {
			return;
		}

		$state = Nera_CMP_SLA::sla_state( $post_id );

		// Map sla_state values to badge modifier + label.
		$state_map = array(
			'overdue'  => array( 'mod' => 'overdue', 'label' => __( 'Overdue', 'nera-complaints' ) ),
			'due_soon' => array( 'mod' => 'due',     'label' => __( 'Due soon', 'nera-complaints' ) ),
			'ok'       => array( 'mod' => 'ok',      'label' => __( 'On track', 'nera-complaints' ) ),
			'done'     => array( 'mod' => 'done',    'label' => __( 'Done', 'nera-complaints' ) ),
		);

		$ack_info      = isset( $state_map[ $state['ack'] ] ) ? $state_map[ $state['ack'] ] : $state_map['ok'];
		$response_info = isset( $state_map[ $state['response'] ] ) ? $state_map[ $state['response'] ] : $state_map['ok'];

		printf(
			'<span class="nera-cmp-badge nera-cmp-badge--%s">%s</span> <span class="nera-cmp-badge nera-cmp-badge--%s">%s</span>',
			esc_attr( $ack_info['mod'] ),
			esc_html( sprintf(
				/* translators: %s: SLA state label */
				__( 'Ack: %s', 'nera-complaints' ),
				$ack_info['label']
			) ),
			esc_attr( $response_info['mod'] ),
			esc_html( sprintf(
				/* translators: %s: SLA state label */
				__( 'Resp: %s', 'nera-complaints' ),
				$response_info['label']
			) )
		);
	}

	// -------------------------------------------------------------------------
	// Sortable columns
	// -------------------------------------------------------------------------

	/**
	 * Declare which columns are sortable and which meta key they sort by.
	 *
	 * @param array $columns Existing sortable columns.
	 * @return array
	 */
	public static function sortable_columns( array $columns ): array {
		$columns['nera_cmp_reference'] = '_nera_cmp_seq';
		$columns['nera_cmp_received']  = '_nera_cmp_received_at';
		return $columns;
	}

	// -------------------------------------------------------------------------
	// Filtering — restrict_manage_posts + pre_get_posts
	// -------------------------------------------------------------------------

	/**
	 * Render dropdown filters + CSV export button on the complaint list screen.
	 *
	 * @param string $post_type Current post type.
	 * @return void
	 */
	public static function restrict_filters( string $post_type ): void {
		if ( Nera_CMP_CPT::POST_TYPE !== $post_type ) {
			return;
		}

		// Status dropdown.
		$status_selected = isset( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ? sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_dropdown_categories(
			array(
				'show_option_all' => esc_html__( 'All Statuses', 'nera-complaints' ),
				'taxonomy'        => Nera_CMP_CPT::TAX_STATUS,
				'name'            => Nera_CMP_CPT::TAX_STATUS,
				'value_field'     => 'slug',
				'selected'        => $status_selected,
				'hide_empty'      => 0,
				'orderby'         => 'name',
			)
		);

		// Category dropdown.
		$category_selected = isset( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ? sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_dropdown_categories(
			array(
				'show_option_all' => esc_html__( 'All Categories', 'nera-complaints' ),
				'taxonomy'        => Nera_CMP_CPT::TAX_CATEGORY,
				'name'            => Nera_CMP_CPT::TAX_CATEGORY,
				'value_field'     => 'slug',
				'selected'        => $category_selected,
				'hide_empty'      => 0,
				'orderby'         => 'name',
			)
		);

		// CSV export button (preserves current filters).
		$export_url = self::export_url();
		printf(
			'<a href="%s" class="button nera-cmp-export-btn">%s</a>',
			esc_url( $export_url ),
			esc_html__( 'Export CSV', 'nera-complaints' )
		);
	}

	/**
	 * Build the CSV export URL, preserving status/category filter GET params.
	 *
	 * @return string
	 */
	private static function export_url(): string {
		$args = array( 'action' => 'nera_cmp_export_csv' );

		// Preserve current filters.
		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args[ Nera_CMP_CPT::TAX_STATUS ] = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args[ Nera_CMP_CPT::TAX_CATEGORY ] = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		return wp_nonce_url(
			add_query_arg( $args, admin_url( 'admin-post.php' ) ),
			'nera_cmp_export',
			'nera_cmp_export_nonce'
		);
	}

	/**
	 * Translate custom orderby values and apply taxonomy filters on pre_get_posts.
	 *
	 * @param \WP_Query $query Current WP_Query.
	 * @return void
	 */
	public static function pre_get_posts( \WP_Query $query ): void {
		if ( ! $query->is_main_query() ) {
			return;
		}

		// Only act on the admin nera_complaint list screen.
		if ( ! is_admin() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . Nera_CMP_CPT::POST_TYPE !== $screen->id ) {
			return;
		}

		// Translate sortable column orderby.
		$orderby = $query->get( 'orderby' );
		if ( '_nera_cmp_seq' === $orderby ) {
			$query->set( 'meta_key', '_nera_cmp_seq' );
			$query->set( 'orderby', 'meta_value_num' );
		} elseif ( '_nera_cmp_received_at' === $orderby ) {
			$query->set( 'meta_key', '_nera_cmp_received_at' );
			$query->set( 'orderby', 'meta_value_num' );
		}

		// Apply taxonomy dropdown filters.
		$tax_query = (array) $query->get( 'tax_query' );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ) {
			$slug = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) );
			if ( $slug ) {
				$tax_query[] = array(
					'taxonomy' => Nera_CMP_CPT::TAX_STATUS,
					'field'    => 'slug',
					'terms'    => $slug,
				);
			}
		}

		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ) {
			$slug = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) );
			if ( $slug ) {
				$tax_query[] = array(
					'taxonomy' => Nera_CMP_CPT::TAX_CATEGORY,
					'field'    => 'slug',
					'terms'    => $slug,
				);
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! empty( $tax_query ) ) {
			$query->set( 'tax_query', $tax_query );
		}
	}

	// -------------------------------------------------------------------------
	// Meta boxes
	// -------------------------------------------------------------------------

	/**
	 * Add custom Complaint Status meta box; remove the default taxonomy checkbox UI.
	 *
	 * @return void
	 */
	public static function add_meta_boxes(): void {
		// Remove the default hierarchical checkbox meta box for complaint_status.
		remove_meta_box( 'complaint_statusdiv', Nera_CMP_CPT::POST_TYPE, 'side' );

		// Link to the original submission in Fluent Forms (full content lives there).
		add_meta_box(
			'nera_cmp_fluent_metabox',
			esc_html__( 'Form submission', 'nera-complaints' ),
			array( __CLASS__, 'render_fluent_metabox' ),
			Nera_CMP_CPT::POST_TYPE,
			'side',
			'high'
		);

		// Add our single-select status meta box.
		add_meta_box(
			'nera_cmp_status_metabox',
			esc_html__( 'Complaint Status', 'nera-complaints' ),
			array( __CLASS__, 'render_status_metabox' ),
			Nera_CMP_CPT::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Render the "Form submission" meta box: links to the originating Fluent Forms
	 * entry (where the full submitted content lives) and to all entries for the
	 * complaints form linked in Theme Settings.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public static function render_fluent_metabox( \WP_Post $post ): void {
		$post_id  = (int) $post->ID;
		$form_id  = (int) get_post_meta( $post_id, '_nera_cmp_fluent_form_id', true );
		if ( $form_id <= 0 && class_exists( 'Nera_CMP_Settings' ) ) {
			$form_id = (int) Nera_CMP_Settings::form_id();
		}
		$entry_id = (int) get_post_meta( $post_id, '_nera_cmp_fluent_entry_id', true );

		if ( $form_id <= 0 ) {
			echo '<p>' . esc_html__( 'No Fluent Forms form is linked in Theme Settings → Nera Features → Complaints.', 'nera-complaints' ) . '</p>';
			return;
		}

		$entries_url = admin_url( 'admin.php?page=fluent_forms&route=entries&form_id=' . $form_id );

		echo '<p>' . esc_html__( 'The full submitted content is stored in Fluent Forms.', 'nera-complaints' ) . '</p>';

		if ( $entry_id > 0 ) {
			$open_url = self::open_entry_url( $post_id );
			echo '<p><a class="button button-primary" href="' . esc_url( $open_url ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'View this entry in Fluent Forms', 'nera-complaints' ) . '</a></p>';
			echo '<p class="description">' . esc_html( sprintf( /* translators: %d: Fluent Forms entry ID */ __( 'Fluent Forms entry #%d — opening marks this complaint Read.', 'nera-complaints' ), $entry_id ) ) . '</p>';
		}

		echo '<p><a href="' . esc_url( $entries_url ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'View all complaint form entries', 'nera-complaints' ) . '</a></p>';
	}

	/**
	 * Render the Complaint Status meta box HTML.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public static function render_status_metabox( \WP_Post $post ): void {
		wp_nonce_field( 'nera_cmp_status', 'nera_cmp_status_nonce' );

		// Get all status terms in defined order.
		$terms = get_terms(
			array(
				'taxonomy'   => Nera_CMP_CPT::TAX_STATUS,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);

		// Get currently assigned status (single term).
		$current_terms = wp_get_object_terms( $post->ID, Nera_CMP_CPT::TAX_STATUS, array( 'fields' => 'slugs' ) );
		$current_slug  = ( is_array( $current_terms ) && ! empty( $current_terms ) ) ? $current_terms[0] : Nera_CMP_CPT::STATUS_NEW_SLUG;

		echo '<select name="nera_cmp_status_slug" id="nera_cmp_status_slug" style="width:100%">';

		if ( is_array( $terms ) && ! empty( $terms ) ) {
			// Use the contract-defined order for the status terms.
			$ordered_slugs = array( 'new', 'read', 'acknowledged', 'in-progress', 'resolved', 'escalated', 'closed', 'trashed' );
			$terms_by_slug = array();
			foreach ( $terms as $term ) {
				$terms_by_slug[ $term->slug ] = $term;
			}

			foreach ( $ordered_slugs as $slug ) {
				if ( ! isset( $terms_by_slug[ $slug ] ) ) {
					continue;
				}
				$term = $terms_by_slug[ $slug ];
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $term->slug ),
					selected( $current_slug, $term->slug, false ),
					esc_html( $term->name )
				);
			}

			// Any terms not in the ordered list (future-proof).
			foreach ( $terms as $term ) {
				if ( ! in_array( $term->slug, $ordered_slugs, true ) ) {
					printf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $term->slug ),
						selected( $current_slug, $term->slug, false ),
						esc_html( $term->name )
					);
				}
			}
		}

		echo '</select>';
	}

	// -------------------------------------------------------------------------
	// Save post
	// -------------------------------------------------------------------------

	/**
	 * Handle status changes on post save: verify nonce + cap, set taxonomy term,
	 * insert audit note, update change-tracking meta.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public static function save( int $post_id, \WP_Post $post ): void {
		// Skip autosaves.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Verify nonce.
		if (
			! isset( $_POST['nera_cmp_status_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nera_cmp_status_nonce'] ) ), 'nera_cmp_status' )
		) {
			return;
		}

		// Capability check. Use the management cap: complaints are private CPT posts,
		// so the per-post edit_post meta cap would require edit_private_nera_complaints
		// (not granted), blocking status saves even for administrators.
		if ( ! current_user_can( 'edit_nera_complaints' ) ) {
			return;
		}

		if ( ! isset( $_POST['nera_cmp_status_slug'] ) ) {
			return;
		}

		$new_slug = sanitize_text_field( wp_unslash( $_POST['nera_cmp_status_slug'] ) );

		// Validate slug is a real term in complaint_status.
		$new_term = get_term_by( 'slug', $new_slug, Nera_CMP_CPT::TAX_STATUS );
		if ( ! $new_term || is_wp_error( $new_term ) ) {
			return;
		}

		// Get current status slug for comparison.
		$current_terms = wp_get_object_terms( $post_id, Nera_CMP_CPT::TAX_STATUS, array( 'fields' => 'slugs' ) );
		$old_slug      = ( is_array( $current_terms ) && ! empty( $current_terms ) ) ? $current_terms[0] : '';

		// Set new status (replace = false means append, but we pass a single-element array).
		wp_set_object_terms( $post_id, $new_slug, Nera_CMP_CPT::TAX_STATUS, false );

		// If status actually changed, add audit note + update tracking meta.
		if ( $old_slug !== $new_slug ) {
			$current_user = wp_get_current_user();

			$old_term     = $old_slug ? get_term_by( 'slug', $old_slug, Nera_CMP_CPT::TAX_STATUS ) : null;
			$old_label    = ( $old_term && ! is_wp_error( $old_term ) ) ? $old_term->name : $old_slug;
			$new_label    = $new_term->name;

			// Insert audit note as a comment of type nera_cmp_note.
			wp_insert_comment(
				array(
					'comment_post_ID'  => $post_id,
					'comment_type'     => 'nera_cmp_note',
					'comment_content'  => sprintf(
						/* translators: 1: old status label, 2: new status label */
						__( 'Status changed from %1$s to %2$s', 'nera-complaints' ),
						$old_label,
						$new_label
					),
					'user_id'          => $current_user->ID,
					'comment_approved' => 1,
				)
			);

			// Update change-tracking meta.
			update_post_meta( $post_id, '_nera_cmp_status_changed_at', current_time( 'timestamp' ) );
			update_post_meta( $post_id, '_nera_cmp_status_changed_by', $current_user->ID );
		}
	}

	// -------------------------------------------------------------------------
	// CSV export
	// -------------------------------------------------------------------------

	/**
	 * Stream a CSV export of complaints to the browser.
	 *
	 * Secured by: current_user_can('edit_nera_complaints') + check_admin_referer.
	 * Respects current status/category GET filters.
	 * Guards against CSV formula injection (= + - @).
	 *
	 * @return void
	 */
	public static function export_csv(): void {
		if ( ! current_user_can( 'edit_nera_complaints' ) ) {
			wp_die( esc_html__( 'You do not have permission to export complaints.', 'nera-complaints' ) );
		}

		check_admin_referer( 'nera_cmp_export', 'nera_cmp_export_nonce' );

		// Build query args.
		$query_args = array(
			'post_type'      => Nera_CMP_CPT::POST_TYPE,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		);

		$tax_query = array();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) ) {
			$status_slug = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_STATUS ] ) );
			if ( $status_slug ) {
				$tax_query[] = array(
					'taxonomy' => Nera_CMP_CPT::TAX_STATUS,
					'field'    => 'slug',
					'terms'    => $status_slug,
				);
			}
		}

		if ( ! empty( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) ) {
			$category_slug = sanitize_text_field( wp_unslash( $_GET[ Nera_CMP_CPT::TAX_CATEGORY ] ) );
			if ( $category_slug ) {
				$tax_query[] = array(
					'taxonomy' => Nera_CMP_CPT::TAX_CATEGORY,
					'field'    => 'slug',
					'terms'    => $category_slug,
				);
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		$posts = get_posts( $query_args );

		// Stream headers.
		$filename = 'complaints-' . wp_date( 'Y-m-d' ) . '.csv';
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen

		// BOM for Excel UTF-8 compatibility.
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fwrite

		// Header row — exact per contract.
		fputcsv( $output, array(
			'Reference',
			'Received',
			'Status',
			'Category',
			'Name',
			'Email',
			'Phone',
			'Order Ref',
			'Ack Due',
			'Response Due',
			'Message',
		) );

		foreach ( $posts as $post ) {
			$id = $post->ID;

			// Get taxonomy terms.
			$status_terms   = wp_get_object_terms( $id, Nera_CMP_CPT::TAX_STATUS, array( 'fields' => 'names' ) );
			$category_terms = wp_get_object_terms( $id, Nera_CMP_CPT::TAX_CATEGORY, array( 'fields' => 'names' ) );

			$status_label   = ( is_array( $status_terms ) && ! empty( $status_terms ) ) ? $status_terms[0] : '';
			$category_label = ( is_array( $category_terms ) && ! empty( $category_terms ) ) ? $category_terms[0] : '';

			// Timestamps → formatted dates.
			$received_ts    = (int) get_post_meta( $id, '_nera_cmp_received_at', true );
			$ack_due_ts     = (int) get_post_meta( $id, '_nera_cmp_ack_due', true );
			$response_due_ts = (int) get_post_meta( $id, '_nera_cmp_response_due', true );

			$received_str    = $received_ts > 0 ? wp_date( 'Y-m-d H:i', $received_ts ) : '';
			$ack_due_str     = $ack_due_ts > 0 ? wp_date( 'Y-m-d H:i', $ack_due_ts ) : '';
			$response_due_str = $response_due_ts > 0 ? wp_date( 'Y-m-d H:i', $response_due_ts ) : '';

			$row = array(
				(string) get_post_meta( $id, '_nera_cmp_reference', true ),
				$received_str,
				$status_label,
				$category_label,
				(string) get_post_meta( $id, '_nera_cmp_customer_name', true ),
				(string) get_post_meta( $id, '_nera_cmp_customer_email', true ),
				(string) get_post_meta( $id, '_nera_cmp_customer_phone', true ),
				(string) get_post_meta( $id, '_nera_cmp_order_ref', true ),
				$ack_due_str,
				$response_due_str,
				(string) get_post_meta( $id, '_nera_cmp_message', true ),
			);

			// Formula-injection guard: prefix any cell starting with = + - @ with a single quote.
			$row = array_map(
				static function ( string $cell ): string {
					if ( $cell !== '' && in_array( $cell[0], array( '=', '+', '-', '@' ), true ) ) {
						return "'" . $cell;
					}
					return $cell;
				},
				$row
			);

			fputcsv( $output, $row );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
		exit;
	}

	// -------------------------------------------------------------------------
	// Assets
	// -------------------------------------------------------------------------

	/**
	 * Enqueue admin CSS on nera_complaint list and edit screens.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public static function assets( string $hook ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		$is_cpt_screen = (
			'edit-' . Nera_CMP_CPT::POST_TYPE === $screen->id ||
			( Nera_CMP_CPT::POST_TYPE === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) )
		);

		if ( ! $is_cpt_screen ) {
			return;
		}

		wp_enqueue_style(
			'nera-cmp-admin',
			NERA_CMP_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			NERA_CMP_VERSION
		);
	}

	// -------------------------------------------------------------------------
	// Block editor
	// -------------------------------------------------------------------------

	/**
	 * Disable block editor for the nera_complaint post type.
	 *
	 * @param bool   $use       Whether to use the block editor.
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function disable_block_editor( bool $use, string $post_type ): bool {
		if ( Nera_CMP_CPT::POST_TYPE === $post_type ) {
			return false;
		}
		return $use;
	}
}
