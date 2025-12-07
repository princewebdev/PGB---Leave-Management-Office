<?php
if (!defined('ABSPATH')) exit;

class PGB_Pumble_Integration {
    public static function send_submit_notification($user_id, $leave_type, $start_date, $end_date, $reason) {
        $webhook_url = get_option('pgb_portal_pumble_webhook');
        
        if (empty($webhook_url)) {
            return false;
        }
        
        $user = get_userdata($user_id);
        
        // if (!$user) {
        //     return false;
        // }
        
        $message = sprintf(
            "Dear %s,\n\n" .
            "Your leave request has been successfully submitted for review.\n\n" .
            "Request Details:\n" .
            "Leave Type: %s\n" .
            "Start Date: %s\n" .
            "End Date: %s\n" .
            "Duration: %s day(s)\n" .
            "Reason: %s\n\n" .
            "Your request is now pending approval. The HR department will review your request and notify you of the decision shortly.\n\n" .
            "If you have any questions, please contact the HR department.\n\n" .
            "Best regards,\n" .
            "PGB Portal",
            $user->display_name,
            $leave_type,
            date('F j, Y', strtotime($start_date)),
            date('F j, Y', strtotime($end_date)),
            self::calculate_leave_days($start_date, $end_date),
            $reason
        );
        
        $data = json_encode(array('text' => $message));
        
        $args = array(
            'body' => $data,
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 15,
            'sslverify' => true
        );
        
        $response = wp_remote_post($webhook_url, $args);
        
        if (is_wp_error($response)) {
            error_log('Pumble notification failed: ' . $response->get_error_message());
            return false;
        }
        
        return true;
    }

    public static function send_approval_notification($request, $approver_id) {
        $webhook_url = get_option('pgb_portal_pumble_webhook');
        
        if (empty($webhook_url)) {
            return false;
        }
        
        $user = get_userdata($request->user_id);
        $approver = get_userdata($approver_id);
        
        if (!$user) {
            return false;
        }
        
        $message = sprintf(
            "✅ *Leave Approved*\n\n" .
            "*Employee:* %s\n" .
            "*Leave Type:* %s\n" .
            "*Period:* %s to %s\n" .
            "*Days:* %s\n" .
            "*Approved by:* %s\n" .
            "*Date:* %s",
            $user->display_name,
            $request->leave_type,
            date('F j, Y', strtotime($request->start_date)),
            date('F j, Y', strtotime($request->end_date)),
            $request->total_days,
            $approver ? $approver->display_name : 'HR',
            date('F j, Y g:i A')
        );
        
        $data = json_encode(array('text' => $message));
        
        $args = array(
            'body' => $data,
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 15,
            'sslverify' => true
        );
        
        $response = wp_remote_post($webhook_url, $args);
        
        if (is_wp_error($response)) {
            error_log('Pumble notification failed: ' . $response->get_error_message());
            return false;
        }
        
        return true;
    }

     public static function send_reject_notification($request, $reason) {
        $webhook_url = get_option('pgb_portal_pumble_webhook');
        
        if (empty($webhook_url)) {
            return false;
        }
        
        $user = get_userdata($request->user_id);
        
        if (!$user) {
            return false;
        }
        
        $message = sprintf(
            "Dear %s,\n\n" .
            "Your leave request has been rejected.\n\n" .
            "Details:\n" .
            "Leave Type: %s\n" .
            "Period: %s to %s\n" .
            "Days: %s\n" .
            "Your Reason: %s\n\n" .
            "Rejection Reason: %s\n\n" .
            "If you have any questions, please contact HR.\n\n" .
            "Best regards,\n" .
            "PGB Portal",
            $user->display_name,
            $request->leave_type,
            date('F j, Y', strtotime($request->start_date)),
            date('F j, Y', strtotime($request->end_date)),
            $request->total_days,
            $request->reason,
            $reason
        );
        
        $data = json_encode(array('text' => $message));
        
        $args = array(
            'body' => $data,
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 15,
            'sslverify' => true
        );
        
        $response = wp_remote_post($webhook_url, $args);
        
        if (is_wp_error($response)) {
            error_log('Pumble notification failed: ' . $response->get_error_message());
            return false;
        }
        
        return true;
    }
    
    public static function test_webhook($webhook_url) {
        $message = "🔔 Test notification from PGB Portal\n\nIf you see this message, your Pumble integration is working correctly!";
        
        $data = json_encode(array('text' => $message));
        
        $args = array(
            'body' => $data,
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 15,
            'sslverify' => true
        );
        
        $response = wp_remote_post($webhook_url, $args);
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Failed to send test message: ' . $response->get_error_message()
            );
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code === 200) {
            return array(
                'success' => true,
                'message' => 'Test message sent successfully! Check your Pumble channel.'
            );
        }
        
        return array(
            'success' => false,
            'message' => 'Unexpected response code: ' . $response_code
        );
    }

    public static function calculate_leave_days($start_date, $end_date) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = $start->diff($end);
        return $interval->days + 1; // +1 to include both start and end dates
    }
}