<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Auth {
    public function __construct() {
        add_action( 'wp_ajax_nopriv_ua_login_nonce', array( $this, 'refresh_nonce' ) );
        add_action( 'wp_ajax_ua_login_nonce', array( $this, 'refresh_nonce' ) );
        foreach ( array( 'ua_login' => 'login', 'ua_register' => 'register', 'ua_lost_password' => 'lost_password' ) as $action => $method ) {
            add_action( 'wp_ajax_nopriv_' . $action, array( $this, $method ) );
            add_action( 'wp_ajax_' . $action, array( $this, $method ) );
        }
    }

    public function refresh_nonce() {
        nocache_headers();
        wp_send_json_success( array( 'nonce' => wp_create_nonce( 'ua_login_nonce' ) ) );
    }

    private function verify_request() {
        if ( is_user_logged_in() ) {
            wp_send_json_success( array( 'message' => __( 'You are already logged in.', 'ua-login' ), 'redirect' => $this->redirect_url() ) );
        }
        if ( ! check_ajax_referer( 'ua_login_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed. Refresh the page and try again.', 'ua-login' ), 'refresh_nonce' => true ), 403 );
        }
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $key = 'ua_login_rl_' . md5( $ip . '|' . sanitize_key( $_POST['action'] ?? '' ) );
        $attempts = (int) get_transient( $key );
        if ( $attempts >= 20 ) {
            wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'ua-login' ) ), 429 );
        }
        set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
    }

    private function redirect_url( $fallback = '' ) {
        $settings = UA_Login::settings();
        $pro_active = UA_Login::is_pro();
        $requested = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';
        $context = isset( $_POST['context'] ) ? esc_url_raw( wp_unslash( $_POST['context'] ) ) : '';
        $url = $requested ?: ( $pro_active ? $settings['login_redirect'] : '' );
        if ( ! $url ) {
            $url = $fallback ?: ( $context ?: home_url( '/' ) );
        }
        return wp_validate_redirect( $url, home_url( '/' ) );
    }

    public function login() {
        $this->verify_request();
        $login    = sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) );
        $password = (string) wp_unslash( $_POST['password'] ?? '' );
        $remember = ! empty( $_POST['remember'] );

        if ( '' === $login || '' === $password ) {
            wp_send_json_error( array( 'message' => __( 'Enter your email/username and password.', 'ua-login' ) ), 400 );
        }

        $user = wp_signon( array(
            'user_login'    => $login,
            'user_password' => $password,
            'remember'      => $remember,
        ), is_ssl() );

        if ( is_wp_error( $user ) ) {
            do_action( 'wp_login_failed', $login, $user );
            wp_send_json_error( array( 'message' => wp_strip_all_tags( $user->get_error_message() ) ), 401 );
        }

        UA_Login_HivePress::user_logged_in();

        wp_send_json_success( array(
            'message'  => __( 'Login successful.', 'ua-login' ),
            'redirect' => $this->redirect_url(),
        ) );
    }

    public function register() {
        $this->verify_request();
        $settings = UA_Login::settings();
        if ( '1' !== $settings['enable_registration'] ) {
            wp_send_json_error( array( 'message' => __( 'Registration is disabled.', 'ua-login' ) ), 403 );
        }

        $email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $password = (string) wp_unslash( $_POST['password'] ?? '' );
        $name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );

        if ( ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'ua-login' ) ), 400 );
        }
        $password_length = function_exists( 'mb_strlen' ) ? mb_strlen( $password, 'UTF-8' ) : preg_match_all( '/./us', $password, $password_chars );
        if ( false === $password_length || $password_length < 8 ) {
            wp_send_json_error( array( 'message' => __( 'Password must contain at least 8 characters.', 'ua-login' ) ), 400 );
        }
        if ( email_exists( $email ) ) {
            wp_send_json_success( array(
                'message'  => __( 'If an account exists, you can sign in; otherwise your registration is complete.', 'ua-login' ),
                'redirect' => $this->redirect_url(),
            ) );
        }

        $base = sanitize_user( current( explode( '@', $email ) ), true ) ?: 'user';
        $username = $base;
        $suffix = 1;
        while ( username_exists( $username ) ) {
            $username = $base . $suffix;
            $suffix++;
        }

        $user_id = wp_create_user( $username, $password, $email );
        if ( is_wp_error( $user_id ) ) {
            wp_send_json_error( array( 'message' => wp_strip_all_tags( $user_id->get_error_message() ) ), 400 );
        }

        if ( $name ) {
            wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'first_name' => $name ) );
        }

        $requires_verification = UA_Login_HivePress::user_registered( $user_id, array(
            'email'    => $email,
            'username' => $username,
            'password' => $password,
        ), false );

        if ( ! $requires_verification ) {
            wp_set_current_user( $user_id );
            wp_set_auth_cookie( $user_id, true, is_ssl() );
            UA_Login_HivePress::user_logged_in();
            $created_user = get_user_by( 'id', $user_id );
            if ( $created_user instanceof WP_User ) {
                do_action( 'wp_login', $username, $created_user );
            }
        }

        wp_send_json_success( array(
            'message'  => $requires_verification ? __( 'Please check your email to activate your account.', 'ua-login' ) : __( 'If an account exists, you can sign in; otherwise your registration is complete.', 'ua-login' ),
            'redirect' => $requires_verification ? '' : $this->redirect_url(),
        ) );
    }

    public function lost_password() {
        $this->verify_request();
        $login = sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) );
        if ( '' === $login ) {
            wp_send_json_error( array( 'message' => __( 'Enter your email or username.', 'ua-login' ) ), 400 );
        }

        $_POST['user_login'] = $login;
        $result = retrieve_password();
        // Return the same public response for known and unknown accounts.
        wp_send_json_success( array( 'message' => __( 'If the account exists, password reset instructions have been sent to its email address.', 'ua-login' ) ) );
    }
}
