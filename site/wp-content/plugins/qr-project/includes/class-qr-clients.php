<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Clients {

    public function __construct() {
        add_action( 'wp_ajax_qr_save_client', array( $this, 'ajax_save_client' ) );
        add_action( 'wp_ajax_qr_toggle_client_status', array( $this, 'ajax_toggle_client_status' ) );
        add_action( 'wp_ajax_qr_delete_client', array( $this, 'ajax_delete_client' ) );

        // Multiple Plans mapping endpoints
        add_action( 'wp_ajax_qr_assign_client_plan', array( $this, 'ajax_assign_client_plan' ) );
        add_action( 'wp_ajax_qr_remove_client_plan', array( $this, 'ajax_remove_client_plan' ) );
        add_action( 'wp_ajax_qr_toggle_client_plan_status', array( $this, 'ajax_toggle_client_plan_status' ) );
    }

    public static function get_all_clients( $search = '' ) {
        $args = array(
            'role'    => 'qr_client',
            'orderby' => 'ID',
            'order'   => 'DESC',
        );

        if ( ! empty( $search ) ) {
            $args['search'] = '*' . esc_attr( $search ) . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }

        $user_query = new WP_User_Query( $args );
        $clients = $user_query->get_results();

        $data = array();
        foreach ( $clients as $user ) {
            $data[] = self::format_client_data( $user );
        }

        return $data;
    }

    public static function get_client( $user_id ) {
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return null;
        }
        return self::format_client_data( $user );
    }

    public static function get_client_plans( $user_id ) {
        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';

        $sql = $wpdb->prepare(
            "SELECT cp.*, p.plan_name, p.plan_code, p.price_inr, p.duration_days, p.bundle_quantity 
             FROM {$table_client_plans} cp 
             INNER JOIN {$table_plans} p ON cp.plan_id = p.plan_id 
             WHERE cp.user_id = %d 
             ORDER BY cp.client_plan_id DESC",
            $user_id
        );

        $results = $wpdb->get_results( $sql );
        $now = current_time( 'mysql' );

        foreach ( $results as &$item ) {
            $item->is_expired = ( strtotime( $now ) > strtotime( $item->end_date ) );
        }

        return $results;
    }

    private static function format_client_data( $user ) {
        $phone      = get_user_meta( $user->ID, 'qr_phone', true );
        $address    = get_user_meta( $user->ID, 'qr_address', true );
        $tax_id     = get_user_meta( $user->ID, 'qr_tax_id', true );
        $status     = get_user_meta( $user->ID, 'qr_status', true );
        if ( $status === '' ) {
            $status = '1'; // Default active
        }

        // Get mapped plans
        $mapped_plans = self::get_client_plans( $user->ID );
        $active_plans_count = 0;
        $active_plan_names  = array();
        $mapped_plan_ids    = array();

        foreach ( $mapped_plans as $p ) {
            $mapped_plan_ids[] = intval( $p->plan_id );
            if ( $p->status == 1 && ! $p->is_expired ) {
                $active_plans_count++;
                $active_plan_names[] = $p->plan_name;
            }
        }

        return array(
            'id'                 => $user->ID,
            'name'               => $user->display_name,
            'email'              => $user->user_email,
            'phone'              => $phone,
            'address'            => $address,
            'tax_id'             => $tax_id,
            'status'             => $status, // 1 = Active, 0 = Suspended
            'mapped_plans'       => $mapped_plans,
            'mapped_plan_ids'    => array_unique( $mapped_plan_ids ),
            'total_plans_count'  => count( $mapped_plans ),
            'active_plans_count' => $active_plans_count,
            'active_plan_names'  => ! empty( $active_plan_names ) ? implode( ', ', $active_plan_names ) : 'No Active Plan',
            'registered'         => $user->user_registered,
        );
    }

    public function ajax_save_client() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id   = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $name      = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email     = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $password  = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $phone     = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';
        $address   = isset( $_POST['address'] ) ? sanitize_textarea_field( $_POST['address'] ) : '';
        $tax_id    = isset( $_POST['tax_id'] ) ? sanitize_text_field( $_POST['tax_id'] ) : '';
        $status    = isset( $_POST['status'] ) ? intval( $_POST['status'] ) : 1;
        $initial_plan_id = isset( $_POST['initial_plan_id'] ) ? intval( $_POST['initial_plan_id'] ) : 0;

        if ( empty( $name ) || empty( $email ) ) {
            wp_send_json_error( array( 'message' => 'Name and Email ID are required.' ) );
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => 'Invalid email address.' ) );
        }

        $is_new = false;
        if ( $user_id === 0 ) {
            $is_new = true;
            if ( empty( $password ) ) {
                wp_send_json_error( array( 'message' => 'Password is required for new clients.' ) );
            }

            if ( email_exists( $email ) || username_exists( $email ) ) {
                wp_send_json_error( array( 'message' => 'A user with this email address already exists.' ) );
            }

            $userdata = array(
                'user_login'   => $email,
                'user_email'   => $email,
                'user_pass'    => $password,
                'display_name' => $name,
                'first_name'   => $name,
                'role'         => 'qr_client',
            );

            $new_user_id = wp_insert_user( $userdata );
            if ( is_wp_error( $new_user_id ) ) {
                wp_send_json_error( array( 'message' => $new_user_id->get_error_message() ) );
            }
            $user_id = $new_user_id;
        } else {
            $existing_user = get_userdata( $user_id );
            if ( ! $existing_user ) {
                wp_send_json_error( array( 'message' => 'Client not found.' ) );
            }

            if ( $email !== $existing_user->user_email ) {
                if ( email_exists( $email ) ) {
                    wp_send_json_error( array( 'message' => 'This email address is already in use.' ) );
                }
            }

            $userdata = array(
                'ID'           => $user_id,
                'user_email'   => $email,
                'display_name' => $name,
                'first_name'   => $name,
            );

            if ( ! empty( $password ) ) {
                $userdata['user_pass'] = $password;
            }

            $updated_user_id = wp_update_user( $userdata );
            if ( is_wp_error( $updated_user_id ) ) {
                wp_send_json_error( array( 'message' => $updated_user_id->get_error_message() ) );
            }
        }

        // Save User Meta
        update_user_meta( $user_id, 'qr_phone', $phone );
        update_user_meta( $user_id, 'qr_address', $address );
        update_user_meta( $user_id, 'qr_tax_id', $tax_id );
        update_user_meta( $user_id, 'qr_status', $status );

        // If new client and initial plan selected, map plan
        if ( $is_new && $initial_plan_id > 0 ) {
            $map_res = self::map_plan_to_user( $user_id, $initial_plan_id );
            if ( is_wp_error( $map_res ) ) {
                wp_send_json_error( array( 'message' => $map_res->get_error_message() ) );
            }
        }

        wp_send_json_success( array( 
            'message' => 'Client details saved successfully.',
            'user_id' => $user_id,
        ) );
    }

    public static function map_plan_to_user( $user_id, $plan_id, $start_date = null ) {
        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';

        $plan = QR_Project_Plans::get_plan( $plan_id );
        if ( ! $plan ) {
            return new WP_Error( 'invalid_plan', 'Selected plan does not exist.' );
        }

        // Check if this plan is already mapped to this client
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_client_plans} WHERE user_id = %d AND plan_id = %d AND status = 1",
            $user_id, $plan_id
        ) );

        if ( $existing > 0 ) {
            return new WP_Error( 'duplicate_plan', 'This plan (' . esc_html( $plan->plan_name ) . ') is already actively mapped to this client.' );
        }

        if ( ! $start_date ) {
            $start_date = current_time( 'Y-m-d H:i:s' );
        }

        $start_timestamp = strtotime( $start_date );
        $end_timestamp   = strtotime( "+{$plan->duration_days} days", $start_timestamp );
        $end_date        = date( 'Y-m-d H:i:s', $end_timestamp );

        $inserted = $wpdb->insert( $table_client_plans, array(
            'user_id'    => $user_id,
            'plan_id'    => $plan_id,
            'start_date' => $start_date,
            'end_date'   => $end_date,
            'status'     => 1,
        ) );

        if ( $inserted ) {
            return true;
        }

        return new WP_Error( 'db_error', 'Failed to map plan to client.' );
    }

    public function ajax_assign_client_plan() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id    = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $plan_id    = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';

        if ( ! $user_id || ! $plan_id ) {
            wp_send_json_error( array( 'message' => 'Client and Plan selection are required.' ) );
        }

        if ( ! empty( $start_date ) ) {
            $start_date .= ' 00:00:00';
        } else {
            $start_date = current_time( 'Y-m-d H:i:s' );
        }

        $result = self::map_plan_to_user( $user_id, $plan_id, $start_date );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        } else {
            wp_send_json_success( array( 'message' => 'Plan mapped to client successfully.' ) );
        }
    }

    public function ajax_remove_client_plan() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $client_plan_id = isset( $_POST['client_plan_id'] ) ? intval( $_POST['client_plan_id'] ) : 0;

        if ( ! $client_plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid mapping record ID.' ) );
        }

        $table_client_plans = $wpdb->prefix . 'client_plans';
        $deleted = $wpdb->delete( $table_client_plans, array( 'client_plan_id' => $client_plan_id ) );

        if ( $deleted ) {
            wp_send_json_success( array( 'message' => 'Plan mapping removed successfully.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to remove plan mapping.' ) );
        }
    }

    public function ajax_toggle_client_plan_status() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $client_plan_id = isset( $_POST['client_plan_id'] ) ? intval( $_POST['client_plan_id'] ) : 0;
        $status         = isset( $_POST['status'] ) ? intval( $_POST['status'] ) : 0;

        if ( ! $client_plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid mapping record ID.' ) );
        }

        $table_client_plans = $wpdb->prefix . 'client_plans';
        $updated = $wpdb->update( $table_client_plans, array( 'status' => $status ), array( 'client_plan_id' => $client_plan_id ) );

        if ( $updated !== false ) {
            $reason = ( $status == 0 )
                ? 'Plan suspended by Administrator via Client Mapped Plans'
                : 'Plan reactivated by Administrator via Client Mapped Plans';

            QR_Project_DB::cascade_client_plan_status( $client_plan_id, $status, 'admin', $reason, get_current_user_id() );

            wp_send_json_success( array( 'message' => 'Plan mapping status updated and associated QR codes synchronized.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update plan status.' ) );
        }
    }

    public function ajax_toggle_client_status() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $status  = isset( $_POST['status'] ) ? intval( $_POST['status'] ) : 0;

        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Client ID.' ) );
        }

        update_user_meta( $user_id, 'qr_status', $status );
        wp_send_json_success( array( 'message' => 'Client status updated successfully.' ) );
    }

    public function ajax_delete_client() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;

        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Client ID.' ) );
        }

        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $wpdb->delete( $table_client_plans, array( 'user_id' => $user_id ) );

        require_once( ABSPATH . 'wp-admin/includes/user.php' );
        $deleted = wp_delete_user( $user_id );

        if ( $deleted ) {
            wp_send_json_success( array( 'message' => 'Client and mapped plan records deleted successfully.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to delete client.' ) );
        }
    }
}

new QR_Project_Clients();
