<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ShellPilot_Ajax {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Terminal
        add_action( 'wp_ajax_shellpilot_exec', array( $this, 'handle_exec' ) );
        add_action( 'wp_ajax_shellpilot_system_info', array( $this, 'handle_system_info' ) );

        // SSH Remote
        add_action( 'wp_ajax_shellpilot_ssh_exec', array( $this, 'handle_ssh_exec' ) );
        add_action( 'wp_ajax_shellpilot_test_connection', array( $this, 'handle_test_connection' ) );

        // Keys
        add_action( 'wp_ajax_shellpilot_generate_key', array( $this, 'handle_generate_key' ) );
        add_action( 'wp_ajax_shellpilot_delete_key', array( $this, 'handle_delete_key' ) );
        add_action( 'wp_ajax_shellpilot_download_key', array( $this, 'handle_download_key' ) );
        add_action( 'wp_ajax_shellpilot_install_key', array( $this, 'handle_install_key' ) );
        add_action( 'wp_ajax_shellpilot_get_keys', array( $this, 'handle_get_keys' ) );
        add_action( 'wp_ajax_shellpilot_get_key_detail', array( $this, 'handle_get_key_detail' ) );

        // Connections
        add_action( 'wp_ajax_shellpilot_save_connection', array( $this, 'handle_save_connection' ) );
        add_action( 'wp_ajax_shellpilot_delete_connection', array( $this, 'handle_delete_connection' ) );
        add_action( 'wp_ajax_shellpilot_get_connections', array( $this, 'handle_get_connections' ) );
    }

    /* ------------------------------------------------------------------
     * Terminal
     * ----------------------------------------------------------------*/

    public function handle_exec() {
        check_ajax_referer( 'shellpilot_terminal', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $command = isset( $_POST['command'] ) ? sanitize_text_field( wp_unslash( $_POST['command'] ) ) : '';
        if ( empty( $command ) ) {
            wp_send_json_error( 'Empty command.' );
        }

        // Handle cd command separately to track cwd
        if ( preg_match( '/^cd\s+(.+)$/', $command, $matches ) ) {
            $target = trim( $matches[1] );
            $cwd = $this->resolve_path( $target );
            if ( is_dir( $cwd ) ) {
                ShellPilot_Terminal::set_working_directory( $cwd );
                wp_send_json_success( array(
                    'output'    => '',
                    'exit_code' => 0,
                    'cwd'       => $cwd,
                ) );
            } else {
                wp_send_json_success( array(
                    'output'    => "cd: no such file or directory: {$target}",
                    'exit_code' => 1,
                    'cwd'       => ShellPilot_Terminal::get_system_info()['cwd'],
                ) );
            }
        }

        // Execute cd + command if command contains cd &&
        $info = ShellPilot_Terminal::get_system_info();
        $full_command = 'cd ' . escapeshellarg( $info['cwd'] ) . ' && ' . $command;

        // Detect if command changes directory
        $full_command .= '; echo "___SHELLPILOT_CWD___"; pwd';

        $result = ShellPilot_Terminal::execute_command( $full_command );

        // Extract new cwd
        $output = $result['output'];
        $cwd = $info['cwd'];
        if ( strpos( $output, '___SHELLPILOT_CWD___' ) !== false ) {
            $parts = explode( '___SHELLPILOT_CWD___', $output );
            $output = rtrim( $parts[0] );
            $new_cwd = trim( $parts[1] );
            if ( ! empty( $new_cwd ) && is_dir( $new_cwd ) ) {
                $cwd = $new_cwd;
                ShellPilot_Terminal::set_working_directory( $cwd );
            }
        }

        wp_send_json_success( array(
            'output'    => $output,
            'exit_code' => $result['exit_code'],
            'cwd'       => $cwd,
        ) );
    }

    public function handle_system_info() {
        check_ajax_referer( 'shellpilot_terminal', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }
        wp_send_json_success( ShellPilot_Terminal::get_system_info() );
    }

    /* ------------------------------------------------------------------
     * SSH Remote Execution
     * ----------------------------------------------------------------*/

    public function handle_ssh_exec() {
        check_ajax_referer( 'shellpilot_terminal', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $connection_id = isset( $_POST['connection_id'] ) ? sanitize_text_field( wp_unslash( $_POST['connection_id'] ) ) : '';
        $command = isset( $_POST['command'] ) ? sanitize_text_field( wp_unslash( $_POST['command'] ) ) : '';

        if ( empty( $connection_id ) || empty( $command ) ) {
            wp_send_json_error( 'Missing parameters.' );
        }

        $result = ShellPilot_Terminal::execute_ssh_command( $connection_id, $command );
        wp_send_json_success( $result );
    }

    public function handle_test_connection() {
        check_ajax_referer( 'shellpilot_connections', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $connection_id = isset( $_POST['connection_id'] ) ? sanitize_text_field( wp_unslash( $_POST['connection_id'] ) ) : '';
        if ( empty( $connection_id ) ) {
            wp_send_json_error( 'Missing connection ID.' );
        }

        $result = ShellPilot_Terminal::execute_ssh_command( $connection_id, 'echo "ShellPilot connection OK" && whoami' );
        wp_send_json_success( $result );
    }

    /* ------------------------------------------------------------------
     * Keys
     * ----------------------------------------------------------------*/

    public function handle_generate_key() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'rsa';
        $bits = isset( $_POST['bits'] ) ? absint( $_POST['bits'] ) : 4096;
        $passphrase = isset( $_POST['passphrase'] ) ? sanitize_text_field( wp_unslash( $_POST['passphrase'] ) ) : '';

        if ( empty( $name ) ) {
            wp_send_json_error( 'Key name is required.' );
        }

        if ( ! in_array( $type, array( 'rsa', 'ed25519' ), true ) ) {
            $type = 'rsa';
        }

        $result = ShellPilot_Keys::generate_key_pair( $name, $type, $bits, $passphrase );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success( $result );
    }

    public function handle_delete_key() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';
        if ( empty( $key_id ) ) {
            wp_send_json_error( 'Key ID is required.' );
        }

        ShellPilot_Keys::delete_key( $key_id );
        wp_send_json_success( 'Key deleted.' );
    }

    public function handle_download_key() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';
        $key_type = isset( $_POST['key_type'] ) ? sanitize_text_field( wp_unslash( $_POST['key_type'] ) ) : 'private';

        if ( 'public' === $key_type ) {
            $key = ShellPilot_Keys::get_key( $key_id );
            if ( ! $key ) {
                wp_send_json_error( 'Key not found.' );
            }
            wp_send_json_success( array( 'content' => $key['public_key'], 'filename' => $key['name'] . '_public.pub' ) );
        } else {
            $content = ShellPilot_Keys::get_private_key_content( $key_id );
            if ( is_wp_error( $content ) ) {
                wp_send_json_error( $content->get_error_message() );
            }
            $key = ShellPilot_Keys::get_key( $key_id );
            wp_send_json_success( array( 'content' => $content, 'filename' => $key['name'] . '_private.pem' ) );
        }
    }

    public function handle_install_key() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';
        if ( empty( $key_id ) ) {
            wp_send_json_error( 'Key ID is required.' );
        }

        $result = ShellPilot_Keys::install_public_key( $key_id );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        wp_send_json_success( $result );
    }

    public function handle_get_keys() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }
        wp_send_json_success( array_values( ShellPilot_Keys::get_all_keys() ) );
    }

    public function handle_get_key_detail() {
        check_ajax_referer( 'shellpilot_keys', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';
        if ( empty( $key_id ) ) {
            wp_send_json_error( 'Key ID is required.' );
        }

        $key = ShellPilot_Keys::get_key( $key_id );
        if ( ! $key ) {
            wp_send_json_error( 'Key not found.' );
        }

        $private_content = ShellPilot_Keys::get_private_key_content( $key_id );
        $private_path    = ShellPilot::get_keys_directory() . sanitize_file_name( $key_id ) . '_private.pem';

        // Build SSH command based on connections using this key
        $connections = get_option( 'shellpilot_connections', array() );
        $ssh_commands = array();
        foreach ( $connections as $conn ) {
            if ( isset( $conn['auth_type'], $conn['key_id'] ) && 'key' === $conn['auth_type'] && $conn['key_id'] === $key_id ) {
                $port_flag = ( isset( $conn['port'] ) && 22 !== (int) $conn['port'] ) ? ' -p ' . intval( $conn['port'] ) : '';
                $ssh_commands[] = array(
                    'name'    => $conn['name'],
                    'command' => 'ssh -i ' . $private_path . $port_flag . ' ' . $conn['username'] . '@' . $conn['host'],
                );
            }
        }

        // System info for generic command
        $info = ShellPilot_Terminal::get_system_info();

        wp_send_json_success( array(
            'private_key'   => is_wp_error( $private_content ) ? '' : $private_content,
            'private_path'  => $private_path,
            'ssh_commands'  => $ssh_commands,
            'ssh_generic'   => 'ssh -i ' . $private_path . ' ' . $info['user'] . '@' . $info['hostname'],
            'server_user'   => $info['user'],
            'server_host'   => $info['hostname'],
        ) );
    }

    /* ------------------------------------------------------------------
     * Connections
     * ----------------------------------------------------------------*/

    public function handle_save_connection() {
        check_ajax_referer( 'shellpilot_connections', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $conn_id   = isset( $_POST['conn_id'] ) ? sanitize_text_field( wp_unslash( $_POST['conn_id'] ) ) : '';
        $name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $host      = isset( $_POST['host'] ) ? sanitize_text_field( wp_unslash( $_POST['host'] ) ) : '';
        $port      = isset( $_POST['port'] ) ? absint( $_POST['port'] ) : 22;
        $username  = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
        $auth_type = isset( $_POST['auth_type'] ) ? sanitize_text_field( wp_unslash( $_POST['auth_type'] ) ) : 'password';
        $password  = isset( $_POST['password'] ) ? sanitize_text_field( wp_unslash( $_POST['password'] ) ) : '';
        $key_id    = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : '';

        if ( empty( $name ) || empty( $host ) || empty( $username ) ) {
            wp_send_json_error( 'Name, host, and username are required.' );
        }

        if ( empty( $conn_id ) ) {
            $conn_id = sanitize_file_name( wp_generate_uuid4() );
        }

        $connections = get_option( 'shellpilot_connections', array() );
        $connections[ $conn_id ] = array(
            'id'        => $conn_id,
            'name'      => $name,
            'host'      => $host,
            'port'      => $port,
            'username'  => $username,
            'auth_type' => $auth_type,
            'password'  => ! empty( $password ) ? ShellPilot::encrypt_data( $password ) : '',
            'key_id'    => $key_id,
            'updated'   => current_time( 'mysql' ),
        );
        update_option( 'shellpilot_connections', $connections );

        wp_send_json_success( array( 'id' => $conn_id, 'message' => 'Connection saved.' ) );
    }

    public function handle_delete_connection() {
        check_ajax_referer( 'shellpilot_connections', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $conn_id = isset( $_POST['conn_id'] ) ? sanitize_text_field( wp_unslash( $_POST['conn_id'] ) ) : '';
        if ( empty( $conn_id ) ) {
            wp_send_json_error( 'Connection ID is required.' );
        }

        $connections = get_option( 'shellpilot_connections', array() );
        unset( $connections[ $conn_id ] );
        update_option( 'shellpilot_connections', $connections );

        wp_send_json_success( 'Connection deleted.' );
    }

    public function handle_get_connections() {
        check_ajax_referer( 'shellpilot_connections', 'nonce' );
        if ( ! ShellPilot::can_access() ) {
            wp_send_json_error( 'Access denied.' );
        }

        $connections = get_option( 'shellpilot_connections', array() );
        // Strip passwords from response
        $safe = array();
        foreach ( $connections as $conn ) {
            unset( $conn['password'] );
            $safe[] = $conn;
        }
        wp_send_json_success( $safe );
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    private function resolve_path( $target ) {
        $info = ShellPilot_Terminal::get_system_info();
        $cwd = $info['cwd'];

        if ( '~' === $target || 0 === strpos( $target, '~/' ) ) {
            $target = str_replace( '~', $info['home'], $target );
        }

        if ( 0 === strpos( $target, '/' ) ) {
            return realpath( $target ) ?: $target;
        }

        $resolved = realpath( $cwd . '/' . $target );
        return $resolved ?: $cwd . '/' . $target;
    }
}
