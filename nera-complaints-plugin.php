<?php
/**
 * Plugin Name: Nera – Complaints
 * Plugin URI: https://github.com/Nera-Marketing/nera-complaints-plugin
 * Description: UK voluntary-code complaints handling: footer-linked Complaints page, Fluent Forms submission logged as a private CPT with SLA timeframes, designated-email routing, ADR escalation, GDPR retention.
 * Version: 1.0.2
 * Author: Nera
 * Text Domain: nera-complaints
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Nera_Complaints
 */

use YahnisElsts\PluginUpdateChecker\v5p5\Vcs\GitHubApi;

defined( 'ABSPATH' ) || exit;

define( 'NERA_CMP_VERSION', '1.0.2' );
define( 'NERA_CMP_PLUGIN_FILE', __FILE__ );
define( 'NERA_CMP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NERA_CMP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * GitHub updates (Plugin Update Checker v5.5). On by default when `lib/plugin-update-checker/load-v5p5.php` exists.
 * Parity with nera-spending-amount-limit-plugin.
 *
 * Disable:      define( 'NERA_CMP_DISABLE_GITHUB_UPDATES', true );
 * Private repo: define( 'NERA_CMP_GITHUB_TOKEN', 'ghp_...' );
 * Custom URL:   define( 'NERA_CMP_GITHUB_REPO_URL', 'https://github.com/Owner/repo/' );  (or filter nera_cmp_github_repo_url)
 *
 * PUC reads the `Version` header from the GitHub ref it selects. Bump `Version` + `NERA_CMP_VERSION` for every
 * release, then tag/push to match. A custom setReleaseFilter (always true) + maxReleases > 1
 * makes GitHubApi use the paginated /releases endpoint instead of /latest (which 404s without a GitHub "latest"
 * release). enableReleaseAssets() prefers the attached `nera-complaints-plugin-<version>.zip` over the tag tarball.
 *
 * @link https://github.com/YahnisElsts/plugin-update-checker
 */
if ( ! defined( 'NERA_CMP_DISABLE_GITHUB_UPDATES' ) || ! NERA_CMP_DISABLE_GITHUB_UPDATES ) {
	$nera_cmp_github_repo_default = 'https://github.com/Nera-Marketing/nera-complaints-plugin/';
	if ( defined( 'NERA_CMP_GITHUB_REPO_URL' ) && is_string( NERA_CMP_GITHUB_REPO_URL ) && NERA_CMP_GITHUB_REPO_URL !== '' ) {
		$nera_cmp_github_repo_default = NERA_CMP_GITHUB_REPO_URL;
	}
	$nera_cmp_github_repo = apply_filters( 'nera_cmp_github_repo_url', $nera_cmp_github_repo_default );

	$nera_cmp_puc_loader = NERA_CMP_PLUGIN_DIR . 'lib/plugin-update-checker/load-v5p5.php';
	if ( is_readable( $nera_cmp_puc_loader ) ) {
		require_once $nera_cmp_puc_loader;
		// Fourth argument: check period in hours (PUC default is 12).
		$nera_cmp_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			$nera_cmp_github_repo,
			__FILE__,
			'nera-complaints',
			6
		);
		$nera_cmp_update_checker->setBranch( 'main' );

		if ( defined( 'NERA_CMP_GITHUB_TOKEN' ) && is_string( NERA_CMP_GITHUB_TOKEN ) && NERA_CMP_GITHUB_TOKEN !== '' ) {
			$nera_cmp_update_checker->setAuthentication( NERA_CMP_GITHUB_TOKEN );
		}

		// GitHub-hosted updates carry no plugin icon, so the Dashboard → Updates and
		// Plugins screens show a blank logo. Inject the bundled logo.png as the icon.
		$nera_cmp_update_checker->addResultFilter(
			static function ( $plugin_info ) {
				if ( is_object( $plugin_info ) && is_readable( NERA_CMP_PLUGIN_DIR . 'logo.png' ) ) {
					$logo                 = NERA_CMP_PLUGIN_URL . 'logo.png';
					$plugin_info->icons = array(
						'1x'      => $logo,
						'2x'      => $logo,
						'default' => $logo,
					);
				}
				return $plugin_info;
			}
		);

		$nera_cmp_puc_vcs = $nera_cmp_update_checker->getVcsApi();
		if ( $nera_cmp_puc_vcs instanceof GitHubApi ) {
			$nera_cmp_puc_vcs->setReleaseFilter(
				static function ( $version_number, $release_object ) {
					unset( $version_number, $release_object );
					return true;
				},
				\YahnisElsts\PluginUpdateChecker\v5p5\Vcs\Api::RELEASE_FILTER_SKIP_PRERELEASE,
				20
			);
			$nera_cmp_puc_vcs->enableReleaseAssets();
		}
	}
}

require_once NERA_CMP_PLUGIN_DIR . 'includes/class-settings.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-cpt.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-activator.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-reference.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-record.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-sla.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-emails.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-fluent-bridge.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-admin.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-assets.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-content.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once NERA_CMP_PLUGIN_DIR . 'includes/class-gdpr.php';

/**
 * Bootstrap plugin on plugins_loaded.
 */
function nera_cmp_init() {
	load_plugin_textdomain( 'nera-complaints', false, dirname( plugin_basename( NERA_CMP_PLUGIN_FILE ) ) . '/languages' );

	Nera_CMP_Settings::init();
	Nera_CMP_CPT::init();
	Nera_CMP_Admin::init();
	Nera_CMP_Assets::init();
	Nera_CMP_Shortcodes::init();
	Nera_CMP_SLA::init();
	Nera_CMP_Emails::init();
	Nera_CMP_GDPR::init();
	Nera_CMP_Fluent_Bridge::init();

	// One-time: migrate the auto-created Complaints page so it renders the form
	// shortcode instead of the old "paste your shortcode here" placeholder comment.
	add_action( 'admin_init', array( 'Nera_CMP_Activator', 'maybe_migrate_page_form' ) );
	// One-time: migrate legacy plain-HTML page content to the styled shortcode.
	add_action( 'init', array( 'Nera_CMP_Activator', 'maybe_migrate_page_design' ), 20 );
}
add_action( 'plugins_loaded', 'nera_cmp_init', 20 );

register_activation_hook( __FILE__, array( 'Nera_CMP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Nera_CMP_Activator', 'deactivate' ) );

/**
 * WooCommerce HPOS (custom order tables) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
