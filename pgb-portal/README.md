
# PGB Portal - Leave Management System

A comprehensive WordPress plugin for managing employee leave requests with Pumble integration.

## Features

- **Leave Request Submission** - Employees can submit leave requests with automatic balance checking
- **Leave Types**:
  - Casual Leave: 16 days/year
  - Sick Leave: 14 days/year
  - Maternity Leave: 60 days (total during employment)
  - Paternity Leave: 10 days (total during employment)
- **Approval Workflow** - Admins and Editors can approve/reject leave requests
- **Pumble Integration** - Automatic notifications to Pumble channel for approved leaves
- **Email Notifications** - Automatic email to employees when leave is rejected
- **Leave Balance Tracking** - Real-time balance updates
- **Role-based Access**:
  - Subscribers: Can submit and view their own leave requests
  - Editors & Administrators: Can approve/reject all leave requests

## Installation

1. Upload the `pgb-portal` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to PGB Portal → Settings to configure Pumble webhook
4. Done!

## Usage

### For Employees
1. Go to **PGB Portal → Request Leave**
2. Fill in the leave request form
3. Submit and wait for approval
4. Check status in **PGB Portal → My Leaves**

### For HR/Managers
1. Go to **PGB Portal → Manage Requests**
2. View all pending requests
3. Click Approve or Reject
4. Notifications are sent automatically

### Settings
1. Go to **PGB Portal → Settings**
2. Enter your Pumble webhook URL
3. Test the webhook connection
4. Save settings

## WP-CLI Commands
```bash
# Initialize leave balances for all users
wp pgb-portal init-balances

# Reset leave balances for a specific year
wp pgb-portal reset-balances 2026

# Show leave balance for a user
wp pgb-portal show-balance 2

# List all pending leave requests
wp pgb-portal list-pending

# Create leave balances for new year
wp pgb-portal create-year 2026

# Export leave data to CSV
wp pgb-portal export-csv --year=2025
```

## Pumble Setup

1. Log in to your Pumble workspace
2. Go to the channel for leave notifications
3. Click channel settings → Integrations → Incoming Webhooks
4. Create a new webhook and copy the URL
5. Paste it in PGB Portal Settings
6. Test the connection

## Database Tables

The plugin creates two custom tables:
- `wp_pgb_leave_requests` - Stores all leave requests
- `wp_pgb_leave_balances` - Tracks leave balances per user per year

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher

## Version

1.0.0

## Author

Your Name

## License

GPL v2 or later
````

---

## 🎉 Installation Instructions

Now that all files are created, let's activate the plugin:
````bash
# Navigate to WordPress root
cd /path/to/wordpress

# Activate the plugin
wp plugin activate pgb-portal

# Initialize leave balances for existing users
wp pgb-portal init-balances
````

## 📋 Next Steps

1. **Activate the Plugin**:
````bash
   wp plugin activate pgb-portal
````

2. **Configure Pumble Webhook**:
   - Go to WordPress Admin → PGB Portal → Settings
   - Enter your Pumble webhook URL
   - Test the connection

3. **Create Test Users** (if needed):
````bash
   # Create test employee
   wp user create employee1 employee1@company.com --role=subscriber --user_pass=Test123!

   # Create test HR manager
   wp user create hr1 hr1@company.com --role=administrator --user_pass=Test123!
````

4. **Test the Plugin**:
   - Login as employee and submit a leave request
   - Login as admin and approve/reject it
   - Check if Pumble notification works

## 🐛 Troubleshooting

If you encounter any issues:
````bash
# Check for PHP errors
tail -f /path/to/wordpress/wp-content/debug.log

# Verify database tables were created
wp db query "SHOW TABLES LIKE 'wp_pgb_%'"

# Re-initialize if needed
wp pgb-portal init-balances
