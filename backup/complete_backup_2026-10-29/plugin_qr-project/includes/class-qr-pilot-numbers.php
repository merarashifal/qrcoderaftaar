<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Pilot_Numbers {

    public function __construct() {
        add_action( 'wp_ajax_qr_save_pilot_number', array( $this, 'ajax_save_pilot_number' ) );
        add_action( 'wp_ajax_qr_toggle_pilot_number_status', array( $this, 'ajax_toggle_pilot_number_status' ) );
        add_action( 'wp_ajax_qr_delete_pilot_number', array( $this, 'ajax_delete_pilot_number' ) );
        add_action( 'wp_ajax_qr_set_default_pilot_number', array( $this, 'ajax_set_default_pilot_number' ) );
    }

    /**
     * Get all pilot numbers with optional filtering and search
     */
    public static function get_all_pilot_numbers( $search = '', $type = '', $status = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';

        $where   = array( '1=1' );
        $params  = array();

        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where[] = '(phone_number LIKE %s OR std_code LIKE %s OR full_number LIKE %s OR display_number LIKE %s OR provider_label LIKE %s OR country_name LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ( ! empty( $type ) && in_array( $type, array( 'mobile', 'landline' ) ) ) {
            $where[] = 'number_type = %s';
            $params[] = $type;
        }

        if ( $status !== '' && ( $status === '0' || $status === '1' || $status === 0 || $status === 1 ) ) {
            $where[] = 'status = %d';
            $params[] = intval( $status );
        }

        $sql = "SELECT * FROM {$table_name} WHERE " . implode( ' AND ', $where ) . " ORDER BY is_default DESC, pilot_id DESC";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }

        return $wpdb->get_results( $sql );
    }

    /**
     * Get single pilot number by ID
     */
    public static function get_pilot_number( $pilot_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE pilot_id = %d", $pilot_id ) );
    }

    /**
     * Get default active pilot number
     */
    public static function get_default_pilot_number() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';
        $pilot = $wpdb->get_row( "SELECT * FROM {$table_name} WHERE is_default = 1 AND status = 1 LIMIT 1" );
        if ( ! $pilot ) {
            $pilot = $wpdb->get_row( "SELECT * FROM {$table_name} WHERE status = 1 ORDER BY pilot_id ASC LIMIT 1" );
        }
        return $pilot;
    }

    /**
     * Comprehensive list of countries with calling codes
     * India (+91) is prioritized at the top
     */
    public static function get_countries() {
        return array(
            'IN' => array( 'name' => 'India', 'code' => '+91', 'flag' => '🇮🇳' ),
            'US' => array( 'name' => 'United States', 'code' => '+1', 'flag' => '🇺🇸' ),
            'GB' => array( 'name' => 'United Kingdom', 'code' => '+44', 'flag' => '🇬🇧' ),
            'AE' => array( 'name' => 'United Arab Emirates', 'code' => '+971', 'flag' => '🇦🇪' ),
            'CA' => array( 'name' => 'Canada', 'code' => '+1', 'flag' => '🇨🇦' ),
            'AU' => array( 'name' => 'Australia', 'code' => '+61', 'flag' => '🇦🇺' ),
            'SG' => array( 'name' => 'Singapore', 'code' => '+65', 'flag' => '🇸🇬' ),
            'DE' => array( 'name' => 'Germany', 'code' => '+49', 'flag' => '🇩🇪' ),
            'FR' => array( 'name' => 'France', 'code' => '+33', 'flag' => '🇫🇷' ),
            'SA' => array( 'name' => 'Saudi Arabia', 'code' => '+966', 'flag' => '🇸🇦' ),
            'QA' => array( 'name' => 'Qatar', 'code' => '+974', 'flag' => '🇶🇦' ),
            'OM' => array( 'name' => 'Oman', 'code' => '+968', 'flag' => '🇴🇲' ),
            'KW' => array( 'name' => 'Kuwait', 'code' => '+965', 'flag' => '🇰🇼' ),
            'BH' => array( 'name' => 'Bahrain', 'code' => '+973', 'flag' => '🇧🇭' ),
            'JP' => array( 'name' => 'Japan', 'code' => '+81', 'flag' => '🇯🇵' ),
            'CN' => array( 'name' => 'China', 'code' => '+86', 'flag' => '🇨🇳' ),
            'HK' => array( 'name' => 'Hong Kong', 'code' => '+852', 'flag' => '🇭🇰' ),
            'MY' => array( 'name' => 'Malaysia', 'code' => '+60', 'flag' => '🇲🇾' ),
            'TH' => array( 'name' => 'Thailand', 'code' => '+66', 'flag' => '🇹🇭' ),
            'ID' => array( 'name' => 'Indonesia', 'code' => '+62', 'flag' => '🇮🇩' ),
            'PH' => array( 'name' => 'Philippines', 'code' => '+63', 'flag' => '🇵🇭' ),
            'NZ' => array( 'name' => 'New Zealand', 'code' => '+64', 'flag' => '🇳🇿' ),
            'ZA' => array( 'name' => 'South Africa', 'code' => '+27', 'flag' => '🇿🇦' ),
            'IE' => array( 'name' => 'Ireland', 'code' => '+353', 'flag' => '🇮🇪' ),
            'IT' => array( 'name' => 'Italy', 'code' => '+39', 'flag' => '🇮🇹' ),
            'ES' => array( 'name' => 'Spain', 'code' => '+34', 'flag' => '🇪🇸' ),
            'NL' => array( 'name' => 'Netherlands', 'code' => '+31', 'flag' => '🇳🇱' ),
            'CH' => array( 'name' => 'Switzerland', 'code' => '+41', 'flag' => '🇨🇭' ),
            'SE' => array( 'name' => 'Sweden', 'code' => '+46', 'flag' => '🇸🇪' ),
            'NO' => array( 'name' => 'Norway', 'code' => '+47', 'flag' => '🇳🇴' ),
            'DK' => array( 'name' => 'Denmark', 'code' => '+45', 'flag' => '🇩🇰' ),
            'FI' => array( 'name' => 'Finland', 'code' => '+358', 'flag' => '🇫🇮' ),
            'BE' => array( 'name' => 'Belgium', 'code' => '+32', 'flag' => '🇧🇪' ),
            'AT' => array( 'name' => 'Austria', 'code' => '+43', 'flag' => '🇦🇹' ),
            'BR' => array( 'name' => 'Brazil', 'code' => '+55', 'flag' => '🇧🇷' ),
            'MX' => array( 'name' => 'Mexico', 'code' => '+52', 'flag' => '🇲🇽' ),
            'AR' => array( 'name' => 'Argentina', 'code' => '+54', 'flag' => '🇦🇷' ),
            'RU' => array( 'name' => 'Russia', 'code' => '+7', 'flag' => '🇷🇺' ),
            'TR' => array( 'name' => 'Turkey', 'code' => '+90', 'flag' => '🇹🇷' ),
            'EG' => array( 'name' => 'Egypt', 'code' => '+20', 'flag' => '🇪🇬' ),
            'NG' => array( 'name' => 'Nigeria', 'code' => '+234', 'flag' => '🇳🇬' ),
            'KE' => array( 'name' => 'Kenya', 'code' => '+254', 'flag' => '🇰🇪' ),
            'LK' => array( 'name' => 'Sri Lanka', 'code' => '+94', 'flag' => '🇱🇰' ),
            'BD' => array( 'name' => 'Bangladesh', 'code' => '+880', 'flag' => '🇧🇩' ),
            'NP' => array( 'name' => 'Nepal', 'code' => '+977', 'flag' => '🇳🇵' ),
            'BT' => array( 'name' => 'Bhutan', 'code' => '+975', 'flag' => '🇧🇹' ),
            'MV' => array( 'name' => 'Maldives', 'code' => '+960', 'flag' => '🇲🇻' ),
            'AF' => array( 'name' => 'Afghanistan', 'code' => '+93', 'flag' => '🇦🇫' ),
            'PK' => array( 'name' => 'Pakistan', 'code' => '+92', 'flag' => '🇵🇰' ),
            'AL' => array( 'name' => 'Albania', 'code' => '+355', 'flag' => '🇦🇱' ),
            'DZ' => array( 'name' => 'Algeria', 'code' => '+213', 'flag' => '🇩🇿' ),
            'AD' => array( 'name' => 'Andorra', 'code' => '+376', 'flag' => '🇦🇩' ),
            'AO' => array( 'name' => 'Angola', 'code' => '+244', 'flag' => '🇦🇴' ),
            'AM' => array( 'name' => 'Armenia', 'code' => '+374', 'flag' => '🇦🇲' ),
            'AZ' => array( 'name' => 'Azerbaijan', 'code' => '+994', 'flag' => '🇦🇿' ),
            'BY' => array( 'name' => 'Belarus', 'code' => '+375', 'flag' => '🇧🇾' ),
            'BO' => array( 'name' => 'Bolivia', 'code' => '+591', 'flag' => '🇧🇴' ),
            'BA' => array( 'name' => 'Bosnia and Herzegovina', 'code' => '+387', 'flag' => '🇧🇦' ),
            'BG' => array( 'name' => 'Bulgaria', 'code' => '+359', 'flag' => '🇧🇬' ),
            'KH' => array( 'name' => 'Cambodia', 'code' => '+855', 'flag' => '🇰🇭' ),
            'CL' => array( 'name' => 'Chile', 'code' => '+56', 'flag' => '🇨🇱' ),
            'CO' => array( 'name' => 'Colombia', 'code' => '+57', 'flag' => '🇨🇴' ),
            'CR' => array( 'name' => 'Costa Rica', 'code' => '+506', 'flag' => '🇨🇷' ),
            'HR' => array( 'name' => 'Croatia', 'code' => '+385', 'flag' => '🇭🇷' ),
            'CY' => array( 'name' => 'Cyprus', 'code' => '+357', 'flag' => '🇨🇾' ),
            'CZ' => array( 'name' => 'Czech Republic', 'code' => '+420', 'flag' => '🇨🇿' ),
            'EC' => array( 'name' => 'Ecuador', 'code' => '+593', 'flag' => '🇪🇨' ),
            'EE' => array( 'name' => 'Estonia', 'code' => '+372', 'flag' => '🇪🇪' ),
            'ET' => array( 'name' => 'Ethiopia', 'code' => '+251', 'flag' => '🇪🇹' ),
            'FJ' => array( 'name' => 'Fiji', 'code' => '+679', 'flag' => '🇫🇯' ),
            'GE' => array( 'name' => 'Georgia', 'code' => '+995', 'flag' => '🇬🇪' ),
            'GH' => array( 'name' => 'Ghana', 'code' => '+233', 'flag' => '🇬🇭' ),
            'GR' => array( 'name' => 'Greece', 'code' => '+30', 'flag' => '🇬🇷' ),
            'GT' => array( 'name' => 'Guatemala', 'code' => '+502', 'flag' => '🇬🇹' ),
            'HU' => array( 'name' => 'Hungary', 'code' => '+36', 'flag' => '🇭🇺' ),
            'IS' => array( 'name' => 'Iceland', 'code' => '+354', 'flag' => '🇮🇸' ),
            'IQ' => array( 'name' => 'Iraq', 'code' => '+964', 'flag' => '🇮🇶' ),
            'IL' => array( 'name' => 'Israel', 'code' => '+972', 'flag' => '🇮🇱' ),
            'JM' => array( 'name' => 'Jamaica', 'code' => '+1876', 'flag' => '🇯🇲' ),
            'JO' => array( 'name' => 'Jordan', 'code' => '+962', 'flag' => '🇯🇴' ),
            'KZ' => array( 'name' => 'Kazakhstan', 'code' => '+7', 'flag' => '🇰🇿' ),
            'KR' => array( 'name' => 'South Korea', 'code' => '+82', 'flag' => '🇰🇷' ),
            'LV' => array( 'name' => 'Latvia', 'code' => '+371', 'flag' => '🇱🇻' ),
            'LB' => array( 'name' => 'Lebanon', 'code' => '+961', 'flag' => '🇱🇧' ),
            'LT' => array( 'name' => 'Lithuania', 'code' => '+370', 'flag' => '🇱🇹' ),
            'LU' => array( 'name' => 'Luxembourg', 'code' => '+352', 'flag' => '🇱🇺' ),
            'MT' => array( 'name' => 'Malta', 'code' => '+356', 'flag' => '🇲🇹' ),
            'MU' => array( 'name' => 'Mauritius', 'code' => '+230', 'flag' => '🇲🇺' ),
            'MC' => array( 'name' => 'Monaco', 'code' => '+377', 'flag' => '🇲🇨' ),
            'MA' => array( 'name' => 'Morocco', 'code' => '+212', 'flag' => '🇲🇦' ),
            'MM' => array( 'name' => 'Myanmar', 'code' => '+95', 'flag' => '🇲🇲' ),
            'PA' => array( 'name' => 'Panama', 'code' => '+507', 'flag' => '🇵🇦' ),
            'PE' => array( 'name' => 'Peru', 'code' => '+51', 'flag' => '🇵🇪' ),
            'PL' => array( 'name' => 'Poland', 'code' => '+48', 'flag' => '🇵🇱' ),
            'PT' => array( 'name' => 'Portugal', 'code' => '+351', 'flag' => '🇵🇹' ),
            'RO' => array( 'name' => 'Romania', 'code' => '+40', 'flag' => '🇷🇴' ),
            'RS' => array( 'name' => 'Serbia', 'code' => '+381', 'flag' => '🇷🇸' ),
            'SK' => array( 'name' => 'Slovakia', 'code' => '+421', 'flag' => '🇸🇰' ),
            'SI' => array( 'name' => 'Slovenia', 'code' => '+386', 'flag' => '🇸🇮' ),
            'TZ' => array( 'name' => 'Tanzania', 'code' => '+255', 'flag' => '🇹🇿' ),
            'UA' => array( 'name' => 'Ukraine', 'code' => '+380', 'flag' => '🇺🇦' ),
            'UY' => array( 'name' => 'Uruguay', 'code' => '+598', 'flag' => '🇺🇾' ),
            'UZ' => array( 'name' => 'Uzbekistan', 'code' => '+998', 'flag' => '🇺🇿' ),
            'VN' => array( 'name' => 'Vietnam', 'code' => '+84', 'flag' => '🇻🇳' ),
            'ZW' => array( 'name' => 'Zimbabwe', 'code' => '+263', 'flag' => '🇿🇼' ),
        );
    }

    /**
     * AJAX handler to save or update pilot number
     */
    public function ajax_save_pilot_number() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';

        $pilot_id       = isset( $_POST['pilot_id'] ) ? intval( $_POST['pilot_id'] ) : 0;
        $country_code   = isset( $_POST['country_code'] ) ? sanitize_text_field( trim( $_POST['country_code'] ) ) : '+91';
        $country_name   = isset( $_POST['country_name'] ) ? sanitize_text_field( trim( $_POST['country_name'] ) ) : 'India';
        $country_iso    = isset( $_POST['country_iso'] ) ? sanitize_text_field( trim( strtoupper( $_POST['country_iso'] ) ) ) : 'IN';
        $number_type    = isset( $_POST['number_type'] ) && in_array( $_POST['number_type'], array( 'mobile', 'landline' ) ) ? $_POST['number_type'] : 'mobile';
        $provider_label = isset( $_POST['provider_label'] ) ? sanitize_text_field( trim( $_POST['provider_label'] ) ) : '';
        $is_default     = isset( $_POST['is_default'] ) && intval( $_POST['is_default'] ) === 1 ? 1 : 0;
        $status         = isset( $_POST['status'] ) && intval( $_POST['status'] ) === 0 ? 0 : 1;

        // 1. Validate Country Code
        if ( empty( $country_code ) || ! preg_match( '/^\+[0-9]{1,5}$/', $country_code ) ) {
            wp_send_json_error( array( 'message' => 'Invalid country calling code. Must start with "+" followed by 1 to 5 digits (e.g. +91).' ) );
        }

        // 2. Validate STD Code (Required for Landline, max 5 numeric digits)
        $std_code = null;
        if ( $number_type === 'landline' ) {
            $raw_std = isset( $_POST['std_code'] ) ? trim( $_POST['std_code'] ) : '';
            // Must contain digits only
            if ( ! preg_match( '/^[0-9]+$/', $raw_std ) ) {
                wp_send_json_error( array( 'message' => 'STD Code is required for Landline and must contain numeric digits only (0-9).' ) );
            }
            if ( strlen( $raw_std ) > 5 ) {
                wp_send_json_error( array( 'message' => 'STD Code cannot exceed 5 numeric digits. Current length: ' . strlen( $raw_std ) ) );
            }
            $std_code = $raw_std;
        }

        // 3. Validate Phone Number (Strictly numeric, min 6, max 10 digits)
        $raw_phone = isset( $_POST['phone_number'] ) ? trim( $_POST['phone_number'] ) : '';
        if ( ! preg_match( '/^[0-9]+$/', $raw_phone ) ) {
            wp_send_json_error( array( 'message' => 'Phone number must contain numeric digits only (no spaces, dashes, or letters).' ) );
        }

        $phone_len = strlen( $raw_phone );
        if ( $phone_len < 6 ) {
            wp_send_json_error( array( 'message' => 'Phone number must have at least 6 numeric digits. Provided: ' . $phone_len . ' digits.' ) );
        }
        if ( $phone_len > 10 ) {
            wp_send_json_error( array( 'message' => 'Phone number cannot exceed 10 numeric digits. Provided: ' . $phone_len . ' digits.' ) );
        }
        $phone_number = $raw_phone;

        // 4. Construct Formatted & Full Numbers
        if ( $number_type === 'landline' ) {
            $full_number    = $country_code . $std_code . $phone_number;
            $display_number = $country_code . ' (' . $std_code . ') ' . $phone_number;
        } else {
            $full_number    = $country_code . $phone_number;
            $display_number = $country_code . ' ' . $phone_number;
        }

        // 5. Check for duplicate pilot number
        if ( $pilot_id > 0 ) {
            if ( $number_type === 'landline' ) {
                $duplicate = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE country_code = %s AND std_code = %s AND phone_number = %s AND pilot_id != %d",
                    $country_code, $std_code, $phone_number, $pilot_id
                ) );
            } else {
                $duplicate = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE country_code = %s AND number_type = 'mobile' AND phone_number = %s AND pilot_id != %d",
                    $country_code, $phone_number, $pilot_id
                ) );
            }
        } else {
            if ( $number_type === 'landline' ) {
                $duplicate = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE country_code = %s AND std_code = %s AND phone_number = %s",
                    $country_code, $std_code, $phone_number
                ) );
            } else {
                $duplicate = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE country_code = %s AND number_type = 'mobile' AND phone_number = %s",
                    $country_code, $phone_number
                ) );
            }
        }

        if ( $duplicate > 0 ) {
            wp_send_json_error( array( 'message' => 'This pilot number (' . $display_number . ') is already registered in the system.' ) );
        }

        // Rule: All numbers cannot be suspended. At least one number must remain active at any time.
        if ( $status === 0 ) {
            if ( $pilot_id > 0 ) {
                $other_active = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE status = 1 AND pilot_id != %d", $pilot_id ) );
                if ( intval( $other_active ) === 0 ) {
                    wp_send_json_error( array( 'message' => 'Action blocked: All numbers cannot be suspended. At least one pilot number must remain active in the system at all times.' ) );
                }
            } else {
                $active_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE status = 1" );
                if ( intval( $active_count ) === 0 ) {
                    wp_send_json_error( array( 'message' => 'Action blocked: All numbers cannot be suspended. At least one pilot number must remain active in the system at all times.' ) );
                }
            }
        }

        // 6. Handle is_default logic
        $total_existing = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );
        // If this is the only number or marked default, set it
        if ( intval( $total_existing ) === 0 ) {
            $is_default = 1;
        }

        if ( $is_default === 1 ) {
            // Unset default on all other pilot numbers
            $wpdb->query( "UPDATE {$table_name} SET is_default = 0" );
            // Ensure default number is active
            $status = 1;
        }

        // If this number is suspended, it cannot be default
        if ( $status === 0 && $is_default === 1 ) {
            $is_default = 0;
            $another_active = $wpdb->get_var( $wpdb->prepare( "SELECT pilot_id FROM {$table_name} WHERE status = 1 AND pilot_id != %d LIMIT 1", $pilot_id ) );
            if ( $another_active ) {
                $wpdb->update( $table_name, array( 'is_default' => 1 ), array( 'pilot_id' => $another_active ) );
            }
        }

        // 7. Save to Database
        $data = array(
            'country_code'   => $country_code,
            'country_name'   => $country_name,
            'country_iso'    => $country_iso,
            'number_type'    => $number_type,
            'std_code'       => $std_code,
            'phone_number'   => $phone_number,
            'full_number'    => $full_number,
            'display_number' => $display_number,
            'provider_label' => $provider_label,
            'is_default'     => $is_default,
            'status'         => $status,
        );

        $formats = array(
            '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d'
        );

        if ( $pilot_id > 0 ) {
            $updated = $wpdb->update( $table_name, $data, array( 'pilot_id' => $pilot_id ), $formats, array( '%d' ) );
            if ( false === $updated ) {
                wp_send_json_error( array( 'message' => 'Failed to update pilot number. DB error: ' . $wpdb->last_error ) );
            }
            $msg = 'Pilot number updated successfully.';
        } else {
            $inserted = $wpdb->insert( $table_name, $data, $formats );
            if ( false === $inserted ) {
                wp_send_json_error( array( 'message' => 'Failed to add pilot number. DB error: ' . $wpdb->last_error ) );
            }
            $pilot_id = $wpdb->insert_id;
            $msg = 'Pilot number added successfully.';
        }

        wp_send_json_success( array(
            'message'        => $msg,
            'pilot_id'       => $pilot_id,
            'display_number' => $display_number,
        ) );
    }

    /**
     * AJAX handler to toggle pilot number status (Active / Inactive)
     */
    public function ajax_toggle_pilot_number_status() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $pilot_id = isset( $_POST['pilot_id'] ) ? intval( $_POST['pilot_id'] ) : 0;
        if ( ! $pilot_id ) {
            wp_send_json_error( array( 'message' => 'Invalid pilot number ID.' ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';
        $current = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE pilot_id = %d", $pilot_id ) );

        if ( ! $current ) {
            wp_send_json_error( array( 'message' => 'Pilot number not found.' ) );
        }

        if ( isset( $_POST['target_status'] ) ) {
            $new_status = intval( $_POST['target_status'] ) === 1 ? 1 : 0;
        } else {
            $new_status = $current->status ? 0 : 1;
        }

        // Rule: All numbers cannot be suspended. At least one number must remain active at any time.
        if ( $new_status === 0 ) {
            $other_active = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE status = 1 AND pilot_id != %d", $pilot_id ) );
            if ( intval( $other_active ) === 0 ) {
                wp_send_json_error( array(
                    'message' => 'Action blocked: All numbers cannot be suspended. At least one pilot number must remain active in the system at all times.',
                ) );
            }
        }

        // If deactivating the default number, check if others exist
        if ( $new_status === 0 && $current->is_default ) {
            $wpdb->update( $table_name, array( 'is_default' => 0 ), array( 'pilot_id' => $pilot_id ), array( '%d' ), array( '%d' ) );
            // Auto-promote another active number to default if available
            $another_active = $wpdb->get_var( $wpdb->prepare( "SELECT pilot_id FROM {$table_name} WHERE status = 1 AND pilot_id != %d LIMIT 1", $pilot_id ) );
            if ( $another_active ) {
                $wpdb->update( $table_name, array( 'is_default' => 1 ), array( 'pilot_id' => $another_active ), array( '%d' ), array( '%d' ) );
            }
        }

        $wpdb->update(
            $table_name,
            array( 'status' => $new_status ),
            array( 'pilot_id' => $pilot_id ),
            array( '%d' ),
            array( '%d' )
        );

        $status_label = $new_status ? 'reactivated' : 'suspended';
        wp_send_json_success( array(
            'message'    => "Pilot number {$current->display_number} has been {$status_label}.",
            'new_status' => $new_status,
        ) );
    }

    /**
     * AJAX handler to delete pilot number - DELETION DISABLED PER POLICY
     * "nothing gets deleted... only suspended and reactivated if required"
     */
    public function ajax_delete_pilot_number() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        wp_send_json_error( array(
            'message' => 'Deletion is strictly disabled. Records are preserved permanently. You can suspend or reactivate this number as needed.',
        ) );
    }

    /**
     * AJAX handler to set a pilot number as default
     */
    public function ajax_set_default_pilot_number() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $pilot_id = isset( $_POST['pilot_id'] ) ? intval( $_POST['pilot_id'] ) : 0;
        if ( ! $pilot_id ) {
            wp_send_json_error( array( 'message' => 'Invalid pilot number ID.' ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'pilot_numbers';

        // Reset all
        $wpdb->query( "UPDATE {$table_name} SET is_default = 0" );

        // Set this one as default and make sure it is active
        $wpdb->update(
            $table_name,
            array( 'is_default' => 1, 'status' => 1 ),
            array( 'pilot_id' => $pilot_id ),
            array( '%d', '%d' ),
            array( '%d' )
        );

        wp_send_json_success( array(
            'message' => 'Default pilot number updated successfully.',
        ) );
    }
}

new QR_Project_Pilot_Numbers();

