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
        $redirect = esc_url( $atts['redirect'] ?: UA_Login::current_url() );
        if ( 'form' === $display ) {
            ob_start();
            $inline = true;
            include UA_LOGIN_PATH . 'templates/forms.php';
            return ob_get_clean();
        }

        $settings = UA_Login::settings();
        $text = $atts['text'] ?: ( $settings['button_text'] ?: __( 'Login', 'ua-login' ) );
        return '<button type="button" class="ua-login-open" data-redirect="' . esc_attr( $redirect ) . '">' . esc_html( $text ) . '</button>';
    }
}
