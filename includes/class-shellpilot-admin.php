<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ShellPilot_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function add_admin_menu() {
        $icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/></svg>'
        );

        add_menu_page(
            __( 'ShellPilot', 'shellpilot' ),
            __( 'ShellPilot', 'shellpilot' ),
            'manage_options',
            'shellpilot',
            array( $this, 'render_terminal_page' ),
            $icon,
            80
        );

        add_submenu_page(
            'shellpilot',
            __( 'Терминал', 'shellpilot' ),
            __( 'Терминал', 'shellpilot' ),
            'manage_options',
            'shellpilot',
            array( $this, 'render_terminal_page' )
        );

        add_submenu_page(
            'shellpilot',
            __( 'SSH-ключи', 'shellpilot' ),
            __( 'SSH-ключи', 'shellpilot' ),
            'manage_options',
            'shellpilot-keys',
            array( $this, 'render_keys_page' )
        );

        add_submenu_page(
            'shellpilot',
            __( 'Подключения', 'shellpilot' ),
            __( 'Подключения', 'shellpilot' ),
            'manage_options',
            'shellpilot-connections',
            array( $this, 'render_connections_page' )
        );

        add_submenu_page(
            'shellpilot',
            __( 'Настройки', 'shellpilot' ),
            __( 'Настройки', 'shellpilot' ),
            'manage_options',
            'shellpilot-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function enqueue_assets( $hook ) {
        $plugin_pages = array(
            'toplevel_page_shellpilot',
            'shellpilot_page_shellpilot-keys',
            'shellpilot_page_shellpilot-connections',
            'shellpilot_page_shellpilot-settings',
        );

        if ( ! in_array( $hook, $plugin_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'shellpilot-admin',
            SHELLPILOT_PLUGIN_URL . 'assets/css/shellpilot-admin.css',
            array(),
            SHELLPILOT_VERSION
        );

        wp_enqueue_style(
            'shellpilot-google-fonts',
            'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&family=Inter:wght@400;500;600;700&display=swap',
            array(),
            SHELLPILOT_VERSION
        );

        if ( 'toplevel_page_shellpilot' === $hook ) {
            wp_enqueue_script(
                'shellpilot-terminal',
                SHELLPILOT_PLUGIN_URL . 'assets/js/shellpilot-terminal.js',
                array( 'jquery' ),
                SHELLPILOT_VERSION,
                true
            );
            wp_localize_script( 'shellpilot-terminal', 'shellpilotTerminal', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'shellpilot_terminal' ),
                'user'    => get_current_user_id(),
            ) );
        }

        if ( 'shellpilot_page_shellpilot-keys' === $hook ) {
            wp_enqueue_script(
                'shellpilot-keys',
                SHELLPILOT_PLUGIN_URL . 'assets/js/shellpilot-keys.js',
                array( 'jquery' ),
                SHELLPILOT_VERSION,
                true
            );
            wp_localize_script( 'shellpilot-keys', 'shellpilotKeys', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'shellpilot_keys' ),
            ) );
        }

        if ( 'shellpilot_page_shellpilot-connections' === $hook ) {
            wp_enqueue_script(
                'shellpilot-connections',
                SHELLPILOT_PLUGIN_URL . 'assets/js/shellpilot-connections.js',
                array( 'jquery' ),
                SHELLPILOT_VERSION,
                true
            );
            wp_localize_script( 'shellpilot-connections', 'shellpilotConn', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'shellpilot_connections' ),
            ) );
        }
    }

    public function render_terminal_page() {
        if ( ! ShellPilot::can_access() ) {
            wp_die( esc_html__( 'У вас нет доступа к этой странице.', 'shellpilot' ) );
        }
        include SHELLPILOT_PLUGIN_DIR . 'templates/terminal.php';
    }

    public function render_keys_page() {
        if ( ! ShellPilot::can_access() ) {
            wp_die( esc_html__( 'У вас нет доступа к этой странице.', 'shellpilot' ) );
        }
        include SHELLPILOT_PLUGIN_DIR . 'templates/keys.php';
    }

    public function render_connections_page() {
        if ( ! ShellPilot::can_access() ) {
            wp_die( esc_html__( 'У вас нет доступа к этой странице.', 'shellpilot' ) );
        }
        include SHELLPILOT_PLUGIN_DIR . 'templates/connections.php';
    }

    public function render_settings_page() {
        if ( ! ShellPilot::can_access() ) {
            wp_die( esc_html__( 'У вас нет доступа к этой странице.', 'shellpilot' ) );
        }

        if ( isset( $_POST['shellpilot_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['shellpilot_settings_nonce'] ) ), 'shellpilot_save_settings' ) ) {
            $logging = isset( $_POST['command_logging'] ) ? '1' : '0';
            $max_log = isset( $_POST['max_log_entries'] ) ? absint( $_POST['max_log_entries'] ) : 500;
            update_option( 'shellpilot_command_logging', $logging );
            update_option( 'shellpilot_max_log_entries', $max_log );
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Настройки сохранены.', 'shellpilot' ) . '</p></div>';
        }

        include SHELLPILOT_PLUGIN_DIR . 'templates/settings.php';
    }
}
