<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Auth {
    public function __construct() {
        add_action( 'wp_ajax_nopriv_ua_login', array( $this, 'login' ) );
        add_action( 'wp_ajax_nopriv_ua_register', array( $this, 'register' ) );
        add_action( 'wp_ajax_nopriv_ua_lost_password', array( $this, 'lost_password' ) );
    }

    private function verify_request() {
        if ( ! check_ajax_referer( 'ua_login_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed. Refresh the page and try again.', 'ua-login' ) ), 403 );
        }
    }

    private function redirect_url( $fallback = '' ) {
        $settings = UA_Login::settings();
        $requested = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : '';
        $url = $requested ?: $settings['login_redirect'];
        if ( ! $url ) {
            $url = $fallback ?: home_url( '/' );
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
            wp_send_json_error( array( 'message' => wp_strip_all_tags( $user->get_error_message() ) ), 401 );
        }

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
        if ( strlen( $password ) < 8 ) {
            wp_send_json_error( array( 'message' => __( 'Password must contain at least 8 characters.', 'ua-login' ) ), 400 );
        }
        if ( email_exists( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'An account with this email already exists.', 'ua-login' ) ), 409 );
        }

        $base = sanitize_user( current( explode( '@', $email ) ), true );
        $username = $base ?: 'user';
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

        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );
        do_action( 'wp_login', $username, get_user_by( 'id', $user_id ) );

        wp_send_json_success( array(
            'message'  => __( 'Registration completed.', 'ua-login' ),
            'redirect' => $this->redirect_url(),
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
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => wp_strip_all_tags( $result->get_error_message() ) ), 400 );
        }

        wp_send_json_success( array( 'message' => __( 'Password reset instructions have been sent to your email.', 'ua-login' ) ) );
    }
}
