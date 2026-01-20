<?php
/*
Plugin Name: Custom Deal Manager
Plugin URI: https://apps4all.iceteps.com
Description: Advanced deal management system for WooCommerce with headless support
Version: 1.8.4
Author: Copyright (C) 2023 IceTepS - Apps4All
Author URI: https://iceteps.com
Requires PHP: 7.4
WC requires at least: 6.0
Text Domain: cdm
Domain Path: /languages
*/

defined('ABSPATH') || exit;

// Define constants
define('CDM_PATH', plugin_dir_path(__FILE__));
define('CDM_URL', plugin_dir_url(__FILE__));

// Load plugin text domain for translations
function cdm_load_textdomain() {
    load_plugin_textdomain('cdm', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'cdm_load_textdomain', 9);

// Core plugin classes
require_once CDM_PATH . 'includes/class-cdm-post-types.php';
require_once CDM_PATH . 'includes/class-cdm-admin.php';
require_once CDM_PATH . 'includes/class-cdm-rest.php';
require_once CDM_PATH . 'includes/class-cdm-validation.php';
require_once CDM_PATH . 'includes/class-cdm-quick-edit.php';
require_once CDM_PATH . 'includes/class-cdm-sync.php';
require_once CDM_PATH . 'includes/class-cdm-order.php';
require_once CDM_PATH . 'includes/class-cdm-order-guard.php';

// Load ACF field definitions
require_once CDM_PATH . 'includes/acf-config/deals-fields.php';
require_once CDM_PATH . 'includes/acf-config/product-fields.php';

// Initialize plugin
add_action('plugins_loaded', function() {
    CDM_Post_Types::init();
    CDM_Admin::init();
    CDM_REST::init();
    CDM_Validation::init();
    CDM_Quick_Edit::init();
    CDM_Sync::init();
    CDM_Order::init();
}, 10);

// Register additional REST routes for headless support
add_action('rest_api_init', function() {
    CDM_REST::register_headless_routes();
});
