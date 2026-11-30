<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$type   = isset( $_GET['type'] ) ? sanitize_text_field( $_GET['type'] ) : '';
$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';

$pilot_numbers = QR_Project_Pilot_Numbers::get_all_pilot_numbers( $search, $type, $status );

// Count stats
$all_numbers = QR_Project_Pilot_Numbers::get_all_pilot_numbers();
$total_count    = count( $all_numbers );
$active_count    = 0;
$suspended_count = 0;
$mobile_count    = 0;
$landline_count  = 0;

foreach ( $all_numbers as $p ) {
    if ( $p->status == 1 ) $active_count++;
    else $suspended_count++;
    if ( $p->number_type === 'mobile' ) $mobile_count++;
    if ( $p->number_type === 'landline' ) $landline_count++;
}
?>
<div class="wrap qr-wrap">
    <div class="qr-header" style="margin-bottom: 15px;">
        <div>
            <h1 class="wp-heading-inline" style="font-size: 23px; font-weight: 600; color: #1d2327;">Base Pilot Numbers</h1>
            <p class="description" style="margin-top: 4px; color: #50575e; font-size: 13px;">
                Manage incoming base numbers dialed by finders/callers to patch calls directly with QR code owners via their extensions. (Numbers are permanent and can be suspended or reactivated).
            </p>
        </div>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers&action=add' ) ); ?>" class="page-title-action" style="padding: 6px 16px; font-size: 13px; font-weight: 500;">
            + Add Pilot Number
        </a>
    </div>

    <hr class="wp-header-end">

    <!-- KPI Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
        <div class="qr-card" style="padding: 15px 20px; border-left: 4px solid #2271b1;">
            <div style="color: #646970; font-size: 12px; font-weight: 600; text-transform: uppercase;">Total Pilot Numbers</div>
            <div style="font-size: 26px; font-weight: 700; color: #1d2327; margin-top: 5px;"><?php echo esc_html( $total_count ); ?></div>
        </div>
        <div class="qr-card" style="padding: 15px 20px; border-left: 4px solid #00a32a;">
            <div style="color: #646970; font-size: 12px; font-weight: 600; text-transform: uppercase;">Active / Live Numbers</div>
            <div style="font-size: 26px; font-weight: 700; color: #00a32a; margin-top: 5px;"><?php echo esc_html( $active_count ); ?></div>
        </div>
        <div class="qr-card" style="padding: 15px 20px; border-left: 4px solid #d63638;">
            <div style="color: #646970; font-size: 12px; font-weight: 600; text-transform: uppercase;">Suspended Numbers</div>
            <div style="font-size: 26px; font-weight: 700; color: #d63638; margin-top: 5px;"><?php echo esc_html( $suspended_count ); ?></div>
        </div>
        <div class="qr-card" style="padding: 15px 20px; border-left: 4px solid #8c57ff;">
            <div style="color: #646970; font-size: 12px; font-weight: 600; text-transform: uppercase;">Lines Breakdown</div>
            <div style="font-size: 15px; font-weight: 600; color: #1d2327; margin-top: 9px;">
                📱 <?php echo esc_html( $mobile_count ); ?> Mobile &bull; ☎️ <?php echo esc_html( $landline_count ); ?> Landline
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="qr-filter-bar" style="background: #fff; padding: 12px 16px; border: 1px solid #c3c4c7; border-radius: 4px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;">
        <form method="get" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; width: 100%;">
            <input type="hidden" name="page" value="qr-project-pilot-numbers">

            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Search by number, STD, label, country..." style="min-width: 280px; height: 34px;">

            <select name="type" style="height: 34px;">
                <option value="">All Types (Mobile & Landline)</option>
                <option value="mobile" <?php selected( $type, 'mobile' ); ?>>Mobile Only</option>
                <option value="landline" <?php selected( $type, 'landline' ); ?>>Landline Only</option>
            </select>

            <select name="status" style="height: 34px;">
                <option value="">All Statuses (Active & Suspended)</option>
                <option value="1" <?php selected( $status, '1' ); ?>>Active Only</option>
                <option value="0" <?php selected( $status, '0' ); ?>>Suspended Only</option>
            </select>

            <button type="submit" class="button button-secondary" style="height: 34px;">Filter</button>

            <?php if ( ! empty( $search ) || ! empty( $type ) || $status !== '' ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers' ) ); ?>" class="button button-link" style="height: 34px; line-height: 32px;">Clear Filters</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Pilot Numbers Table -->
    <div class="qr-card" style="margin-top: 15px; padding: 0; overflow-x: auto;">
        <table class="wp-list-table widefat fixed striped" style="border: none;">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">ID</th>
                    <th style="width: 170px;">Country</th>
                    <th style="width: 100px;">Type</th>
                    <th style="width: 90px;">STD Code</th>
                    <th style="width: 130px;">Phone Number</th>
                    <th>Full Dialable Format</th>
                    <th>Label / Provider</th>
                    <th style="width: 120px; text-align: center;" title="Primary default pilot number. Acts as fallback gateway for all QR codes and calls.">Default / Fallback</th>
                    <th style="width: 90px; text-align: center;">Status</th>
                    <th style="width: 220px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $pilot_numbers ) ) : ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 35px 20px; color: #646970;">
                            <div style="font-size: 36px; margin-bottom: 8px;">📞</div>
                            <strong style="font-size: 15px; display: block; margin-bottom: 5px;">No Pilot Numbers Found</strong>
                            <p style="margin: 0 0 12px 0;">Configure your first incoming base pilot number for QR call patching.</p>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers&action=add' ) ); ?>" class="button button-primary">Add Pilot Number</a>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $pilot_numbers as $pilot ) : ?>
                        <tr id="pilot-row-<?php echo esc_attr( $pilot->pilot_id ); ?>">
                            <td style="text-align: center; color: #646970; font-weight: 500;">
                                #<?php echo esc_html( $pilot->pilot_id ); ?>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $pilot->country_name ); ?></strong>
                                <span style="display: block; font-size: 11px; color: #646970; font-family: monospace;">
                                    <?php echo esc_html( $pilot->country_code ); ?> (<?php echo esc_html( $pilot->country_iso ); ?>)
                                </span>
                            </td>
                            <td>
                                <?php if ( $pilot->number_type === 'mobile' ) : ?>
                                    <span style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 3px;">
                                        📱 Mobile
                                    </span>
                                <?php else : ?>
                                    <span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 3px;">
                                        ☎️ Landline
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( ! empty( $pilot->std_code ) ) : ?>
                                    <code style="font-size: 12px; background: #f0f0f1; padding: 2px 6px; border-radius: 3px;"><?php echo esc_html( $pilot->std_code ); ?></code>
                                <?php else : ?>
                                    <span style="color: #a7aaad;">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="font-family: monospace; font-size: 13px; color: #1d2327;">
                                    <?php echo esc_html( $pilot->phone_number ); ?>
                                </strong>
                            </td>
                            <td>
                                <a href="tel:<?php echo esc_attr( $pilot->full_number ); ?>" style="text-decoration: none; font-weight: 600; font-family: monospace; font-size: 13px; color: #2271b1;">
                                    <?php echo esc_html( $pilot->display_number ); ?>
                                </a>
                                <span style="display: block; font-size: 10px; color: #8c8f94; font-family: monospace;">Raw: <?php echo esc_html( $pilot->full_number ); ?></span>
                            </td>
                            <td>
                                <?php if ( ! empty( $pilot->provider_label ) ) : ?>
                                    <span style="font-weight: 500;"><?php echo esc_html( $pilot->provider_label ); ?></span>
                                <?php else : ?>
                                    <span style="color: #a7aaad; font-style: italic;">No label</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ( $pilot->is_default ) : ?>
                                    <span style="background: #fef9c3; color: #854d0e; border: 1px solid #facc15; padding: 2px 7px; border-radius: 12px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 2px;" title="Default Pilot Number used for new call patching">
                                        ⭐ Default
                                    </span>
                                <?php else : ?>
                                    <button type="button" class="button button-link qr-set-default-pilot-btn" data-id="<?php echo esc_attr( $pilot->pilot_id ); ?>" style="font-size: 11px; text-decoration: none; color: #646970;" title="Set as default pilot number">
                                        Make Default
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ( $pilot->status ) : ?>
                                    <span class="qr-badge badge-active" id="pilot-status-badge-<?php echo esc_attr( $pilot->pilot_id ); ?>">Active</span>
                                <?php else : ?>
                                    <span class="qr-badge badge-suspended" id="pilot-status-badge-<?php echo esc_attr( $pilot->pilot_id ); ?>">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <?php if ( $pilot->status ) : ?>
                                    <?php if ( $active_count <= 1 ) : ?>
                                        <button type="button" class="button button-secondary" disabled style="opacity: 0.55; cursor: not-allowed; margin-right: 4px; font-size: 12px; height: 30px; line-height: 28px;" title="Cannot suspend: At least one active pilot number must remain in the system at all times.">
                                            Suspend
                                        </button>
                                    <?php else : ?>
                                        <button type="button" class="button button-secondary qr-toggle-pilot-btn" data-id="<?php echo esc_attr( $pilot->pilot_id ); ?>" data-target-status="0" style="color: #b32d2e; border-color: #d63638; margin-right: 4px; font-size: 12px; height: 30px; line-height: 28px;" title="Suspend this pilot number">
                                            Suspend
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <button type="button" class="button button-secondary qr-toggle-pilot-btn" data-id="<?php echo esc_attr( $pilot->pilot_id ); ?>" data-target-status="1" style="color: #137333; border-color: #00a32a; margin-right: 4px; font-size: 12px; height: 30px; line-height: 28px;" title="Reactivate this pilot number">
                                        Reactivate
                                    </button>
                                <?php endif; ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers&action=edit&id=' . $pilot->pilot_id ) ); ?>" class="button button-secondary" style="font-size: 12px; height: 30px; line-height: 28px;">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

