<?php
/**
 * Plugin Name: PGB Portal
 * Plugin URI: https://yourcompany.com
 * Description: Leave management system for employees with Pumble integration
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourcompany.com
 * Text Domain: pgb-portal
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('PGB_PORTAL_VERSION', '1.0.0');
define('PGB_PORTAL_PATH', plugin_dir_path(__FILE__));
define('PGB_PORTAL_URL', plugin_dir_url(__FILE__));

// Include required files
require_once PGB_PORTAL_PATH . 'includes/database.php';
require_once PGB_PORTAL_PATH . 'includes/class-leave-manager.php';
require_once PGB_PORTAL_PATH . 'includes/class-email-handler.php';
require_once PGB_PORTAL_PATH . 'includes/class-pumble-integration.php';
require_once PGB_PORTAL_PATH . 'admin/admin-menu.php';

// Activation hook - creates database tables
register_activation_hook(__FILE__, 'pgb_portal_activate');
function pgb_portal_activate() {
    pgb_portal_create_tables();
    pgb_portal_initialize_leave_balances();
    flush_rewrite_rules();
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'pgb_portal_deactivate');
function pgb_portal_deactivate() {
    flush_rewrite_rules();
}

// Initialize plugin
add_action('plugins_loaded', 'pgb_portal_init');
function pgb_portal_init() {
    load_plugin_textdomain('pgb-portal', false, dirname(plugin_basename(__FILE__)) . '/languages');
}

// Enqueue scripts and styles
add_action('admin_enqueue_scripts', 'pgb_portal_enqueue_assets');
function pgb_portal_enqueue_assets($hook) {
    if (strpos($hook, 'pgb-portal') === false) {
        return;
    }
    
    wp_enqueue_style('pgb-portal-style', PGB_PORTAL_URL . 'assets/css/style.css', array(), PGB_PORTAL_VERSION);
    wp_enqueue_script('pgb-portal-script', PGB_PORTAL_URL . 'assets/js/script.js', array('jquery'), PGB_PORTAL_VERSION, true);
    
    wp_localize_script('pgb-portal-script', 'pgbPortal', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('pgb_portal_nonce')
    ));
}

// AJAX handlers
add_action('wp_ajax_pgb_submit_leave', 'pgb_ajax_submit_leave');
function pgb_ajax_submit_leave() {
    // check_ajax_referer('pgb_portal_nonce', 'nonce');
    
    $data = array(
        'user_id' => get_current_user_id(),
        'leave_type' => sanitize_text_field($_POST['leave_type']),
        'start_date' => sanitize_text_field($_POST['start_date']),
        'end_date' => sanitize_text_field($_POST['end_date']),
        'reason' => sanitize_textarea_field($_POST['reason'])
    );
    
    $result = PGB_Leave_Manager::submit_leave_request($data);
    wp_send_json($result);
}

add_action('wp_ajax_pgb_approve_leave', 'pgb_ajax_approve_leave');
function pgb_ajax_approve_leave() {
    check_ajax_referer('pgb_portal_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Unauthorized');
    }
    
    $request_id = intval($_POST['request_id']);
    $approver_id = get_current_user_id();
    
    $result = PGB_Leave_Manager::approve_leave($request_id, $approver_id);
    wp_send_json($result);
}

add_action('wp_ajax_pgb_reject_leave', 'pgb_ajax_reject_leave');
function pgb_ajax_reject_leave() {
    check_ajax_referer('pgb_portal_nonce', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Unauthorized');
    }
    
    $request_id = intval($_POST['request_id']);
    $reason = sanitize_textarea_field($_POST['reason']);
    
    $result = PGB_Leave_Manager::reject_leave($request_id, $reason);
    wp_send_json($result);
}

// Load WP-CLI commands if available
if (defined('WP_CLI') && WP_CLI) {
    require_once PGB_PORTAL_PATH . 'includes/class-wp-cli-commands.php';
}