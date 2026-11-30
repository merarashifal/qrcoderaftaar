<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_OTP {

    /**
     * Generates an OTP, stores it in a transient, and returns it.
     *
     * @param string $identifier The unique identifier for the user (e.g. mobile number, customer ID)
     * @param string $action The context of the OTP (e.g. 'register', 'edit_profile')
     * @param int $length The length of the OTP. Default 4.
     * @return string The generated OTP.
     */
    public static function generate_otp( $identifier, $action, $length = 4 ) {
        $transient_key = self::get_transient_key( $identifier, $action );
        $attempts_key  = $transient_key . '_attempts';

        $attempts_data = get_transient( $attempts_key );
        if ( ! is_array( $attempts_data ) || time() >= $attempts_data['expires_at'] ) {
            $attempts_data = [ 'count' => 0, 'expires_at' => time() + 30 * MINUTE_IN_SECONDS ];
        }

        if ( $attempts_data['count'] >= 3 ) {
            $remaining = ceil( ($attempts_data['expires_at'] - time()) / 60 );
            return new WP_Error( 'otp_blocked', "Maximum OTP requests reached. Please try again after {$remaining} minutes." );
        }

        $attempts_data['count']++;
        $ttl = $attempts_data['expires_at'] - time();
        set_transient( $attempts_key, $attempts_data, $ttl );

        // Generate a random numeric OTP
        $min = pow( 10, $length - 1 );
        $max = pow( 10, $length ) - 1;
        $otp = (string) wp_rand( $min, $max );

        // Store in transient for 10 minutes
        set_transient( $transient_key, $otp, 10 * MINUTE_IN_SECONDS );

        // TODO: In production, integrate with SMS/Email Gateway here to send $otp to user.
        
        return [
            'otp'      => $otp,
            'attempts' => $attempts_data['count']
        ];
    }

    /**
     * Verifies the provided OTP against the stored transient.
     *
     * @param string $identifier The unique identifier for the user
     * @param string $action The context of the OTP
     * @param string $input_otp The OTP provided by the user
     * @return bool True if valid, false otherwise.
     */
    public static function verify_otp( $identifier, $action, $input_otp ) {
        $transient_key = self::get_transient_key( $identifier, $action );
        $fails_key     = $transient_key . '_fails';
        
        $stored_otp = get_transient( $transient_key );

        if ( false === $stored_otp ) {
            return new WP_Error( 'otp_expired', 'OTP has expired or does not exist. Please request a new one.' );
        }

        $fails = (int) get_transient( $fails_key );
        if ( $fails >= 4 ) {
            delete_transient( $transient_key );
            delete_transient( $fails_key );
            return new WP_Error( 'otp_max_retries', 'Maximum incorrect attempts reached. Please request a new OTP.' );
        }

        if ( (string) $stored_otp === (string) $input_otp ) {
            // Delete the transients so it cannot be reused
            delete_transient( $transient_key );
            delete_transient( $fails_key );
            return true;
        }

        // Incorrect OTP
        $fails++;
        set_transient( $fails_key, $fails, 10 * MINUTE_IN_SECONDS );
        
        if ( $fails >= 4 ) {
            delete_transient( $transient_key );
            delete_transient( $fails_key );
            return new WP_Error( 'otp_max_retries', 'Maximum incorrect attempts reached. Please request a new OTP.' );
        }

        return new WP_Error( 'otp_invalid', 'Invalid OTP. Attempts remaining: ' . (4 - $fails) );
    }

    /**
     * Helper to generate a consistent transient key.
     */
    private static function get_transient_key( $identifier, $action ) {
        // Transients should be < 172 chars. md5 ensures it's short and safe.
        $hash = md5( $identifier . '_' . $action );
        return 'qr_otp_' . $hash;
    }
}
