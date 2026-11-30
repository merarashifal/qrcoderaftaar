<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QR_Engine {

    public function generate_batch( $client_id, $plan_id, $quantity ) {
        global $wpdb;

        $results = [];

        // Verify client exists and get url
        $client = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_clients WHERE client_id = %d", $client_id ) );
        if ( ! $client ) {
            return [ 'error' => 'Client not found.' ];
        }
        $client_url = $client->client_url;

        // Ensure upload directory exists for QR codes
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/qrcodes';
        if ( ! file_exists( $qr_dir ) ) {
            wp_mkdir_p( $qr_dir );
        }

        $options = new QROptions([
            'version'         => 6,
            'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
            'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::H, // High error correction needed for logo
            'scale'           => 8,
            'imageTransparent'=> false,
        ]);

        $logo_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/images/raftaar-logo.png';

        for ( $i = 0; $i < $quantity; $i++ ) {
            // Generate 4 digit alphanumeric code
            $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $random_chars = '';
            for ( $j = 0; $j < 4; $j++ ) {
                $random_chars .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
            }

            // RCCPL + client_id + plan_id + 4 chars (NO hyphens)
            $unique_id = 'RCCPL' . $client_id . $plan_id . $random_chars;

            // Generate URL for QR
            $qr_value = home_url( '/qr/' . $unique_id );

            // Generate image file
            $filename = 'qr_' . $unique_id . '.png';
            $filepath = $qr_dir . '/' . $filename;
            $fileurl = $upload_dir['baseurl'] . '/qrcodes/' . $filename;

            try {
                $qrcode = new QRCode( $options );
                $qrcode->render( $qr_value, $filepath );

                // Composite the logo over the QR code
                if ( file_exists( $logo_path ) ) {
                    $qr_image = imagecreatefrompng( $filepath );
                    $logo = imagecreatefrompng( $logo_path );

                    $qr_width = imagesx( $qr_image );
                    $qr_height = imagesy( $qr_image );
                    $logo_width = imagesx( $logo );
                    $logo_height = imagesy( $logo );

                    // Logo takes up approx 37.5% of the QR code width (1.5x bigger)
                    $new_logo_width = $qr_width * 0.375;
                    $new_logo_height = ( $logo_height / $logo_width ) * $new_logo_width;

                    $dst_x = ( $qr_width - $new_logo_width ) / 2;
                    $dst_y = ( $qr_height - $new_logo_height ) / 2;

                    // Merge logo
                    imagecopyresampled(
                        $qr_image, $logo, 
                        $dst_x, $dst_y, 
                        0, 0, 
                        $new_logo_width, $new_logo_height, 
                        $logo_width, $logo_height
                    );

                    imagepng( $qr_image, $filepath );
                    imagedestroy( $qr_image );
                    imagedestroy( $logo );
                }
            } catch ( Exception $e ) {
                return [ 'error' => 'Failed to generate QR image: ' . $e->getMessage() ];
            }

            // Insert into DB
            $wpdb->insert(
                'wp_qr_codes',
                [
                    'unique_id'        => $unique_id,
                    'qr_code_value'    => $qr_value,
                    'qr_code_file_url' => $fileurl,
                    'client_id'        => $client_id,
                    'plan_id'          => $plan_id,
                    'status'           => 'generated',
                    'date_created'     => current_time( 'mysql' )
                ],
                [ '%s', '%s', '%s', '%d', '%d', '%s', '%s' ]
            );

            $results[] = [
                'id'        => $wpdb->insert_id,
                'unique_id' => $unique_id,
                'url'       => $fileurl,
                'value'     => $qr_value
            ];
        }

        return $results;
    }
}
