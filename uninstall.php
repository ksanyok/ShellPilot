<?php
/**
 * ShellPilot Uninstall
 * Removes all plugin data when uninstalled via WordPress.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove options
delete_option( 'shellpilot_keys' );
delete_option( 'shellpilot_connections' );
delete_option( 'shellpilot_command_log' );
delete_option( 'shellpilot_command_logging' );
delete_option( 'shellpilot_max_log_entries' );
delete_option( 'shellpilot_allowed_users' );

// Remove transients
global $wpdb;
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_shellpilot_' ) . '%'
    )
);
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_timeout_shellpilot_' ) . '%'
    )
);

// Remove key files
$upload_dir = wp_upload_dir();
$keys_dir = $upload_dir['basedir'] . '/shellpilot-keys/';
if ( is_dir( $keys_dir ) ) {
    $files = glob( $keys_dir . '*' );
    if ( $files ) {
        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                // Overwrite private keys before deleting
                if ( strpos( $file, '_private' ) !== false ) {
                    $size = filesize( $file );
                    file_put_contents( $file, str_repeat( "\0", $size ) );
                }
                unlink( $file );
            }
        }
    }
    rmdir( $keys_dir );
}
