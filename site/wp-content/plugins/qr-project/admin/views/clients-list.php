<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$search  = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$clients = QR_Project_Clients::get_all_clients( $search );
?>
<div class="wrap qr-wrap">
    <div class="qr-header">
        <h1 class="wp-heading-inline">Clients Management</h1>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-clients&action=add' ) ); ?>" class="page-title-action">Add New Client</a>
    </div>

    <hr class="wp-header-end">

    <div class="qr-filter-bar">
        <form method="get" action="">
            <input type="hidden" name="page" value="qr-project-clients">
            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Search clients by name or email...">
            <button type="submit" class="button button-secondary">Search</button>
            <?php if ( ! empty( $search ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-clients' ) ); ?>" class="button button-link">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="qr-card">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Client Name</th>
                    <th>Email ID (Login)</th>
                    <th>Phone</th>
                    <th>Tax ID</th>
                    <th>Active Plan(s)</th>
                    <th>Total Mapped Plans</th>
                    <th>Status</th>
                    <th style="width: 190px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $clients ) ) : ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 20px;">No clients found. <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-clients&action=add' ) ); ?>">Add your first client</a>.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $clients as $client ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $client['name'] ); ?></strong></td>
                            <td><a href="mailto:<?php echo esc_attr( $client['email'] ); ?>"><?php echo esc_html( $client['email'] ); ?></a></td>
                            <td><?php echo esc_html( $client['phone'] ? $client['phone'] : '—' ); ?></td>
                            <td><code><?php echo esc_html( $client['tax_id'] ? $client['tax_id'] : '—' ); ?></code></td>
                            <td>
                                <?php if ( $client['active_plans_count'] > 0 ) : ?>
                                    <span class="qr-badge badge-info"><?php echo esc_html( $client['active_plan_names'] ); ?></span>
                                <?php else : ?>
                                    <span style="color:#646970;">No Active Plan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $client['total_plans_count'] ); ?> Plan(s)</strong>
                            </td>
                            <td>
                                <?php if ( $client['status'] == '1' ) : ?>
                                    <span class="qr-badge badge-active">Active</span>
                                <?php else : ?>
                                    <span class="qr-badge badge-suspended">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-clients&action=edit&id=' . $client['id'] ) ); ?>" class="button button-small button-secondary">Edit / Manage Plans</a>
                                <?php if ( $client['status'] == '1' ) : ?>
                                    <button class="button button-small qr-toggle-client-btn" data-id="<?php echo $client['id']; ?>" data-status="0">Suspend</button>
                                <?php else : ?>
                                    <button class="button button-small qr-toggle-client-btn" data-id="<?php echo $client['id']; ?>" data-status="1">Activate</button>
                                <?php endif; ?>
                                <button class="button button-small button-link-delete qr-delete-client-btn" data-id="<?php echo $client['id']; ?>" data-name="<?php echo esc_attr( $client['name'] ); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
