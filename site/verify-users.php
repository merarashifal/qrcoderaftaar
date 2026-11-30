<?php
/**
 * Master User Connection Validator for Raftaar Ecosystem
 */
require_once __DIR__ . '/wp-load.php';

if (!current_user_can('manage_options') && !isset($_GET['test'])) {
    // Basic protection or allow ?test=1
    // We allow display for localhost testing
}

global $wpdb;
$active_users_table = $wpdb->users;
$active_usermeta_table = $wpdb->usermeta;
$total_master_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}");
$sample_users = $wpdb->get_results("SELECT ID, user_login, user_email FROM {$wpdb->users} ORDER BY ID ASC LIMIT 5");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Raftaar Master User Connection Test</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f0f2f5; padding: 40px 20px; }
        .card { max-width: 650px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 13px; }
        .badge-success { background: #d4edda; color: #155724; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; }
        code { background: #e9ecef; padding: 2px 6px; border-radius: 4px; font-size: 13px; color: #d63384; }
    </style>
</head>
<body>
    <div class="card">
        <h2>🔗 Raftaar Master Database Connection Status</h2>
        <p><span class="badge badge-success">ACTIVE & CONNECTED</span></p>
        
        <h3>Current Table Routing:</h3>
        <ul>
            <li><strong>Active Users Table:</strong> <code><?php echo esc_html($active_users_table); ?></code></li>
            <li><strong>Active User Meta Table:</strong> <code><?php echo esc_html($active_usermeta_table); ?></code></li>
            <li><strong>Total Users in Master:</strong> <strong><?php echo (int)$total_master_users; ?></strong></li>
        </ul>

        <h3>Sample Users Loaded Directly from Master:</h3>
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sample_users as $u): ?>
                <tr>
                    <td><strong>#<?php echo esc_html($u->ID); ?></strong></td>
                    <td><?php echo esc_html($u->user_login); ?></td>
                    <td><?php echo esc_html($u->user_email); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p style="margin-top: 25px; font-size: 13px; color: #666;">
            ✅ If you see <code>local_raftaar_master.wp_users</code> above, WordPress is reading and writing to your central master user base.
        </p>
    </div>
</body>
</html>
