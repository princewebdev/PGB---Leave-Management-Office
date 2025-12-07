<?php
if (!defined('ABSPATH')) exit;

class PGB_Email_Handler {
    public static function send_submit_email( $user_id, $leave_type, $start_date, $end_date, $reason) {
        $user = get_userdata($user_id);
        
        $subject = 'Want to Leave - PGB Portal';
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

        error_log( print_r( $message , true ) ) ;

        
        // Set email headers
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
        );

        $to = [$user->user_email, get_option('admin_email') ];

        $mail_sent = wp_mail($to, $subject, $message, $headers);

        return $mail_sent;
    }

    public static function send_rejection_email($request, $reason) {
        $user = get_userdata($request->user_id);
        
        if (!$user) {
            return false;
        }
        
        $subject = 'Leave Request Rejected - PGB Portal';
        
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
        
        // Set email headers
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: PGB Portal <no-reply@pgb-portal.local>'
        );

        $mail_sent = wp_mail($user->user_email, $subject, $message, $headers);
        error_log( $mail_sent ) ;

        return $mail_sent;
    }
    
    public static function send_approval_email($request, $approver_id) {
        $user = get_userdata($request->user_id);
        $approver = get_userdata($approver_id);
        
        if (!$user) {
            return false;
        }
        
        $subject = 'Leave Request Approved - PGB Portal';
        
        $message = sprintf(
            "Dear %s,\n\n" .
            "Great news! Your leave request has been approved.\n\n" .
            "Details:\n" .
            "Leave Type: %s\n" .
            "Period: %s to %s\n" .
            "Days: %s\n" .
            "Approved by: %s\n\n" .
            "Enjoy your time off!\n\n" .
            "Best regards,\n" .
            "PGB Portal",
            $user->display_name,
            $request->leave_type,
            date('F j, Y', strtotime($request->start_date)),
            date('F j, Y', strtotime($request->end_date)),
            $request->total_days,
            $approver ? $approver->display_name : 'HR'
        );
        
        $headers = array('Content-Type: text/plain; charset=UTF-8');
        
        return wp_mail($user->user_email, $subject, $message, $headers);
    }

    public static function calculate_leave_days($start_date, $end_date) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = $start->diff($end);
        return $interval->days + 1; // +1 to include both start and end dates
    }
}