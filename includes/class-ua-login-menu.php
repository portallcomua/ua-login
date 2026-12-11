<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Menu {
    public function __construct() {
        add_filter( 'wp_nav_menu_items', array( $this, 'inject' ), 20, 2 );
    }

    public function inject( $items, $args ) {
        $settings = UA_Login::settings();
        if ( '1' !== $settings['auto_menu'] ) {
            return $items;
        }

        $selected = (array) $settings['menu_locations'];
        if ( empty( $selected ) || empty( $args->theme_location ) || ! in_array( $args->theme_location, $selected, true ) ) {
            return $items;
        }

        if ( is_user_logged_in() ) {
            $user    = wp_get_current_user();
            $label   = $user->display_name ?: __( 'Account', 'ua-login' );
            $profile = function_exists( 'wc_get_account_endpoint_url' ) && class_exists( 'WooCommerce' )
                ? wc_get_page_permalink( 'myaccount' )
                : get_edit_profile_url( $user->ID );
            $logout_target = UA_Login::is_pro() ? $settings['logout_redirect'] : '';
            $logout  = wp_logout_url( $logout_target ?: home_url( '/' ) );

            $items .= '<li class="menu-item menu-item-has-children ua-login-menu-account">';
            $items .= '<a href="' . esc_url( $profile ) . '" class="ua-login-account-link" aria-haspopup="true" aria-expanded="false"><span class="ua-login-avatar" aria-hidden="true">' . esc_html( self::initial( $label ) ) . '</span><span>' . esc_html( $label ) . '</span><span class="ua-login-caret" aria-hidden="true"></span></a>';
            $items .= '<ul class="sub-menu ua-login-submenu">';
            $items .= '<li class="menu-item"><a href="' . esc_url( $profile ) . '">' . esc_html__( 'Profile', 'ua-login' ) . '</a></li>';
            $items .= '<li class="menu-item"><a href="' . esc_url( $logout ) . '">' . esc_html__( 'Logout', 'ua-login' ) . '</a></li>';
            $items .= '</ul></li>';
        } else {
            $label = $settings['button_text'] ?: __( 'Login', 'ua-login' );
            $login_url = add_query_arg( 'redirect', rawurlencode( UA_Login::current_url() ), UA_Login_HivePress::login_page_url() );
            $items .= '<li class="menu-item ua-login-menu-item"><a href="' . esc_url( $login_url ) . '" class="ua-login-menu-link"><span class="ua-login-menu-icon" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span></a></li>';
        }

        return $items;
    }

    private static function initial( $label ) {
        if ( function_exists( 'mb_substr' ) ) {
            return mb_strtoupper( mb_substr( trim( $label ), 0, 1 ) );
        }
        return strtoupper( substr( trim( $label ), 0, 1 ) );
    }

    public static function user_box() {
        $user = wp_get_current_user();
        $settings = UA_Login::settings();
        $profile = function_exists( 'wc_get_account_endpoint_url' ) && class_exists( 'WooCommerce' )
            ? wc_get_page_permalink( 'myaccount' )
            : get_edit_profile_url( $user->ID );
        return '<div class="ua-login-userbox"><span class="ua-login-avatar" aria-hidden="true">' . esc_html( self::initial( $user->display_name ) ) . '</span><strong>' . esc_html( $user->display_name ) . '</strong><a href="' . esc_url( $profile ) . '">' . esc_html__( 'Profile', 'ua-login' ) . '</a><a href="' . esc_url( wp_logout_url( ( UA_Login::is_pro() ? $settings['logout_redirect'] : '' ) ?: UA_Login::current_url() ) ) . '">' . esc_html__( 'Logout', 'ua-login' ) . '</a></div>';
    }
}
