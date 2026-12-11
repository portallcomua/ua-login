<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * HivePress integration: use UA Login as the only front-end authentication UI.
 */
class UA_Login_HivePress {
    public function __construct() {
        add_action( 'template_redirect', array( $this, 'redirect_hivepress_auth_pages' ), 1 );
        add_filter( 'hivepress/v1/templates/site_footer_block', array( $this, 'remove_hivepress_auth_modals' ), 999 );
        add_action( 'wp_head', array( $this, 'hide_hivepress_auth_ui' ), 99 );
        add_action( 'wp_footer', array( $this, 'render_login_link_bridge' ), 99 );
    }

    public static function login_page_url() {
        $page = get_page_by_path( 'login' );
        return $page ? get_permalink( $page ) : home_url( '/login/' );
    }

    private function auth_route_urls() {
        $urls = array();
        if ( ! function_exists( 'hivepress' ) ) {
            return $urls;
        }

        $router = hivepress()->router;
        foreach ( array( 'user_login_page', 'user_register_page' ) as $route ) {
            $url = $router->get_url( $route );
            if ( is_string( $url ) && $url ) {
                $urls[ $route ] = $url;
            }
        }
        return $urls;
    }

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

        $requires_verification = ! $google_verified && (bool) get_option( 'hp_user_verify_email' );
        if ( $requires_verification && class_exists( 'HivePress\\Emails\\User_Email_Verify' ) ) {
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

    public function redirect_hivepress_auth_pages() {
        if ( is_user_logged_in() || ! function_exists( 'hivepress' ) || ! isset( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }

        $request_path = untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) );
        $home_path    = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
        if ( $home_path && ( $request_path === $home_path || 0 === strpos( $request_path, $home_path . '/' ) ) ) {
            $request_path = substr( $request_path, strlen( $home_path ) );
            $request_path = '/' . ltrim( $request_path, '/' );
        }

        foreach ( $this->auth_route_urls() as $route => $url ) {
            $route_path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
            if ( $home_path && ( $route_path === $home_path || 0 === strpos( $route_path, $home_path . '/' ) ) ) {
                $route_path = substr( $route_path, strlen( $home_path ) );
                $route_path = '/' . ltrim( $route_path, '/' );
            }
            if ( $request_path !== $route_path ) {
                continue;
            }

            $target = self::login_page_url();
            if ( 'user_register_page' === $route ) {
                $target = add_query_arg( 'ua_tab', 'register', $target );
            } elseif ( method_exists( hivepress()->router, 'get_redirect_url' ) ) {
                $return_url = hivepress()->router->get_redirect_url();
                if ( is_string( $return_url ) && $return_url && wp_validate_redirect( $return_url, '' ) ) {
                    $target = add_query_arg( 'redirect', $return_url, $target );
                }
            }

            wp_safe_redirect( $target, 302 );
            exit;
        }
    }

    /**
     * Remove HivePress' own authentication modal definitions from its footer tree.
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
                foreach ( array_keys( $node['blocks'] ) as $key ) {
                    if ( preg_match( '/user_(login|register)_modal/', (string) $key ) ) {
                        unset( $node['blocks'][ $key ] );
                    }
                }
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
     * Hide any remaining HivePress auth forms/modals, including those injected by themes.
     */
    public function hide_hivepress_auth_ui() {
        if ( is_user_logged_in() ) {
            $settings = UA_Login::settings();
            if ( '1' !== $settings['auto_menu'] || empty( $settings['menu_locations'] ) ) {
                return;
            }
            echo '<style id="ua-login-hide-hivepress-account-menu">
            .hp-menu__item--user-account { display:none !important; }
            </style>';
            return;
        }
        echo '<style id="ua-login-hide-hivepress-auth">
        .hp-modal--user-login,.hp-modal--user-register,
        .hp-form--user-login,.hp-form--user-register,
        .hp-link--user-login,.hp-link--user-register,
        .hp-menu__item--user-login,.hp-menu__item--user-register,
        #user_login_modal,#user_register_modal,
        [id*="user_login_modal"],[id*="user_register_modal"],
        .hp-page--user-login,.hp-page--user-register,
        a[href*="user-login"],a[href*="user-register"],
        a[href*="user_login"],a[href*="user_register"],
        a[href="#user_login_modal"],a[href="#user_register_modal"] { display:none !important; }
        </style>';
    }

