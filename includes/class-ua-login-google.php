<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Google {
    const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const USER_URL  = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function __construct() {
        add_action( 'admin_post_nopriv_ua_google_start', array( $this, 'start' ) );
        add_action( 'admin_post_ua_google_start', array( $this, 'start' ) );
        add_action( 'admin_post_nopriv_ua_google_callback', array( $this, 'callback' ) );
        add_action( 'admin_post_ua_google_callback', array( $this, 'callback' ) );
        add_action( 'admin_post_ua_google_test', array( $this, 'test' ) );
    }


    public function test() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to perform this action.', 'ua-login' ) );
        }
        check_admin_referer( 'ua_google_test' );
        $settings = UA_Login::settings();
        if ( '1' !== $settings['enable_google'] || empty( $settings['google_client_id'] ) || empty( $settings['google_client_secret'] ) ) {
            $this->test_redirect( 'error', __( 'Google login is not configured.', 'ua-login' ) );
        }
        $state = wp_generate_password( 32, false, false );
        $binding = wp_generate_password( 48, false, false );
        self::set_binding_cookie( $binding );
        set_transient( 'ua_login_google_' . $state, array( 'redirect' => admin_url( 'admin.php?page=ua-login' ), 'binding' => hash( 'sha256', $binding ), 'test' => 1 ), 10 * MINUTE_IN_SECONDS );
        $url = add_query_arg( array(
            'client_id' => $settings['google_client_id'],
            'redirect_uri' => self::callback_url(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ), self::AUTH_URL );
        wp_safe_redirect( $url );
        exit;
    }

    private function test_redirect( $status, $message = '' ) {
        $url = add_query_arg( array(
            'page' => 'ua-login',
            'ua_google_test' => $status,
            'message' => $message,
        ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    public static function callback_url() {
        return admin_url( 'admin-post.php?action=ua_google_callback' );
    }

    private static function set_binding_cookie( $token ) {
        $name = 'ua_login_google_bind';
        $options = array(
            'expires'  => time() + 10 * MINUTE_IN_SECONDS,
            'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        );
        setcookie( $name, $token, $options );
        $_COOKIE[ $name ] = $token;
    }

    private static function clear_binding_cookie() {
        $name = 'ua_login_google_bind';
        $options = array(
            'expires'  => time() - HOUR_IN_SECONDS,
            'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        );
        setcookie( $name, '', $options );
        unset( $_COOKIE[ $name ] );
    }

    public static function start_url( $redirect = '' ) {
        return add_query_arg( array(
            'action'   => 'ua_google_start',
            'redirect' => $redirect ? $redirect : '',
            'context'  => UA_Login::current_url(),
        ), admin_url( 'admin-post.php' ) );
    }

    public function start() {
        $settings = UA_Login::settings();
        if ( '1' !== $settings['enable_google'] || empty( $settings['google_client_id'] ) || empty( $settings['google_client_secret'] ) ) {
            wp_die( esc_html__( 'Google login is not configured.', 'ua-login' ) );
        }

        $redirect = isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : '';
        $context = isset( $_GET['context'] ) ? esc_url_raw( wp_unslash( $_GET['context'] ) ) : '';
        $state = wp_generate_password( 32, false, false );
        $binding = wp_generate_password( 48, false, false );
        self::set_binding_cookie( $binding );
        set_transient( 'ua_login_google_' . $state, array( 'redirect' => $redirect, 'context' => $context, 'binding' => hash( 'sha256', $binding ) ), 10 * MINUTE_IN_SECONDS );

        $url = add_query_arg( array(
            'client_id'             => $settings['google_client_id'],
            'redirect_uri'          => self::callback_url(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $state,
            'access_type'           => 'online',
            'include_granted_scopes'=> 'true',
            'prompt'                => 'select_account',
        ), self::AUTH_URL );

        wp_safe_redirect( $url );
        exit;
    }

    public function callback() {
        $state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
        $code  = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
        $oauth_error = sanitize_text_field( wp_unslash( $_GET['error'] ?? '' ) );
        $saved = get_transient( 'ua_login_google_' . $state );
        delete_transient( 'ua_login_google_' . $state );

        if ( $oauth_error && is_array( $saved ) && ! empty( $saved['test'] ) ) {
            $this->test_redirect( 'error', $oauth_error );
        }
        $cookie_binding = isset( $_COOKIE['ua_login_google_bind'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['ua_login_google_bind'] ) ) : '';
        self::clear_binding_cookie();
        if ( ! $state || ! $code || ! is_array( $saved ) || empty( $saved['binding'] ) || ! $cookie_binding || ! hash_equals( (string) $saved['binding'], hash( 'sha256', $cookie_binding ) ) ) {
            wp_die( esc_html__( 'Invalid or expired Google authorization request.', 'ua-login' ) );
        }

        $settings = UA_Login::settings();
        $token_response = wp_remote_post( self::TOKEN_URL, array(
            'timeout' => 20,
            'body'    => array(
                'code'          => $code,
                'client_id'     => $settings['google_client_id'],
                'client_secret' => $settings['google_client_secret'],
                'redirect_uri'  => self::callback_url(),
                'grant_type'    => 'authorization_code',
            ),
        ) );

        if ( is_wp_error( $token_response ) ) {
            if ( ! empty( $saved['test'] ) ) { $this->test_redirect( 'error', $token_response->get_error_message() ); }
            wp_die( esc_html( $token_response->get_error_message() ) );
        }
        $token_data = json_decode( wp_remote_retrieve_body( $token_response ), true );
        if ( empty( $token_data['access_token'] ) ) {
            $detail = sanitize_text_field( $token_data['error_description'] ?? $token_data['error'] ?? __( 'Google did not return an access token.', 'ua-login' ) );
            if ( ! empty( $saved['test'] ) ) { $this->test_redirect( 'error', $detail ); }
            wp_die( esc_html( $detail ) );
        }

        $user_response = wp_remote_get( self::USER_URL, array(
            'timeout' => 20,
            'headers' => array( 'Authorization' => 'Bearer ' . $token_data['access_token'] ),
        ) );
        if ( is_wp_error( $user_response ) ) {
            if ( ! empty( $saved['test'] ) ) { $this->test_redirect( 'error', $user_response->get_error_message() ); }
            wp_die( esc_html( $user_response->get_error_message() ) );
        }
        $profile = json_decode( wp_remote_retrieve_body( $user_response ), true );
        if ( empty( $profile['email'] ) || empty( $profile['sub'] ) || empty( $profile['email_verified'] ) ) {
            if ( ! empty( $saved['test'] ) ) { $this->test_redirect( 'error', __( 'Google account email could not be verified.', 'ua-login' ) ); }
            wp_die( esc_html__( 'Google account email could not be verified.', 'ua-login' ) );
        }

        if ( ! empty( $saved['test'] ) ) {
            $this->test_redirect( 'success' );
        }

        $matched = get_users( array( 'meta_key' => 'ua_login_google_sub', 'meta_value' => sanitize_text_field( $profile['sub'] ), 'number' => 1, 'count_total' => false ) );
        $user = ! empty( $matched ) ? $matched[0] : get_user_by( 'email', sanitize_email( $profile['email'] ) );
        if ( ! $user ) {
            if ( '1' !== $settings['enable_registration'] ) {
                wp_die( esc_html__( 'Registration is disabled.', 'ua-login' ) );
            }
            $base = sanitize_user( current( explode( '@', $profile['email'] ) ), true ) ?: 'google_user';
            $username = $base;
            $i = 1;
            while ( username_exists( $username ) ) { $username = $base . $i++; }
            $user_id = wp_insert_user( array(
                'user_login'   => $username,
                'user_pass'    => wp_generate_password( 32, true, true ),
                'user_email'   => sanitize_email( $profile['email'] ),
                'display_name' => sanitize_text_field( $profile['name'] ?? $username ),
                'first_name'   => sanitize_text_field( $profile['given_name'] ?? '' ),
                'last_name'    => sanitize_text_field( $profile['family_name'] ?? '' ),
                'role'         => get_option( 'default_role', 'subscriber' ),
            ) );
            if ( is_wp_error( $user_id ) ) {
                wp_die( esc_html( $user_id->get_error_message() ) );
            }
            update_user_meta( $user_id, 'ua_login_google_sub', sanitize_text_field( $profile['sub'] ) );
            UA_Login_HivePress::user_registered( $user_id, array( 'email' => sanitize_email( $profile['email'] ), 'username' => $username ), true );
            $user = get_user_by( 'id', $user_id );
        } else {
            $saved_sub = get_user_meta( $user->ID, 'ua_login_google_sub', true );
            if ( $saved_sub && ! hash_equals( (string) $saved_sub, (string) $profile['sub'] ) ) {
                wp_die( esc_html__( 'This email is already linked to another Google account.', 'ua-login' ) );
            }
            if ( ! $saved_sub ) {
                update_user_meta( $user->ID, 'ua_login_google_sub', sanitize_text_field( $profile['sub'] ) );
            }
        }

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true, is_ssl() );
        UA_Login_HivePress::user_logged_in();
        do_action( 'wp_login', $user->user_login, $user );

        $pro_active = UA_Login::is_pro();
        $target = ! empty( $saved['redirect'] ) ? $saved['redirect'] : ( ( $pro_active && ! empty( $settings['login_redirect'] ) ) ? $settings['login_redirect'] : ( ! empty( $saved['context'] ) ? $saved['context'] : home_url( '/' ) ) );
        wp_safe_redirect( wp_validate_redirect( $target, home_url( '/' ) ) );
        exit;
    }
}
