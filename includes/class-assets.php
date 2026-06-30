<?php
/**
 * Assets — enqueue front-end stylesheet on the complaints page.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and enqueues the plugin's front-end stylesheet.
 */
class Nera_CMP_Assets {

	const STYLE_HANDLE = 'nera-cmp';

	/** @var bool Whether styles have been queued this request. */
	protected static $queued = false;

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
	}

	/**
	 * Enqueue when viewing the complaints page or when a shortcode is present.
	 */
	public static function maybe_enqueue() {
		if ( is_admin() || self::$queued ) {
			return;
		}

		if ( self::should_load() ) {
			self::enqueue_styles();
		}
	}

	/**
	 * Force-enqueue styles (called from shortcode renderers).
	 */
	public static function enqueue_styles() {
		if ( self::$queued ) {
			return;
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			NERA_CMP_PLUGIN_URL . 'assets/css/complaints.css',
			array(),
			NERA_CMP_VERSION
		);

		self::$queued = true;
	}

	/**
	 * Whether the current request needs complaints styles.
	 *
	 * @return bool
	 */
	protected static function should_load() {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post ) {
			return false;
		}

		$content = (string) $post->post_content;
		$tags    = array(
			'nera_complaints_page',
			'nera_complaints_form',
			'nera_complaints_timeframes',
			'nera_complaints_adr',
		);

		foreach ( $tags as $tag ) {
			if ( has_shortcode( $content, $tag ) ) {
				return true;
			}
		}

		$page_id = (int) get_option( 'nera_cmp_page_id', 0 );
		if ( $page_id > 0 && (int) $post->ID === $page_id ) {
			return true;
		}

		if ( 'complaints' === $post->post_name ) {
			return true;
		}

		return false;
	}
}
