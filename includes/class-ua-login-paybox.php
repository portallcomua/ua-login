<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * UA Project Manager Pay Box bridge.
 * Freemius credentials and payment handling remain in the central Pay Box.
 */
final class UA_Login_PayBox {
    const SERVICE_SLUG = 'ua-login';

    public function __construct() {
        add_action( 'init', array( $this, 'register_service' ), 20 );
        add_action( 'admin_notices', array( $this, 'admin_notice' ) );
    }

    public function register_service() {
        if ( class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
            \\UAPM\\PayBox\\UPB_Services::register(
                self::SERVICE_SLUG,
                'UA Login',
                array( 'description' => 'UA Login PRO — розширені можливості авторизації WordPress.', 'enabled' => 1 )
            );
        } elseif ( function_exists( '\\UAPM\\PayBox\\upb_register_service' ) ) {
            \\UAPM\\PayBox\\upb_register_service( self::SERVICE_SLUG, 'UA Login', array( 'description' => 'UA Login PRO', 'enabled' => 1 ) );
        }
    }

    public static function service_id() {
        if ( function_exists( '\\UAPM\\PayBox\\upb_service_id' ) ) {
            return absint( \\UAPM\\PayBox\\upb_service_id( self::SERVICE_SLUG ) );
        }
        if ( class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
            $service = \\UAPM\\PayBox\\UPB_Services::by_slug( self::SERVICE_SLUG );
            return $service ? absint( $service['id'] ) : 0;
        }
        return 0;
    }

    public static function is_pro() {
        $service_id = self::service_id();
        if ( ! $service_id || ! class_exists( '\\UAPM\\PayBox\\UPB_Premium' ) ) return false;
        $state = \\UAPM\\PayBox\\UPB_Premium::state( get_current_user_id(), $service_id );
        return ! empty( $state['state'] ) && in_array( $state['state'], array( 'active', 'expiring', 'unlimited' ), true );
    }

    public static function buy_button() {
        $service_id = self::service_id();
        if ( ! $service_id ) return '';
        if ( function_exists( '\\UAPM\\PayBox\\upb_buy_button' ) ) {
            return \\UAPM\\PayBox\\upb_buy_button( $service_id, 'Придбати UA Login PRO', 'ua-login-pro-button' );
        }
        return do_shortcode( '[upb_pay id="' . self::SERVICE_SLUG . '" button="Придбати UA Login PRO"]' );
    }

    public function admin_notice() {
        if ( ! is_admin() || empty( $_GET['page'] ) || 'ua-login' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) return;
        if ( ! class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
            echo '<div class="notice notice-info"><p>Для продажу та активації UA Login PRO встановіть або активуйте UA Project Manager із модулем Pay Box.</p></div>';
            return;
        }
        if ( self::is_pro() ) {
            echo '<div class="notice notice-success"><p>UA Login PRO активний для цього сайту.</p></div>';
        } else {
            $button = self::buy_button();
            echo '<div class="notice notice-info"><p><strong>UA Login PRO</strong> — керування оплатою та активацією через UA Project Manager / Pay Box. ' . ( $button ? $button : 'Послуга Pay Box очікує налаштування адміністратором.' ) . '</p></div>';
        }
    }
}
