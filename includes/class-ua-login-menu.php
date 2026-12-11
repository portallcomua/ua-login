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

        if ( is_user_logged_in() && function_exists( 'hivepress' ) ) {
            return $items;
        }

        if ( is_user_logged_in() ) {
            $user    = wp_get_current_user();
            $label   = $user->display_name ?: __( 'Account', 'ua-login' );
            $profile = self::profile_url( $user->ID );
            $listings = self::hivepress_url( 'listings_edit_page' );
            $logout_target = UA_Login::is_pro() ? $settings['logout_redirect'] : '';
            $logout  = wp_logout_url( $logout_target ?: home_url( '/' ) );

            $items .= '<li class="menu-item menu-item-has-children ua-login-menu-account">';
            $items .= '<a href="' . esc_url( $profile ) . '" class="ua-login-account-link" aria-haspopup="true" aria-expanded="false"><span class="ua-login-avatar" aria-hidden="true">' . esc_html( self::initial( $label ) ) . '</span><span>' . esc_html( $label ) . '</span><span class="ua-login-caret" aria-hidden="true"></span></a>';
            $items .= '<ul class="sub-menu ua-login-submenu">';
            $items .= '<li class="menu-item"><a href="' . esc_url( $profile ) . '">' . esc_html__( 'Account', 'ua-login' ) . '</a></li>';
            if ( $listings ) {
                $items .= '<li class="menu-item"><a href="' . esc_url( $listings ) . '">' . esc_html__( 'My listings', 'ua-login' ) . '</a></li>';
            }
            $items .= '<li class="menu-item"><a href="' . esc_url( $logout ) . '">' . esc_html__( 'Logout', 'ua-login' ) . '</a></li>';
            $items .= '</ul></li>';
        } else {
            $label = $settings['button_text'] ?: __( 'Login', 'ua-login' );
            $login_url = add_query_arg( 'redirect', rawurlencode( UA_Login::current_url() ), UA_Login_HivePress::login_page_url() );
            $items .= '<li class="menu-item ua-login-menu-item"><a href="' . esc_url( $login_url ) . '" class="ua-login-menu-link"><span class="ua-login-menu-icon" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span></a></li>';
        }

        return $items;
    }

    private static function profile_url( $user_id ) {
        $account_url = self::hivepress_url( 'user_account_page' );
        if ( $account_url ) {
            return $account_url;
        }

        if ( function_exists( 'wc_get_account_endpoint_url' ) && class_exists( 'WooCommerce' ) ) {
            return wc_get_page_permalink( 'myaccount' );
        }

        return get_edit_profile_url( $user_id );
    }

    private static function hivepress_url( $route ) {
        if ( ! function_exists( 'hivepress' ) ) {
            return '';
        }

        $plugin = hivepress();
        if ( ! is_object( $plugin ) || ! isset( $plugin->router ) || ! is_object( $plugin->router ) || ! method_exists( $plugin->router, 'get_url' ) ) {
            return '';
        }

        $url = $plugin->router->get_url( $route );
        return is_string( $url ) ? $url : '';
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
        $profile = self::profile_url( $user->ID );
        $listings = self::hivepress_url( 'listings_edit_page' );
        $logout = wp_logout_url( ( UA_Login::is_pro() ? $settings['logout_redirect'] : '' ) ?: UA_Login::current_url() );
        $output = '<div class="ua-login-userbox"><span class="ua-login-avatar" aria-hidden="true">' . esc_html( self::initial( $user->display_name ) ) . '</span><strong>' . esc_html( $user->display_name ) . '</strong><a href="' . esc_url( $profile ) . '">' . esc_html__( 'Account', 'ua-login' ) . '</a>';
        if ( $listings ) {
            $output .= '<a href="' . esc_url( $listings ) . '">' . esc_html__( 'My listings', 'ua-login' ) . '</a>';
        }
        return $output . '<a href="' . esc_url( $logout ) . '">' . esc_html__( 'Logout', 'ua-login' ) . '</a></div>';
    }
}
