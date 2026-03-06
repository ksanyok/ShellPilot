<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ShellPilot {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'init' ) );
        ShellPilot_Admin::get_instance();
        ShellPilot_Ajax::get_instance();
    }

    public function init() {
        load_plugin_textdomain( 'shellpilot', false, dirname( SHELLPILOT_PLUGIN_BASENAME ) . '/languages' );
    }

    public static function activate() {
        $keys_dir = self::get_keys_directory();
        if ( ! file_exists( $keys_dir ) ) {
            wp_mkdir_p( $keys_dir );
        }

        $htaccess = $keys_dir . '.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            file_put_contents( $htaccess, "Deny from all\n" );
        }

        $index = $keys_dir . 'index.php';
        if ( ! file_exists( $index ) ) {
            file_put_contents( $index, "<?php\n// Silence is golden.\n" );
        }

        $defaults = array(
            'shellpilot_command_logging' => '1',
            'shellpilot_max_log_entries' => '500',
            'shellpilot_allowed_users'   => array( get_current_user_id() ),
        );
        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                update_option( $key, $value );
            }
        }
    }

    public static function deactivate() {
        // Keep data on deactivation, clean up on uninstall
    }

    public static function get_keys_directory() {
        $upload_dir = wp_upload_dir();
        return $upload_dir['basedir'] . '/shellpilot-keys/';
    }

    public static function can_access() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }
        $allowed_users = get_option( 'shellpilot_allowed_users', array() );
        if ( ! empty( $allowed_users ) && ! in_array( get_current_user_id(), (array) $allowed_users, true ) ) {
            return false;
        }
        return true;
    }

    public static function encrypt_data( $data ) {
        $key = wp_salt( 'auth' );
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = openssl_random_pseudo_bytes( $iv_length );
        $encrypted = openssl_encrypt( $data, 'aes-256-cbc', $key, 0, $iv );
        return base64_encode( $iv . $encrypted );
    }

    public static function decrypt_data( $data ) {
        $key = wp_salt( 'auth' );
        $decoded = base64_decode( $data );
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = substr( $decoded, 0, $iv_length );
        $encrypted = substr( $decoded, $iv_length );
        return openssl_decrypt( $encrypted, 'aes-256-cbc', $key, 0, $iv );
    }
}
