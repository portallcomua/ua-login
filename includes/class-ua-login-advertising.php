<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Remote footer advertising supplied by UA Project Manager.
 * The central Project Manager remains the source of campaign and banner content.
 */
final class UA_Login_Advertising {
    const PROJECT_SLUG = 'ua-login';
    const CENTRAL_SITE = 'https://uaserver.pp.ua';

    public function __construct() {
        add_action( 'wp_footer', array( $this, 'render_footer' ), 30 );
        add_action( 'wp_head', array( $this, 'render_adsense' ), 5 );
    }

    private function endpoint( $path ) {
        $base = apply_filters( 'ua_login_project_manager_url', self::CENTRAL_SITE );
        return trailingslashit( esc_url_raw( $base ) ) . 'wp-json/uapm/v1/' . ltrim( $path, '/' );
    }

    private function remote_json( $path, $cache_key, $ttl ) {
        if ( $cache_key ) {
            $cached = get_transient( $cache_key );
            if ( is_array( $cached ) ) return $cached;
        }
        $response = wp_remote_get( $this->endpoint( $path ), array(
            'timeout' => 5,
            'redirection' => 2,
            'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Login/' . UA_LOGIN_VERSION ),
        ) );
        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) return array();
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $data ) ) return array();
        if ( $cache_key && $ttl > 0 ) set_transient( $cache_key, $data, $ttl );
        return $data;
    }

    public function render_adsense() {
        if ( is_admin() || ( class_exists( 'UA_Login_PayBox' ) && UA_Login_PayBox::is_pro() ) ) return;
        $config = $this->remote_json(
            'project-config/' . self::PROJECT_SLUG,
            'ua_login_pm_config',
            5 * MINUTE_IN_SECONDS
        );
        if ( empty( $config['adsense']['enabled'] ) || empty( $config['adsense']['publisher_id'] ) ) return;
        $publisher = sanitize_text_field( $config['adsense']['publisher_id'] );
        if ( ! preg_match( '/^ca-pub-[0-9]{6,30}$/', $publisher ) || ! apply_filters( 'ua_login_load_project_manager_adsense', true ) ) return;
        echo '<script async data-uapm-adsense="1" src="' . esc_url( 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode( $publisher ) ) . '" crossorigin="anonymous"></script>' . "\n";
    }

    public function render_footer() {
        if ( is_admin() || is_feed() || ( class_exists( 'UA_Login_PayBox' ) && UA_Login_PayBox::is_pro() ) ) return;
        $config = $this->remote_json(
            'project-config/' . self::PROJECT_SLUG,
            'ua_login_pm_config',
            5 * MINUTE_IN_SECONDS
        );
        $ad = $this->remote_json(
            'ad/' . self::PROJECT_SLUG,
            '',
            0
        );
        $ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( $ad['html'] ) : '';
        $banner = ! empty( $config['project_banner_html'] ) ? wp_kses_post( $config['project_banner_html'] ) : '';
        $all_projects = ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : '';
        if ( ! $ad_html && ! $banner && ! $all_projects ) return;
        echo '<div class="ua-login-project-manager-footer-ad" style="max-width:1100px;margin:24px auto 12px;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;box-sizing:border-box">';
        if ( $ad_html ) echo '<div class="ua-login-pm-ad">' . $ad_html . '</div>';
        if ( $banner ) echo '<div class="ua-login-pm-project-banner">' . $banner . '</div>';
        if ( $all_projects ) echo '<p style="margin:8px 0 0"><a href="' . $all_projects . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'All UAServer projects', 'ua-login' ) . '</a></p>';
        echo '</div>';
    }
}
