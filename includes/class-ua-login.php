<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once UA_LOGIN_PATH . 'includes/class-ua-login-language.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-auth.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-google.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-shortcode.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-menu.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-widget.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-settings.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-updater.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-advertising.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-paybox.php';
require_once UA_LOGIN_PATH . 'includes/class-ua-login-hivepress.php';

final class UA_Login {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function activate() {
        $defaults = array(
            'enable_registration' => '1',
            'enable_google'       => '0',
            'google_client_id'    => '',
            'google_client_secret'=> '',
            'login_redirect'      => '',
            'logout_redirect'     => '',
            'auto_menu'           => '0',
            'menu_locations'      => array(),
            'button_text'         => '',
            'floating_button'      => '0',
            'floating_position'    => 'right',
            'primary_color'        => '#2563eb',
            'text_color'           => '#172033',
            'surface_color'        => '#ffffff',
            'border_radius'        => '16',
            'form_width'           => '440',
        );
        $current = get_option( 'ua_login_settings', array() );
        unset( $current['interface_language'] );
        update_option( 'ua_login_settings', wp_parse_args( $current, $defaults ) );
    }

    private function __construct() {
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_footer', array( $this, 'render_modal' ) );
        add_action( 'wp_footer', array( $this, 'render_floating_button' ), 20 );
        add_action( 'admin_notices', array( $this, 'admin_notice' ) );
        add_filter( 'plugin_action_links_' . UA_LOGIN_BASENAME, array( $this, 'action_links' ) );

        new UA_Login_Language();
        new UA_Login_Auth();
        new UA_Login_Google();
        new UA_Login_Shortcode();
        new UA_Login_Menu();
        new UA_Login_Settings();
        new UA_Login_Updater();
        new UA_Login_PayBox();
        new UA_Login_Advertising();
        new UA_Login_HivePress();

        add_action( 'widgets_init', static function() {
            register_widget( 'UA_Login_Widget' );
        } );
    }

    public function load_textdomain() {
        load_plugin_textdomain( 'ua-login', false, dirname( UA_LOGIN_BASENAME ) . '/languages' );
    }

    public static function is_pro() {
        return class_exists( 'UA_Login_PayBox' ) && UA_Login_PayBox::is_pro();
    }

    public static function settings() {
        return wp_parse_args( get_option( 'ua_login_settings', array() ), array(
            'enable_registration' => '1',
            'enable_google'       => '0',
            'google_client_id'    => '',
            'google_client_secret' => '',
            'login_redirect'      => '',
            'logout_redirect'     => '',
            'auto_menu'           => '0',
            'menu_locations'      => array(),
            'button_text'         => '',
            'floating_button'      => '0',
            'floating_position'    => 'right',
            'primary_color'        => '#2563eb',
            'text_color'           => '#172033',
            'surface_color'        => '#ffffff',
            'border_radius'        => '16',
            'form_width'           => '440',
        ) );
    }

    public static function current_url() {
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
        $parts = wp_parse_url( $request_uri );
        $path = isset( $parts['path'] ) ? '/' . ltrim( $parts['path'], '/' ) : '/';
        $home_path = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
        if ( $home_path && ( $path === $home_path || 0 === strpos( $path, $home_path . '/' ) ) ) {
            $path = substr( $path, strlen( $home_path ) ) ?: '/';
        }
        $url = home_url( $path );
        if ( ! empty( $parts['query'] ) ) {
            $url .= '?' . $parts['query'];
        }
        return esc_url_raw( $url );
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'ua-login', UA_LOGIN_URL . 'assets/css/ua-login.css', array(), UA_LOGIN_VERSION );
        $settings = self::settings();
        if ( ! self::is_pro() ) {
            $settings['primary_color'] = '#2563eb';
            $settings['text_color'] = '#172033';
            $settings['surface_color'] = '#ffffff';
            $settings['border_radius'] = 16;
            $settings['form_width'] = 440;
        }
        $dynamic_css = ':root{--ua-login-primary:' . esc_attr( $settings['primary_color'] ) . ';--ua-login-text:' . esc_attr( $settings['text_color'] ) . ';--ua-login-surface:' . esc_attr( $settings['surface_color'] ) . ';--ua-login-radius:' . absint( $settings['border_radius'] ) . 'px;--ua-login-width:' . absint( $settings['form_width'] ) . 'px;}';
        wp_add_inline_style( 'ua-login', $dynamic_css );
        if ( ! is_user_logged_in() || '1' === self::settings()['auto_menu'] ) {
            wp_enqueue_script( 'ua-login', UA_LOGIN_URL . 'assets/js/ua-login.js', array(), UA_LOGIN_VERSION, true );
        }
        wp_localize_script( 'ua-login', 'UALogin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'ua_login_nonce' ),
            'i18n'    => array(
                'working' => __( 'Please wait…', 'ua-login' ),
                'error'   => __( 'Something went wrong. Please try again.', 'ua-login' ),
                'showPassword' => __( 'Show password', 'ua-login' ),
                'hidePassword' => __( 'Hide password', 'ua-login' ),
                'refreshPage' => __( 'Your session has expired. Refresh the page and try again.', 'ua-login' ),
            ),
        ) );
    }

    public function render_modal() {
        if ( is_user_logged_in() ) {
            return;
        }
        include UA_LOGIN_PATH . 'templates/modal.php';
    }


    public function render_floating_button() {
        if ( is_user_logged_in() ) {
            return;
        }
        $settings = self::settings();
        if ( ! self::is_pro() || '1' !== $settings['floating_button'] ) {
            return;
        }
        $position = 'left' === $settings['floating_position'] ? 'left' : 'right';
        $text = $settings['button_text'] ?: __( 'Login', 'ua-login' );
        echo '<button type="button" class="ua-login-open ua-login-floating is-' . esc_attr( $position ) . '" data-redirect="' . esc_attr( self::current_url() ) . '">' . esc_html( $text ) . '</button>';
    }

    public function admin_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $settings = self::settings();
        if ( '1' === $settings['enable_google'] && ( empty( $settings['google_client_id'] ) || empty( $settings['google_client_secret'] ) ) ) {
            echo '<div class="notice notice-warning"><p>' . esc_html__( 'UA Login: Google login is enabled, but Client ID or Client Secret is missing.', 'ua-login' ) . '</p></div>';
        }
    }

    public function action_links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ua-login' ) ) . '">' . esc_html__( 'Settings', 'ua-login' ) . '</a>' );
        return $links;
    }
}
