<?php
if (!defined('ABSPATH')) exit;
add_action('admin_menu', 'pgb_portal_add_menu');

function pgb_portal_add_menu() {
    // Main menu for all users
    add_menu_page(
        'PGB Portal',
        'PGB Portal',
        'read',
        'pgb-portal',
        'pgb_portal_dashboard_page',
        'dashicons-calendar-alt',
        30
    );
    
    // Submenu: My Leaves (for all users)
    add_submenu_page(
        'pgb-portal',
        'My Leaves',
        'My Leaves',
        'read',
        'pgb-portal',
        'pgb_portal_dashboard_page'
    );
    
    // Submenu: Request Leave
    add_submenu_page(
        'pgb-portal',
        'Request Leave',
        'Request Leave',
        'read',
        'pgb-portal-request',
        'pgb_portal_request_page'
    );
    
    // Submenu: Manage Requests (only for admins and editors)
    if (current_user_can('edit_posts')) {
        add_submenu_page(
            'pgb-portal',
            'Manage Requests',
            'Manage Requests',
            'edit_posts',
            'pgb-portal-manage',
            'pgb_portal_manage_page'
        );
    }
    
    // Submenu: Settings (only for admins)
    if (current_user_can('manage_options')) {
        add_submenu_page(
            'pgb-portal',
            'Settings',
            'Settings',
            'manage_options',
            'pgb-portal-settings',
            'pgb_portal_settings_page'
        );
    }
}

function pgb_portal_dashboard_page() {
    $current_user_id = get_current_user_id();
    $requests = PGB_Leave_Manager::get_user_leave_requests($current_user_id);
    $balance = PGB_Leave_Manager::get_leave_balance($current_user_id, date('Y'));
    
    include PGB_PORTAL_PATH . 'admin/leave-list.php';
}

function pgb_portal_request_page() {
    include PGB_PORTAL_PATH . 'admin/leave-form.php';
}

function pgb_portal_manage_page() {
    $requests = PGB_Leave_Manager::get_all_leave_requests();
    $is_manage_page = true;
    
    include PGB_PORTAL_PATH . 'admin/leave-list.php';
}

function pgb_portal_settings_page() {
    include PGB_PORTAL_PATH . 'admin/settings.php';
}