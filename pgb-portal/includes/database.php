<?php
if (!defined('ABSPATH')) exit;

function pgb_portal_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    // Leave requests table
    $table_leave_requests = $wpdb->prefix . 'pgb_leave_requests';
    $sql1 = "CREATE TABLE IF NOT EXISTS $table_leave_requests (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        leave_type varchar(50) NOT NULL,
        start_date date NOT NULL,
        end_date date NOT NULL,
        total_days decimal(5,1) NOT NULL,
        reason text NOT NULL,
        status varchar(20) DEFAULT 'pending',
        approved_by bigint(20) DEFAULT NULL,
        approved_date datetime DEFAULT NULL,
        rejection_reason text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY status (status)
    ) $charset_collate;";
    
    // Leave balances table
    $table_leave_balances = $wpdb->prefix . 'pgb_leave_balances';
    $sql2 = "CREATE TABLE IF NOT EXISTS $table_leave_balances (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        year int(4) NOT NULL,
        casual_leave decimal(5,1) DEFAULT 16,
        sick_leave decimal(5,1) DEFAULT 14,
        maternity_leave decimal(5,1) DEFAULT 60,
        paternity_leave decimal(5,1) DEFAULT 10,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY user_year (user_id, year)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
}

function pgb_portal_initialize_leave_balances() {
    global $wpdb;
    $current_year = date('Y');
    $table_balances = $wpdb->prefix . 'pgb_leave_balances';
    
    $users = get_users();
    
    foreach ($users as $user) {
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_balances WHERE user_id = %d AND year = %d",
            $user->ID, $current_year
        ));
        
        if (!$exists) {
            $wpdb->insert($table_balances, array(
                'user_id' => $user->ID,
                'year' => $current_year,
                'casual_leave' => 16,
                'sick_leave' => 14,
                'maternity_leave' => 60,
                'paternity_leave' => 10
            ));
        }
    }
}