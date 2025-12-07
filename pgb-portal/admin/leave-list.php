<?php
if (!defined('ABSPATH')) exit;

$current_user_id = get_current_user_id();
$is_manager = current_user_can('edit_posts');

// Determine which requests to show
if (!isset($is_manage_page)) {
    // My Leaves page - show current user's requests
    $requests = PGB_Leave_Manager::get_user_leave_requests($current_user_id);
    $balance = PGB_Leave_Manager::get_leave_balance($current_user_id, date('Y'));
    $page_title = 'My Leaves';
} else {
    // Manage page - show all requests
    $requests = PGB_Leave_Manager::get_all_leave_requests();
    $page_title = 'Manage Leave Requests';
}

// Filter by status if set
$filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
?>

<div class="wrap pgb-portal-wrap">
    <h1><?php echo esc_html($page_title); ?></h1>
    
    <?php if (!isset($is_manage_page)): ?>
        <!-- Show balance only on My Leaves page -->
        <div class="pgb-balance-card">
            <h2>Your Leave Balance (<?php echo date('Y'); ?>)</h2>
            <div class="pgb-balance-grid">
                <div class="pgb-balance-item">
                    <span class="pgb-balance-label">Casual Leave</span>
                    <span class="pgb-balance-value"><?php echo number_format($balance['casual_leave'], 1); ?> days</span>
                </div>
                <div class="pgb-balance-item">
                    <span class="pgb-balance-label">Sick Leave</span>
                    <span class="pgb-balance-value"><?php echo number_format($balance['sick_leave'], 1); ?> days</span>
                </div>
                <div class="pgb-balance-item">
                    <span class="pgb-balance-label">Maternity Leave</span>
                    <span class="pgb-balance-value"><?php echo number_format($balance['maternity_leave'], 1); ?> days</span>
                </div>
                <div class="pgb-balance-item">
                    <span class="pgb-balance-label">Paternity Leave</span>
                    <span class="pgb-balance-value"><?php echo number_format($balance['paternity_leave'], 1); ?> days</span>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="pgb-portal-container">
        <!-- Filter Tabs -->
        <div class="pgb-filter-tabs">
            <a href="?page=<?php echo isset($is_manage_page) ? 'pgb-portal-manage' : 'pgb-portal'; ?>&status=all" 
               class="pgb-tab <?php echo $filter_status === 'all' ? 'active' : ''; ?>">
                All
            </a>
            <a href="?page=<?php echo isset($is_manage_page) ? 'pgb-portal-manage' : 'pgb-portal'; ?>&status=pending" 
               class="pgb-tab <?php echo $filter_status === 'pending' ? 'active' : ''; ?>">
                Pending
            </a>
            <a href="?page=<?php echo isset($is_manage_page) ? 'pgb-portal-manage' : 'pgb-portal'; ?>&status=approved" 
               class="pgb-tab <?php echo $filter_status === 'approved' ? 'active' : ''; ?>">
                Approved
            </a>
            <a href="?page=<?php echo isset($is_manage_page) ? 'pgb-portal-manage' : 'pgb-portal'; ?>&status=rejected" 
               class="pgb-tab <?php echo $filter_status === 'rejected' ? 'active' : ''; ?>">
                Rejected
            </a>
        </div>

        <div id="pgb-list-message" style="display:none;"></div>

        <!-- Leave Requests Table -->
        <table class="wp-list-table widefat fixed striped pgb-leave-table">
            <thead>
                <tr>
                    <?php if (isset($is_manage_page)): ?>
                        <th>Employee</th>
                    <?php endif; ?>
                    <th>Leave Type</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <?php if ($is_manager && isset($is_manage_page)): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="<?php echo isset($is_manage_page) ? ($is_manager ? '9' : '8') : '7'; ?>" 
                            style="text-align: center; padding: 40px;">
                            <span class="dashicons dashicons-calendar-alt" style="font-size: 48px; opacity: 0.3;"></span>
                            <p style="margin-top: 10px; color: #666;">No leave requests found.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <?php
                        // Apply status filter
                        if ($filter_status !== 'all' && $request->status !== $filter_status) {
                            continue;
                        }
                        
                        $user_info = get_userdata($request->user_id);
                        $status_class = 'pgb-status-' . $request->status;
                        ?>
                        <tr data-request-id="<?php echo esc_attr($request->id); ?>">
                            <?php if (isset($is_manage_page)): ?>
                                <td>
                                    
                                    <strong><?php echo esc_html( isset($user_info->display_name) ? $user_info->display_name : ""); ?></strong>
                                    <br>
                                    <!-- <small><?php echo esc_html( isset($user_info->user_email) ? $user_info->user_email : ''); ?></small> -->
                                </td>
                            <?php endif; ?>
                            <td><?php echo esc_html($request->leave_type); ?></td>
                            <td><?php echo date('M j, Y', strtotime($request->start_date)); ?></td>
                            <td><?php echo date('M j, Y', strtotime($request->end_date)); ?></td>
                            <td><?php echo number_format($request->total_days, 1); ?></td>
                            <td>
                                <div class="pgb-reason-cell">
                                    <?php echo esc_html(substr($request->reason, 0, 100)); ?>
                                    <?php if (strlen($request->reason) > 100): ?>
                                        ...
                                        <button type="button" class="button-link pgb-show-full-reason">Show more</button>
                                        <div class="pgb-full-reason" style="display:none;">
                                            <?php echo esc_html($request->reason); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="pgb-status-badge <?php echo esc_attr($status_class); ?>">
                                    <?php echo esc_html(ucfirst($request->status)); ?>
                                </span>
                                <?php if ($request->status === 'approved' && $request->approved_by): ?>
                                    <?php $approver = get_userdata($request->approved_by); ?>
                                    <br><small>by <?php echo esc_html($approver->display_name); ?></small>
                                    <br><small><?php echo date('M j, Y', strtotime($request->approved_date)); ?></small>
                                <?php endif; ?>
                                <?php if ($request->status === 'rejected' && $request->rejection_reason): ?>
                                    <br><small class="pgb-rejection-reason">
                                        Reason: <?php echo esc_html($request->rejection_reason); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($request->created_at)); ?></td>
                            <?php if ($is_manager && isset($is_manage_page)): ?>
                                <td>
                                    <?php if ($request->status === 'pending'): ?>
                                        <button type="button" 
                                                class="button button-small button-primary pgb-approve-btn" 
                                                data-request-id="<?php echo esc_attr($request->id); ?>">
                                            <span class="dashicons dashicons-yes"></span> Approve
                                        </button>
                                        <button type="button" 
                                                class="button button-small pgb-reject-btn" 
                                                data-request-id="<?php echo esc_attr($request->id); ?>">
                                            <span class="dashicons dashicons-no"></span> Reject
                                        </button>
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Rejection Modal -->
<?php if ($is_manager && isset($is_manage_page)): ?>
<div id="pgb-reject-modal" class="pgb-modal" style="display:none;">
    <div class="pgb-modal-content">
        <span class="pgb-modal-close">&times;</span>
        <h2>Reject Leave Request</h2>
        <form id="pgb-reject-form">
            <input type="hidden" id="reject-request-id" name="request_id">
            <p>
                <label for="rejection-reason">Reason for Rejection:</label>
                <textarea id="rejection-reason" 
                          name="reason" 
                          class="large-text" 
                          rows="5" 
                          placeholder="Please provide a reason for rejecting this leave request"
                          required></textarea>
            </p>
            <p>
                <button type="submit" class="button button-primary">Confirm Rejection</button>
                <button type="button" class="button pgb-modal-close-btn">Cancel</button>
            </p>
        </form>
    </div>
</div>
<?php endif; ?>