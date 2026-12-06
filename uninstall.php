<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
delete_option( 'ua_login_settings' );
delete_site_transient( 'ua_login_github_release' );
delete_metadata( 'user', 0, 'ua_login_google_sub', '', true );
