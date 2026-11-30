<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Plans {

    public function __construct() {
        add_action( 'wp_ajax_qr_save_plan', array( $this, 'ajax_save_plan' ) );
        add_action( 'wp_ajax_qr_toggle_plan_status', array( $this, 'ajax_toggle_plan_status' ) );
        add_action( 'wp_ajax_qr_delete_plan', array( $this, 'ajax_delete_plan' ) );
    }

    public static function get_all_plans( $search = '' ) {
        global $wpdb;
        $table_plans        = $wpdb->prefix . 'plans';
        $table_client_plans = $wpdb->prefix . 'client_plans';
        
        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $sql = $wpdb->prepare(
                "SELECT p.*, 
                    (SELECT COUNT(DISTINCT user_id) FROM {$table_client_plans} WHERE plan_id = p.plan_id AND status = 1) as assigned_clients 
                 FROM {$table_plans} p 
                 WHERE p.plan_name LIKE %s OR p.plan_code LIKE %s 
                 ORDER BY p.plan_id DESC",
                $like, $like
            );
        } else {
            $sql = "SELECT p.*, 
                        (SELECT COUNT(DISTINCT user_id) FROM {$table_client_plans} WHERE plan_id = p.plan_id AND status = 1) as assigned_clients 
                     FROM {$table_plans} p 
                     ORDER BY p.plan_id DESC";
        }

        return $wpdb->get_results( $sql );
    }

    public static function get_plan( $plan_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'plans';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE plan_id = %d", $plan_id ) );
    }

    public function ajax_save_plan() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'plans';

        $plan_id       = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $plan_name     = isset( $_POST['plan_name'] ) ? sanitize_text_field( $_POST['plan_name'] ) : '';
        $plan_code     = isset( $_POST['plan_code'] ) ? sanitize_text_field( $_POST['plan_code'] ) : '';
        $price_inr     = isset( $_POST['price_inr'] ) ? floatval( $_POST['price_inr'] ) : 0.00;
        $duration_days   = isset( $_POST['duration_days'] ) ? intval( $_POST['duration_days'] ) : 30;
        $bundle_quantity = isset( $_POST['bundle_quantity'] ) ? max( 1, intval( $_POST['bundle_quantity'] ) ) : 1;
        $is_active       = isset( $_POST['is_active'] ) ? intval( $_POST['is_active'] ) : 1;

        if ( empty( $plan_name ) || empty( $plan_code ) ) {
            wp_send_json_error( array( 'message' => 'Plan Name and Plan Code are required.' ) );
        }

        // Check unique code
        if ( $plan_id > 0 ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE plan_code = %s AND plan_id != %d",
                $plan_code, $plan_id
            ) );
        } else {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE plan_code = %s",
                $plan_code
            ) );
        }

        if ( $exists ) {
            wp_send_json_error( array( 'message' => 'Plan Code already exists. Please use a unique plan code.' ) );
        }

        $data = array(
            'plan_name'       => $plan_name,
            'plan_code'       => strtoupper( $plan_code ),
            'price_inr'       => $price_inr,
            'duration_days'   => $duration_days,
            'bundle_quantity' => $bundle_quantity,
            'is_active'       => $is_active,
        );

        if ( $plan_id > 0 ) {
            $updated = $wpdb->update( $table_name, $data, array( 'plan_id' => $plan_id ) );
            if ( $updated !== false ) {
                wp_send_json_success( array( 'message' => 'Plan updated successfully.' ) );
            } else {
                wp_send_json_error( array( 'message' => 'Failed to update plan.' ) );
            }
        } else {
            $inserted = $wpdb->insert( $table_name, $data );
            if ( $inserted ) {
                wp_send_json_success( array( 'message' => 'Plan created successfully.' ) );
            } else {
                wp_send_json_error( array( 'message' => 'Failed to create plan.' ) );
            }
        }
    }

    public function ajax_toggle_plan_status() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_name         = $wpdb->prefix . 'plans';
        $table_client_plans = $wpdb->prefix . 'client_plans';

        $plan_id = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $status  = isset( $_POST['status'] ) ? intval( $_POST['status'] ) : 0;

        if ( ! $plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Plan ID.' ) );
        }

        $updated = $wpdb->update( $table_name, array( 'is_active' => $status ), array( 'plan_id' => $plan_id ) );

        if ( $updated !== false ) {
            // Also cascade to all client_plans mapped to this plan
            $cps = $wpdb->get_results( $wpdb->prepare( "SELECT client_plan_id FROM {$table_client_plans} WHERE plan_id = %d", $plan_id ) );
            $reason = ( $status == 0 )
                ? 'Master Plan suspended by Administrator'
                : 'Master Plan reactivated by Administrator';
            $admin_user_id = get_current_user_id();

            if ( ! empty( $cps ) ) {
                foreach ( $cps as $cp ) {
                    $wpdb->update( $table_client_plans, array( 'status' => $status ), array( 'client_plan_id' => $cp->client_plan_id ) );
                    QR_Project_DB::cascade_client_plan_status( $cp->client_plan_id, $status, 'admin', $reason, $admin_user_id );
                }
            }

            wp_send_json_success( array( 'message' => 'Plan status updated successfully and all associated client plans and QR codes synchronized.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update plan status.' ) );
        }
    }

    public function ajax_delete_plan() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_plans        = $wpdb->prefix . 'plans';
        $table_client_plans = $wpdb->prefix . 'client_plans';

        $plan_id = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;

        if ( ! $plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Plan ID.' ) );
        }

        // Check if plan is mapped to any clients in wp_client_plans
        $assigned_clients = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_client_plans} WHERE plan_id = %d",
            $plan_id
        ) );

        if ( $assigned_clients > 0 ) {
            wp_send_json_error( array( 'message' => 'Cannot delete plan: There are ' . $assigned_clients . ' active or past client subscription record(s) mapped to this plan.' ) );
        }

        $deleted = $wpdb->delete( $table_plans, array( 'plan_id' => $plan_id ) );

        if ( $deleted ) {
            wp_send_json_success( array( 'message' => 'Plan deleted successfully.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to delete plan.' ) );
        }
    }
}

new QR_Project_Plans();
