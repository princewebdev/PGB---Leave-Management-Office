<?php
if (!defined('ABSPATH')) exit;

$current_user_id = get_current_user_id();
$balance = PGB_Leave_Manager::get_leave_balance($current_user_id, date('Y'));
$leave_types = PGB_Leave_Manager::get_leave_types();

if (!$balance) {
    PGB_Leave_Manager::initialize_user_balance($current_user_id);
    $balance = PGB_Leave_Manager::get_leave_balance($current_user_id, date('Y'));
}
?>

<div class="wrap pgb-portal-wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="pgb-portal-container">
        <!-- Leave Balance Card -->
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

        <!-- Leave Request Form -->
        <div class="pgb-form-card">
            <h2>Submit Leave Request</h2>
            
            <div id="pgb-message" style="display:none;"></div>
            
            <form id="pgb-leave-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="leave_type">Leave Type <span class="required">*</span></label>
                        </th>
                        <td>
                            <select name="leave_type" id="leave_type" class="regular-text" required>
                                <option value="">Select Leave Type</option>
                                <?php foreach ($leave_types as $type): ?>
                                    <option value="<?php echo esc_attr($type); ?>">
                                        <?php echo esc_html($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="start_date">Start Date <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="date" name="start_date" id="start_date" 
                                   class="regular-text" 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   required>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="end_date">End Date <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="date" name="end_date" id="end_date" 
                                   class="regular-text" 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   required>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="reason">Reason <span class="required">*</span></label>
                        </th>
                        <td>
                            <textarea name="reason" id="reason" 
                                      class="large-text" 
                                      rows="5" 
                                      placeholder="Please provide a reason for your leave request"
                                      required>
                            </textarea>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary button-large" id="submit-leave-btn">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        Submit Leave Request
                    </button>
                </p>
            </form>
        </div>
    </div>
</div>