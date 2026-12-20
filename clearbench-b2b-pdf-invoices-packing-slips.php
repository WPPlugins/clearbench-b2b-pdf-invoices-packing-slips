<?php
/**
 * Plugin Name: ClearBench B2B PDF Invoices & Packing Slips
 * Plugin URI: https://clearbenchapps.com/invoices/
 * Description: Reconcile WooCommerce tax and line totals before numbering an invoice. Compare later changes and print or save the original as PDF.
 * Author: ClearBench Apps
 * Author URI: https://clearbenchapps.com/
 * Version: 1.0.0
 * Requires at least: 7.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 10.0
 * WC tested up to: 11.3
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clearbench-b2b-pdf-invoices-packing-slips
 *
 * @package ClearBenchB2B
 */

namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

const PLUGIN_FILE = __FILE__;
const VERSION     = '1.0.0';

require_once __DIR__ . '/includes/class-ledger.php';
require_once __DIR__ . '/includes/class-documents.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-view.php';
require_once __DIR__ . '/includes/class-admin.php';

register_activation_hook( __FILE__, array( Ledger::class, 'install' ) );
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'woocommerce_init', array( Settings::class, 'checkout' ) );
		add_action( 'woocommerce_privacy_before_remove_order_personal_data', array( Ledger::class, 'anonymize' ) );
		add_action( 'woocommerce_delete_order', array( Ledger::class, 'retire' ) );
		add_filter( 'woocommerce_privacy_export_order_personal_data', array( Ledger::class, 'export' ), 10, 2 );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( Settings::class, 'menu' ) );
			add_action( 'admin_post_clearbench_save', array( Settings::class, 'save' ) );
			add_action( 'admin_post_clearbench_view', array( Admin::class, 'preview' ) );
			add_action( 'admin_post_clearbench_issue', array( Admin::class, 'issue' ) );
			add_action( 'woocommerce_admin_order_data_after_order_details', array( Admin::class, 'buttons' ) );
			add_filter( 'woocommerce_admin_order_actions', array( Admin::class, 'actions' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( Admin::class, 'icons' ) );
		}
	}
);
