<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Shortcode {
    public function __construct() {
        add_shortcode( 'ua_login', array( $this, 'render' ) );
    }

    public function render( $atts ) {
        $atts = shortcode_atts( array(
            'display'  => 'button',
            'redirect' => '',
            'text'     => '',
        ), $atts, 'ua_login' );

        if ( is_user_logged_in() ) {
            return UA_Login_Menu::user_box();
        }

        $display = in_array( $atts['display'], array( 'button', 'form' ), true ) ? $atts['display'] : 'button';
        $redirect = ! empty( $atts['redirect'] ) ? esc_url_raw( $atts['redirect'] ) : ( isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : '' );
        $context = $redirect ?: UA_Login::current_url();
        if ( 'form' === $display ) {
            ob_start();
            $inline = true;
            include UA_LOGIN_PATH . 'templates/forms.php';
            return ob_get_clean();
        }

        $settings = UA_Login::settings();
        $text = $atts['text'] ?: ( $settings['button_text'] ?: __( 'Login', 'ua-login' ) );
        $target = $redirect ?: UA_Login::current_url();
        $login_url = add_query_arg( 'redirect', rawurlencode( $target ), UA_Login_HivePress::login_page_url() );
        return '<a class="ua-login-open" href="' . esc_url( $login_url ) . '">' . esc_html( $text ) . '</a>';
    }
}
