<?php
if (!defined('ABSPATH')) exit;

// Check user capabilities
if (!current_user_can('manage_options')) {
    wp_die('You do not have sufficient permissions to access this page.');
}

// Save settings
if (isset($_POST['pgb_save_settings']) && check_admin_referer('pgb_portal_settings')) {
    update_option('pgb_portal_pumble_webhook', sanitize_text_field($_POST['pumble_webhook']));
    
    echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully!</p></div>';
}

// Test webhook
if (isset($_POST['pgb_test_webhook']) && check_admin_referer('pgb_portal_test_webhook')) {
    $webhook_url = sanitize_text_field($_POST['test_webhook_url']);
    $result = PGB_Pumble_Integration::test_webhook($webhook_url);
    
    if ($result['success']) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($result['message']) . '</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($result['message']) . '</p></div>';
    }
}

$pumble_webhook = get_option('pgb_portal_pumble_webhook', '');
?>

<div class="wrap pgb-portal-wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="pgb-portal-container">
        <!-- Pumble Integration Settings -->
        <div class="pgb-form-card">
            <h2>Pumble Integration</h2>
            <p>Configure Pumble webhook to receive notifications when leave requests are approved.</p>
            
            <form method="post" action="">
                <?php wp_nonce_field('pgb_portal_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="pumble_webhook">Pumble Webhook URL</label>
                        </th>
                        <td>
                            <input type="url" 
                                   name="pumble_webhook" 
                                   id="pumble_webhook" 
                                   value="<?php echo esc_attr($pumble_webhook); ?>" 
                                   class="large-text"
                                   placeholder="https://api.pumble.com/workspaces/xxxxx/...">
                            <p class="description">
                                Enter your Pumble incoming webhook URL. 
                                <a href="https://pumble.com/help/integrations/incoming-webhooks/" target="_blank">
                                    Learn how to create a webhook
                                </a>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" name="pgb_save_settings" class="button button-primary">
                        Save Settings
                    </button>
                </p>
            </form>
        </div>

        <!-- Test Webhook -->
        <?php if (!empty($pumble_webhook)): ?>
        <div class="pgb-form-card">
            <h2>Test Webhook</h2>
            <p>Send a test message to your Pumble channel to verify the integration.</p>
            
            <form method="post" action="">
                <?php wp_nonce_field('pgb_portal_test_webhook'); ?>
                <input type="hidden" name="test_webhook_url" value="<?php echo esc_attr($pumble_webhook); ?>">
                
                <p class="submit">
                    <button type="submit" name="pgb_test_webhook" class="button button-secondary">
                        <span class="dashicons dashicons-admin-plugins"></span>
                        Send Test Message
                    </button>
                </p>
            </form>
        </div>
        <?php endif; ?>

        <!-- Instructions -->
        <div class="pgb-form-card">
            <h2>How to Set Up Pumble Integration</h2>
            <ol>
                <li>Log in to your Pumble workspace</li>
                <li>Go to the channel where you want to receive notifications</li>
                <li>Click on the channel settings (gear icon)</li>
                <li>Select "Integrations" → "Incoming Webhooks"</li>
                <li>Click "Add Incoming Webhook"</li>
                <li>Copy the webhook URL and paste it above</li>
                <li>Save settings and test the webhook</li>
            </ol>
        </div>

        <!-- Leave Balance Management -->
        <div class="pgb-form-card">
            <h2>Leave Balance Settings</h2>
            <p>Default annual leave allocations:</p>
            <ul>
                <li><strong>Casual Leave:</strong> 16 days per year</li>
                <li><strong>Sick Leave:</strong> 14 days per year</li>
                <li><strong>Maternity Leave:</strong> 60 days (total during employment)</li>
                <li><strong>Paternity Leave:</strong> 10 days (total during employment)</li>
            </ul>
            <p class="description">
                Note: To modify these values, you'll need to update the database directly or extend the plugin.
            </p>
        </div>

        <!-- SMPT -->
         <!-- SMTP Settings Card -->
<div class="pgb-form-card">
    <h2>SMTP Settings</h2>
    <p>Configure SMTP to send emails reliably from your plugin.</p>

    <form method="post" action="">
        <?php wp_nonce_field('pgb_portal_smtp_settings'); ?>

        <?php
        $smtp_host = get_option('pgb_smtp_host', '');
        $smtp_port = get_option('pgb_smtp_port', 587);
        $smtp_user = get_option('pgb_smtp_user', '');
        $smtp_pass = get_option('pgb_smtp_pass', '');
        $smtp_secure = get_option('pgb_smtp_secure', 'tls'); // tls/ssl/none
        $smtp_from_email = get_option('pgb_smtp_from_email', '');
        $smtp_from_name = get_option('pgb_smtp_from_name', '');
        ?>

        <table class="form-table">
            <tr>
                <th scope="row"><label for="smtp_host">SMTP Host</label></th>
                <td><input type="text" name="smtp_host" id="smtp_host" value="<?php echo esc_attr($smtp_host); ?>" class="regular-text"></td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_port">SMTP Port</label></th>
                <td><input type="number" name="smtp_port" id="smtp_port" value="<?php echo esc_attr($smtp_port); ?>" class="small-text"></td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_user">SMTP Username</label></th>
                <td><input type="text" name="smtp_user" id="smtp_user" value="<?php echo esc_attr($smtp_user); ?>" class="regular-text"></td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_pass">SMTP Password</label></th>
                <td><input type="password" name="smtp_pass" id="smtp_pass" value="<?php echo esc_attr($smtp_pass); ?>" class="regular-text"></td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_secure">Encryption</label></th>
                <td>
                    <select name="smtp_secure" id="smtp_secure">
                        <option value="none" <?php selected($smtp_secure, 'none'); ?>>None</option>
                        <option value="ssl" <?php selected($smtp_secure, 'ssl'); ?>>SSL</option>
                        <option value="tls" <?php selected($smtp_secure, 'tls'); ?>>TLS</option>
                    </select>
                </td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_from_email">From Email</label></th>
                <td><input type="email" name="smtp_from_email" id="smtp_from_email" value="<?php echo esc_attr($smtp_from_email); ?>" class="regular-text"></td>
            </tr>

            <tr>
                <th scope="row"><label for="smtp_from_name">From Name</label></th>
                <td><input type="text" name="smtp_from_name" id="smtp_from_name" value="<?php echo esc_attr($smtp_from_name); ?>" class="regular-text"></td>
            </tr>
        </table>

        <p class="submit">
            <button type="submit" name="pgb_save_smtp" class="button button-primary">Save SMTP Settings</button>
        </p>
    </form>
</div>

<?php
// Save SMTP settings
if (isset($_POST['pgb_save_smtp']) && check_admin_referer('pgb_portal_smtp_settings')) {
    update_option('pgb_smtp_host', sanitize_text_field($_POST['smtp_host']));
    update_option('pgb_smtp_port', intval($_POST['smtp_port']));
    update_option('pgb_smtp_user', sanitize_text_field($_POST['smtp_user']));
    update_option('pgb_smtp_pass', sanitize_text_field($_POST['smtp_pass']));
    update_option('pgb_smtp_secure', sanitize_text_field($_POST['smtp_secure']));
    update_option('pgb_smtp_from_email', sanitize_email($_POST['smtp_from_email']));
    update_option('pgb_smtp_from_name', sanitize_text_field($_POST['smtp_from_name']));

    echo '<div class="notice notice-success is-dismissible"><p>SMTP settings saved successfully!</p></div>';
}

// Apply SMTP settings via phpmailer_init
add_action('phpmailer_init', function($phpmailer) {
    $host = get_option('pgb_smtp_host');
    $port = get_option('pgb_smtp_port', 587);
    $user = get_option('pgb_smtp_user');
    $pass = get_option('pgb_smtp_pass');
    $secure = get_option('pgb_smtp_secure', 'tls');
    $from_email = get_option('pgb_smtp_from_email');
    $from_name = get_option('pgb_smtp_from_name');

    if (!empty($host) && !empty($from_email)) {
        $phpmailer->isSMTP();
        $phpmailer->Host = $host;
        $phpmailer->Port = $port;
        $phpmailer->SMTPAuth = !empty($user) && !empty($pass);
        $phpmailer->Username = $user;
        $phpmailer->Password = $pass;
        $phpmailer->SMTPSecure = ($secure !== 'none') ? $secure : '';
        $phpmailer->From = $from_email;
        $phpmailer->FromName = $from_name ?: 'PGB Portal';
    }
});
?>

    </div>
</div>