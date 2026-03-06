<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ShellPilot_Terminal {

    public static function execute_command( $command ) {
        if ( ! ShellPilot::can_access() ) {
            return array(
                'success' => false,
                'output'  => 'Access denied.',
            );
        }

        $blocked = self::is_blocked_command( $command );
        if ( $blocked ) {
            return array(
                'success' => false,
                'output'  => "Blocked: command not allowed ({$blocked}).",
            );
        }

        $descriptors = array(
            0 => array( 'pipe', 'r' ),
            1 => array( 'pipe', 'w' ),
            2 => array( 'pipe', 'w' ),
        );

        $env = array(
            'PATH'  => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
            'HOME'  => self::get_home_directory(),
            'TERM'  => 'xterm',
            'LANG'  => 'en_US.UTF-8',
        );

        $cwd = self::get_working_directory();
        $process = proc_open( $command, $descriptors, $pipes, $cwd, $env );

        if ( ! is_resource( $process ) ) {
            return array(
                'success' => false,
                'output'  => 'Failed to execute command.',
            );
        }

        fclose( $pipes[0] );

        $stdout = stream_get_contents( $pipes[1] );
        fclose( $pipes[1] );

        $stderr = stream_get_contents( $pipes[2] );
        fclose( $pipes[2] );

        $exit_code = proc_close( $process );

        $output = $stdout;
        if ( ! empty( $stderr ) ) {
            $output .= ( ! empty( $output ) ? "\n" : '' ) . $stderr;
        }

        if ( '1' === get_option( 'shellpilot_command_logging', '1' ) ) {
            self::log_command( $command, $output, $exit_code );
        }

        return array(
            'success'   => 0 === $exit_code,
            'output'    => $output,
            'exit_code' => $exit_code,
        );
    }

    public static function execute_ssh_command( $connection_id, $command ) {
        if ( ! ShellPilot::can_access() ) {
            return array( 'success' => false, 'output' => 'Access denied.' );
        }

        $connections = get_option( 'shellpilot_connections', array() );
        if ( ! isset( $connections[ $connection_id ] ) ) {
            return array( 'success' => false, 'output' => 'Connection not found.' );
        }

        $conn = $connections[ $connection_id ];
        $host = $conn['host'];
        $port = intval( $conn['port'] );
        $username = $conn['username'];
        $auth_type = $conn['auth_type'];

        $ssh_options = "-o StrictHostKeyChecking=no -o ConnectTimeout=10 -p {$port}";

        if ( 'key' === $auth_type && ! empty( $conn['key_id'] ) ) {
            $keys_dir = ShellPilot::get_keys_directory();
            $key_file = $keys_dir . sanitize_file_name( $conn['key_id'] ) . '_private.pem';
            if ( ! file_exists( $key_file ) ) {
                return array( 'success' => false, 'output' => 'SSH key file not found.' );
            }
            $escaped_key = escapeshellarg( $key_file );
            $ssh_cmd = "ssh {$ssh_options} -i {$escaped_key} " . escapeshellarg( "{$username}@{$host}" ) . " " . escapeshellarg( $command );
        } else {
            $ssh_cmd = "sshpass -p " . escapeshellarg( ShellPilot::decrypt_data( $conn['password'] ) ) . " ssh {$ssh_options} " . escapeshellarg( "{$username}@{$host}" ) . " " . escapeshellarg( $command );
        }

        $descriptors = array(
            0 => array( 'pipe', 'r' ),
            1 => array( 'pipe', 'w' ),
            2 => array( 'pipe', 'w' ),
        );

        $process = proc_open( $ssh_cmd, $descriptors, $pipes );
        if ( ! is_resource( $process ) ) {
            return array( 'success' => false, 'output' => 'Failed to start SSH process.' );
        }

        fclose( $pipes[0] );
        $stdout = stream_get_contents( $pipes[1] );
        fclose( $pipes[1] );
        $stderr = stream_get_contents( $pipes[2] );
        fclose( $pipes[2] );
        $exit_code = proc_close( $process );

        $output = $stdout;
        if ( ! empty( $stderr ) ) {
            $output .= ( ! empty( $output ) ? "\n" : '' ) . $stderr;
        }

        return array(
            'success'   => 0 === $exit_code,
            'output'    => $output,
            'exit_code' => $exit_code,
        );
    }

    private static function is_blocked_command( $command ) {
        $dangerous_patterns = array(
            '/\brm\s+-rf\s+\/(?:\s|$)/',
            '/\bmkfs\b/',
            '/\bdd\s+.*of=\/dev\//',
            '/:(){ :\|:& };:/',
            '/>\s*\/dev\/[sh]da/',
            '/\bshutdown\b/',
            '/\breboot\b/',
            '/\binit\s+0\b/',
            '/\bhalt\b/',
        );

        foreach ( $dangerous_patterns as $pattern ) {
            if ( preg_match( $pattern, $command ) ) {
                return trim( $pattern, '/' );
            }
        }

        return false;
    }

    private static function get_working_directory() {
        $session_key = 'shellpilot_cwd_' . get_current_user_id();
        $cwd = get_transient( $session_key );
        if ( ! $cwd || ! is_dir( $cwd ) ) {
            $cwd = ABSPATH;
        }
        return $cwd;
    }

    public static function set_working_directory( $dir ) {
        $session_key = 'shellpilot_cwd_' . get_current_user_id();
        set_transient( $session_key, $dir, HOUR_IN_SECONDS );
    }

    private static function get_home_directory() {
        $home = getenv( 'HOME' );
        if ( ! $home ) {
            $info = posix_getpwuid( posix_getuid() );
            $home = $info['dir'] ?? '/tmp';
        }
        return $home;
    }

    private static function log_command( $command, $output, $exit_code ) {
        $log = get_option( 'shellpilot_command_log', array() );
        $max = intval( get_option( 'shellpilot_max_log_entries', 500 ) );

        $log[] = array(
            'time'      => current_time( 'mysql' ),
            'user_id'   => get_current_user_id(),
            'command'   => $command,
            'exit_code' => $exit_code,
        );

        if ( count( $log ) > $max ) {
            $log = array_slice( $log, -$max );
        }

        update_option( 'shellpilot_command_log', $log, false );
    }

    public static function get_system_info() {
        return array(
            'hostname'   => gethostname(),
            'os'         => php_uname( 's' ) . ' ' . php_uname( 'r' ),
            'php'        => PHP_VERSION,
            'user'       => get_current_user(),
            'cwd'        => self::get_working_directory(),
            'home'       => self::get_home_directory(),
            'wp_version' => get_bloginfo( 'version' ),
        );
    }
}
