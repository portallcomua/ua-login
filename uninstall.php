<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
delete_option( 'ua_login_settings' );
delete_site_transient( 'ua_login_github_release' );
delete_metadata( 'user', 0, 'ua_login_google_sub', '', true );
global $wpdb;
$transient_prefix = $wpdb->esc_like( '_transient_ua_login_google_' ) . '%';
$timeout_prefix   = $wpdb->esc_like( '_transient_timeout_ua_login_google_' ) . '%';
$wpdb->query( $wpdb->prepare(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
    $transient_prefix,
    $timeout_prefix
) );
