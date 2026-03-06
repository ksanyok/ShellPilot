<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ShellPilot_Keys {

    public static function generate_key_pair( $name, $type = 'rsa', $bits = 4096, $passphrase = '' ) {
        $keys_dir = ShellPilot::get_keys_directory();
        if ( ! file_exists( $keys_dir ) ) {
            wp_mkdir_p( $keys_dir );
        }

        $key_id = sanitize_file_name( wp_generate_uuid4() );
        $private_file = $keys_dir . $key_id . '_private.pem';
        $public_file  = $keys_dir . $key_id . '_public.pub';

        if ( 'ed25519' === $type ) {
            $cmd = 'ssh-keygen -t ed25519';
        } else {
            $cmd = 'ssh-keygen -t rsa -b ' . intval( $bits );
        }

        $cmd .= ' -f ' . escapeshellarg( $private_file );
        $cmd .= ' -N ' . escapeshellarg( $passphrase );
        $cmd .= ' -C ' . escapeshellarg( sanitize_text_field( $name ) . '@shellpilot' );

        $output = array();
        $return_code = 0;
        exec( $cmd . ' 2>&1', $output, $return_code );

        if ( 0 !== $return_code || ! file_exists( $private_file ) ) {
            return new WP_Error( 'keygen_failed', implode( "\n", $output ) );
        }

        // ssh-keygen creates .pub next to private key
        $generated_pub = $private_file . '.pub';
        if ( file_exists( $generated_pub ) ) {
            rename( $generated_pub, $public_file );
        }

        chmod( $private_file, 0600 );
        chmod( $public_file, 0644 );

        $public_key = file_get_contents( $public_file );

        $keys = get_option( 'shellpilot_keys', array() );
        $keys[ $key_id ] = array(
            'id'         => $key_id,
            'name'       => sanitize_text_field( $name ),
            'type'       => $type,
            'bits'       => $bits,
            'has_pass'   => ! empty( $passphrase ),
            'public_key' => $public_key,
            'fingerprint'=> self::get_fingerprint( $public_file ),
            'created'    => current_time( 'mysql' ),
            'created_by' => get_current_user_id(),
        );
        update_option( 'shellpilot_keys', $keys );

        return array(
            'id'          => $key_id,
            'name'        => sanitize_text_field( $name ),
            'public_key'  => $public_key,
            'fingerprint' => $keys[ $key_id ]['fingerprint'],
        );
    }

    public static function get_all_keys() {
        return get_option( 'shellpilot_keys', array() );
    }

    public static function get_key( $key_id ) {
        $keys = self::get_all_keys();
        return isset( $keys[ $key_id ] ) ? $keys[ $key_id ] : null;
    }

    public static function delete_key( $key_id ) {
        $key_id = sanitize_file_name( $key_id );
        $keys_dir = ShellPilot::get_keys_directory();

        $private_file = $keys_dir . $key_id . '_private.pem';
        $public_file  = $keys_dir . $key_id . '_public.pub';

        if ( file_exists( $private_file ) ) {
            // Overwrite before deleting for security
            $size = filesize( $private_file );
            file_put_contents( $private_file, str_repeat( "\0", $size ) );
            unlink( $private_file );
        }
        if ( file_exists( $public_file ) ) {
            unlink( $public_file );
        }

        $keys = get_option( 'shellpilot_keys', array() );
        unset( $keys[ $key_id ] );
        update_option( 'shellpilot_keys', $keys );

        return true;
    }

    public static function get_private_key_content( $key_id ) {
        $key_id = sanitize_file_name( $key_id );
        $keys_dir = ShellPilot::get_keys_directory();
        $private_file = $keys_dir . $key_id . '_private.pem';

        if ( ! file_exists( $private_file ) ) {
            return new WP_Error( 'not_found', 'Private key file not found.' );
        }

        return file_get_contents( $private_file );
    }

    public static function install_public_key( $key_id ) {
        $key = self::get_key( $key_id );
        if ( ! $key ) {
            return new WP_Error( 'not_found', 'Key not found.' );
        }

        $home = getenv( 'HOME' );
        if ( ! $home && function_exists( 'posix_getpwuid' ) ) {
            $info = posix_getpwuid( posix_getuid() );
            $home = $info['dir'] ?? '';
        }

        if ( empty( $home ) ) {
            return new WP_Error( 'no_home', 'Cannot determine home directory.' );
        }

        $ssh_dir = $home . '/.ssh';
        if ( ! is_dir( $ssh_dir ) ) {
            mkdir( $ssh_dir, 0700, true );
        }

        $auth_keys_file = $ssh_dir . '/authorized_keys';
        $public_key = trim( $key['public_key'] );

        // Check if already installed
        if ( file_exists( $auth_keys_file ) ) {
            $current = file_get_contents( $auth_keys_file );
            if ( strpos( $current, $public_key ) !== false ) {
                return array( 'message' => 'Key already installed.' );
            }
        }

        $result = file_put_contents( $auth_keys_file, $public_key . "\n", FILE_APPEND | LOCK_EX );
        if ( false === $result ) {
            return new WP_Error( 'write_failed', 'Failed to write to authorized_keys.' );
        }

        chmod( $auth_keys_file, 0600 );

        return array( 'message' => 'Public key installed to authorized_keys.' );
    }

    private static function get_fingerprint( $public_key_file ) {
        $output = array();
        exec( 'ssh-keygen -lf ' . escapeshellarg( $public_key_file ) . ' 2>&1', $output );
        return ! empty( $output[0] ) ? $output[0] : '';
    }
}
