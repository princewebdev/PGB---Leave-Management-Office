<?php
if (!defined('ABSPATH')) exit;

class PGB_Leave_Manager {
    
    public static function submit_leave_request($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_requests';
        
        // Validate dates
        $start = new DateTime($data['start_date']);
        $end = new DateTime($data['end_date']);
        
        if ($end < $start) {
            return array(
                'success' => false,
                'message' => 'End date must be after start date'
            );
        }
        
        // Calculate total days (including start and end date)
        $interval = $start->diff($end);
        $total_days = $interval->days + 1;
        
        // Check if user has enough balance
        $balance = self::get_leave_balance($data['user_id'], date('Y'));
        
        if (!$balance) {
            // Initialize balance if doesn't exist
            self::initialize_user_balance($data['user_id']);
            $balance = self::get_leave_balance($data['user_id'], date('Y'));
        }
        
        $leave_type_column = self::get_leave_column($data['leave_type']);
        
        if ($balance[$leave_type_column] < $total_days) {
            return array(
                'success' => false,
                'message' => 'Insufficient leave balance. Available: ' . $balance[$leave_type_column] . ' days'
            );
        }

        // Insert leave request
        $result = $wpdb->insert($table, array(
            'user_id' => $data['user_id'],
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'total_days' => $total_days,
            'reason' => sanitize_textarea_field($data['reason']),
            'status' => 'pending'
        ));

        if ($result) {
            $user_id = $data['user_id'];
            $leave_type = sanitize_textarea_field($data['leave_type']);
            $start_date = sanitize_textarea_field($data['start_date']);
            $end_date = sanitize_textarea_field($data['end_date']);
            $reason = sanitize_textarea_field($data['reason']);

            // Send email
            PGB_Email_Handler::send_submit_email($user_id, $leave_type, $start_date, $end_date, $reason);

            //send Pumble notification
            PGB_Pumble_Integration::send_submit_notification($user_id, $leave_type, $start_date, $end_date, $reason);

            return array(
                'success' => true,
                'message' => 'Leave request submitted successfully',
                'request_id' => $wpdb->insert_id
            );
        }
        
        return array(
            'success' => false,
            'message' => 'Failed to submit leave request'
        );

        
    }
    
    public static function approve_leave($request_id, $approver_id) {
        global $wpdb;
        $table_requests = $wpdb->prefix . 'pgb_leave_requests';
        
        // Get leave request details
        $request = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_requests WHERE id = %d",
            $request_id
        ));
        
        if (!$request) {
            return array('success' => false, 'message' => 'Request not found');
        }
        
        if ($request->status !== 'pending') {
            return array('success' => false, 'message' => 'Request already processed');
        }
        
        // Update leave request
        $updated = $wpdb->update(
            $table_requests,
            array(
                'status' => 'approved',
                'approved_by' => $approver_id,
                'approved_date' => current_time('mysql')
            ),
            array('id' => $request_id)
        );
        
        if ($updated === false) {
            return array('success' => false, 'message' => 'Failed to update request');
        }
        
        // Deduct from leave balance
        self::deduct_leave_balance($request->user_id, $request->leave_type, $request->total_days);
        
        // Send Pumble notification
        PGB_Pumble_Integration::send_approval_notification($request, $approver_id);

        // Send email to employee
        PGB_Email_Handler::send_approval_email($request, $approver_id);
        return array('success' => true, 'message' => 'Leave approved successfully');

    }
    
    public static function reject_leave($request_id, $reason) {
        global $wpdb;
        $table_requests = $wpdb->prefix . 'pgb_leave_requests';
        
        // Get leave request details
        $request = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_requests WHERE id = %d",
            $request_id
        ));
        
        if (!$request) {
            return array('success' => false, 'message' => 'Request not found');
        }
        
        if ($request->status !== 'pending') {
            return array('success' => false, 'message' => 'Request already processed');
        }
        
        // Update leave request
        $updated = $wpdb->update(
            $table_requests,
            array(
                'status' => 'rejected',
                'rejection_reason' => sanitize_textarea_field($reason)
            ),
            array('id' => $request_id)
        );
        
        if ($updated === false) {
            return array('success' => false, 'message' => 'Failed to update request');
        }
        
        // Send email to employee
        PGB_Email_Handler::send_rejection_email($request, $reason);

        // Send Pumble notification
        PGB_Pumble_Integration::send_reject_notification($request, $reason);

        return array('success' => true, 'message' => 'Leave rejected');
    }
    
    public static function get_leave_balance($user_id, $year) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_balances';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d AND year = %d",
            $user_id, $year
        ), ARRAY_A);
    }
    
    public static function initialize_user_balance($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_balances';
        $current_year = date('Y');
        
        $wpdb->insert($table, array(
            'user_id' => $user_id,
            'year' => $current_year,
            'casual_leave' => 16,
            'sick_leave' => 14,
            'maternity_leave' => 60,
            'paternity_leave' => 10
        ));
    }
    
    private static function deduct_leave_balance($user_id, $leave_type, $days) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_balances';
        $column = self::get_leave_column($leave_type);
        $current_year = date('Y');
        
        $wpdb->query($wpdb->prepare(
            "UPDATE $table SET $column = $column - %f WHERE user_id = %d AND year = %d",
            $days, $user_id, $current_year
        ));
    }
    
    private static function get_leave_column($leave_type) {
        $map = array(
            'Casual Leave' => 'casual_leave',
            'Sick Leave' => 'sick_leave',
            'Maternity Leave' => 'maternity_leave',
            'Paternity Leave' => 'paternity_leave'
        );
        return isset($map[$leave_type]) ? $map[$leave_type] : 'casual_leave';
    }
    
    public static function get_user_leave_requests($user_id, $status = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_requests';
        
        $query = $wpdb->prepare("SELECT * FROM $table WHERE user_id = %d", $user_id);
        if ($status) {
            $query .= $wpdb->prepare(" AND status = %s", $status);
        }
        $query .= " ORDER BY created_at DESC";
        
        return $wpdb->get_results($query);
    }
    
    public static function get_all_leave_requests($status = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'pgb_leave_requests';
        
        $query = "SELECT * FROM $table";
        if ($status) {
            $query .= $wpdb->prepare(" WHERE status = %s", $status);
        }
        $query .= " ORDER BY created_at DESC";
        
        return $wpdb->get_results($query);
    }
    
    public static function get_leave_types() {
        return array(
            'Casual Leave',
            'Sick Leave',
            'Maternity Leave',
            'Paternity Leave'
        );
    }
}


    