    /**
     * Route HivePress authentication links to UA Login and open the requested tab.
     */
    public function render_login_link_bridge() {
        if ( is_user_logged_in() ) {
            return;
        }

        $login_url = self::login_page_url();
        $routes    = $this->auth_route_urls();
        $route_paths = array();
        foreach ( $routes as $url ) {
            $route_paths[] = wp_parse_url( $url, PHP_URL_PATH );
        }
        ?>
        <script id="ua-login-hivepress-bridge">
        (function () {
            var loginUrl = <?php echo wp_json_encode( $login_url ); ?>;
            var hivePressPaths = <?php echo wp_json_encode( array_values( $route_paths ) ); ?>;
            var normalizePath = function (path) { return (path || '/').replace(/\/$/, '') || '/'; };

            // Replace HivePress authentication links in the header with UA Login;
            // remove duplicate HivePress authentication entries from the footer.
            var replaceHivePressAuthLinks = function () {
                document.querySelectorAll('a[href]').forEach(function (link) {
                    var href = link.getAttribute('href') || '';
                    var isRegister = href === '#user_register_modal';
                    var isAuthLink = isRegister || href === '#user_login_modal';
                    try {
                        var parsed = new URL(href, window.location.origin);
                        var path = normalizePath(parsed.pathname);
                        if (hivePressPaths.some(function (item) {
                            return normalizePath(new URL(item, window.location.origin).pathname) === path;
                        })) {
                            isAuthLink = true;
                            isRegister = /register/i.test(path);
                        }
                    } catch (e) {}
                    if (!isAuthLink) return;

                    var menuItem = link.closest('li, .hp-menu__item, .menu-item');
                    if (link.closest('footer, .site-footer, .hp-footer')) {
                        if (menuItem) menuItem.remove(); else link.remove();
                        return;
                    }

                    // Only convert navigation links, not incidental links inside content.
                    if (!link.closest('header, nav, .hp-menu, .menu')) return;
                    var targetUrl = new URL(loginUrl, window.location.origin);
                    targetUrl.searchParams.set('redirect', window.location.href);
                    if (isRegister) targetUrl.searchParams.set('ua_tab', 'register');
                    link.href = targetUrl.toString();
                    link.className = 'ua-login-menu-link';
                    link.removeAttribute('data-modal');
                    link.removeAttribute('data-toggle');
                    var label = (link.textContent || '').trim() || 'Login';
                    var icon = document.createElement('span');
                    icon.className = 'ua-login-menu-icon';
                    icon.setAttribute('aria-hidden', 'true');
                    var text = document.createElement('span');
                    text.textContent = label;
                    link.textContent = '';
                    link.appendChild(icon);
                    link.appendChild(text);
                    if (menuItem) {
                        menuItem.classList.remove('hp-menu__item--user-login', 'hp-menu__item--user-register');
                        menuItem.classList.add('ua-login-menu-item');
                    }
                });
            };
            replaceHivePressAuthLinks();
            if (window.MutationObserver) {
                var menuObserver = new MutationObserver(replaceHivePressAuthLinks);
                menuObserver.observe(document.documentElement, { childList: true, subtree: true });
            }

            document.addEventListener('click', function (event) {
                var link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
                if (!link) return;
                var href = link.getAttribute('href') || '';
                var isRegister = href === '#user_register_modal';
                var isLogin = href === '#user_login_modal';

                if (!isRegister && !isLogin) {
                    try {
                        var clickedUrl = new URL(href, window.location.origin);
                        var clickedPath = normalizePath(clickedUrl.pathname);
                        if (hivePressPaths.some(function (path) { return normalizePath(path) === clickedPath; })) {
                            isRegister = /register/i.test(clickedPath);
                            isLogin = !isRegister;
                        }
                    } catch (e) {}
                }

                if (!isRegister && !isLogin) return;
                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) event.stopImmediatePropagation();

                var target = new URL(loginUrl, window.location.origin);
                target.searchParams.set('redirect', window.location.href);
                if (isRegister) target.searchParams.set('ua_tab', 'register');
                window.location.assign(target.toString());
            }, true);

            var activateRequestedTab = function () {
                var params = new URLSearchParams(window.location.search);
                if (params.get('ua_tab') !== 'register') return;
                var button = document.querySelector('.ua-login-tabs [data-tab="register"]');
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
