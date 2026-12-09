<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * HivePress integration: use UA Login for front-end authentication.
 */
class UA_Login_HivePress {
    public function __construct() {
        add_action( 'template_redirect', array( $this, 'redirect_hivepress_login_page' ), 1 );
        add_filter( 'hivepress/v1/templates/site_footer_block', array( $this, 'remove_hivepress_auth_modals' ), 999 );
        add_action( 'wp_footer', array( $this, 'render_login_link_bridge' ), 99 );
    }

    public static function login_page_url() {
        $page = get_page_by_path( 'login' );
        return $page ? get_permalink( $page ) : home_url( '/login/' );
    }

    /**
     * Fire the native HivePress registration lifecycle for accounts created by UA Login.
     * Google accounts are already email-verified by Google and are passed as verified.
     */
    public static function user_registered( $user_id, $values = array(), $google_verified = false ) {
        $user = get_user_by( 'id', absint( $user_id ) );
        if ( ! $user ) {
            return false;
        }

        if ( ! function_exists( 'hivepress' ) ) {
            if ( function_exists( 'wp_new_user_notification' ) ) {
                wp_new_user_notification( $user_id, null, 'user' );
            }
            return false;
        }

        $values = is_array( $values ) ? $values : array();
        if ( $google_verified ) {
            $values['id'] = $user_id;
        }

        do_action( 'hivepress/v1/models/user/register', $user_id, $values );

        // Google has already verified the address; password registrations follow HivePress verification settings.
        $requires_verification = ! $google_verified && (bool) get_option( 'hp_user_verify_email' );
        if ( $requires_verification && class_exists( 'HivePress\Emails\User_Email_Verify' ) ) {
            $email_key = md5( $user->user_email . time() . wp_rand() );
            update_user_meta( $user_id, 'hp_email_verify_key', $email_key );

            $verify_url = hivepress()->router->get_url(
                'user_email_verify_page',
                array(
                    'username'         => $user->user_login,
                    'email_verify_key' => $email_key,
                )
            );

            ( new \HivePress\Emails\User_Email_Verify(
                array(
                    'recipient' => $user->user_email,
                    'tokens'    => array(
                        'user'             => $user,
                        'user_name'        => $user->user_login,
                        'email_verify_url' => $verify_url,
                    ),
                )
            ) )->send();
        }

        return $requires_verification;
    }

    public static function user_logged_in() {
        if ( function_exists( 'hivepress' ) ) {
            do_action( 'hivepress/v1/models/user/login' );
        }
    }

    public function redirect_hivepress_login_page() {
        if ( is_user_logged_in() || ! function_exists( 'hivepress' ) || ! isset( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }

        $router = hivepress()->router;
        $hivepress_login = $router->get_url( 'user_login_page' );
        $expected_path = untrailingslashit( (string) wp_parse_url( $hivepress_login, PHP_URL_PATH ) );
        $request_path  = untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) );
        $home_path     = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

        if ( $home_path && ( $request_path === $home_path || 0 === strpos( $request_path, $home_path . '/' ) ) ) {
            $request_path = substr( $request_path, strlen( $home_path ) );
            $request_path = '/' . ltrim( $request_path, '/' );
        }
        if ( $home_path && ( $expected_path === $home_path || 0 === strpos( $expected_path, $home_path . '/' ) ) ) {
            $expected_path = substr( $expected_path, strlen( $home_path ) );
            $expected_path = '/' . ltrim( $expected_path, '/' );
        }

        if ( $request_path !== $expected_path ) {
            return;
        }

        $target = self::login_page_url();
        if ( method_exists( $router, 'get_redirect_url' ) ) {
            $return_url = $router->get_redirect_url();
            if ( is_string( $return_url ) && $return_url && wp_validate_redirect( $return_url, '' ) ) {
                $target = add_query_arg( 'redirect', rawurlencode( $return_url ), $target );
            }
        }

        wp_safe_redirect( $target, 302 );
        exit;
    }

    /**
     * Remove HivePress' own login/register modal definitions from the footer tree.
     */
    public function remove_hivepress_auth_modals( $template ) {
        if ( ! is_array( $template ) ) {
            return $template;
        }

        $remove = static function ( &$node ) use ( &$remove ) {
            if ( ! is_array( $node ) ) {
                return;
            }

            if ( isset( $node['blocks'] ) && is_array( $node['blocks'] ) ) {
                unset( $node['blocks']['user_login_modal'], $node['blocks']['user_register_modal'] );
                foreach ( $node['blocks'] as &$child ) {
                    $remove( $child );
                }
                unset( $child );
            }

            foreach ( $node as $key => &$value ) {
                if ( 'blocks' !== $key && is_array( $value ) ) {
                    $remove( $value );
                }
            }
            unset( $value );
        };

        $remove( $template );
        return $template;
    }

    /**
     * Route HivePress modal links to the single UA Login page.
     */
    public function render_login_link_bridge() {
        if ( is_user_logged_in() ) {
            return;
        }

        $login_url = self::login_page_url();
        ?>
        <script id="ua-login-hivepress-bridge">
        (function () {
            var loginUrl = <?php echo wp_json_encode( $login_url ); ?>;
            document.addEventListener('click', function (event) {
                var link = event.target && event.target.closest ? event.target.closest('a[href="#user_login_modal"],a[href="#user_register_modal"]') : null;
                if (!link) return;
                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) event.stopImmediatePropagation();
                var target = new URL(loginUrl, window.location.origin);
                target.searchParams.set('redirect', window.location.href);
                if (link.getAttribute('href') === '#user_register_modal') {
                    target.searchParams.set('ua_tab', 'register');
                }
                window.location.assign(target.toString());
            }, true);

            var activateRequestedTab = function () {
                var params = new URLSearchParams(window.location.search);
                var tab = params.get('ua_tab');
                if (!tab) return;
                var button = document.querySelector('.ua-login-tabs [data-tab="' + (tab === 'register' ? 'register' : 'login') + '"]');
                if (button) button.click();
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', activateRequestedTab);
            } else {
                activateRequestedTab();
            }
        }());
        </script>
        <?php
    }
}
