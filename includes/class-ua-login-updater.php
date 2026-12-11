<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Updater {
    private $api_url;

    public function __construct() {
        $this->api_url = 'https://api.github.com/repos/' . UA_LOGIN_GITHUB_REPO . '/releases/latest';
        add_filter( 'update_plugins_github.com', array( $this, 'github_update' ), 10, 4 );
        add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check' ) );
        add_filter( 'plugins_api', array( $this, 'info' ), 20, 3 );
        add_filter( 'upgrader_source_selection', array( $this, 'normalize_folder' ), 10, 4 );
        add_action( 'upgrader_process_complete', array( $this, 'clear_cache' ), 10, 2 );
    }

    private function release() {
        $cached = get_site_transient( 'ua_login_github_release' );
        if ( is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
            return $cached;
        }

        $response = wp_remote_get( $this->api_url, array(
            'timeout' => 12,
            'redirection' => 3,
            'headers' => array(
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'UA-Login/' . UA_LOGIN_VERSION . '; ' . home_url( '/' ),
            ),
        ) );

        $data = false;
        if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
            $decoded = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( is_array( $decoded ) && ! empty( $decoded['tag_name'] ) && empty( $decoded['draft'] ) && empty( $decoded['prerelease'] ) ) {
                $data = $decoded;
            }
        }

        // Shared hosting may hit GitHub API rate limits. Fall back to the public
        // latest-release page so WordPress can still discover the published tag.
        if ( ! is_array( $data ) ) {
            $page = wp_remote_get( 'https://github.com/' . UA_LOGIN_GITHUB_REPO . '/releases/latest', array(
                'timeout' => 12,
                'redirection' => 5,
                'headers' => array(
                    'Accept' => 'text/html',
                    'User-Agent' => 'UA-Login-Updater/' . UA_LOGIN_VERSION,
                ),
            ) );

            if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
                $body = (string) wp_remote_retrieve_body( $page );
                if ( preg_match( '~/' . preg_quote( UA_LOGIN_GITHUB_REPO, '~' ) . '/releases/tag/([^"?#/<>]+)~i', $body, $match ) ) {
                    $tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
                    $version = ltrim( $tag, 'vV' );
                    if ( preg_match( '/^\d+(?:\.\d+){1,3}(?:[-+][0-9A-Za-z.-]+)?$/', $version ) ) {
                        $data = array(
                            'tag_name' => $tag,
                            'html_url' => 'https://github.com/' . UA_LOGIN_GITHUB_REPO . '/releases/tag/' . rawurlencode( $tag ),
                            'zipball_url' => 'https://github.com/' . UA_LOGIN_GITHUB_REPO . '/archive/refs/tags/' . rawurlencode( $tag ) . '.zip',
                            'assets' => array(
                                array(
                                    'name' => 'ua-login-' . $version . '.zip',
                                    'browser_download_url' => 'https://github.com/' . UA_LOGIN_GITHUB_REPO . '/releases/download/' . rawurlencode( $tag ) . '/ua-login-' . $version . '.zip',
                                ),
                            ),
                            'body' => '',
                        );
                    }
                }
            }
        }

        if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
            set_site_transient( 'ua_login_github_release', 'error', 5 * MINUTE_IN_SECONDS );
            return false;
        }

        set_site_transient( 'ua_login_github_release', $data, 15 * MINUTE_IN_SECONDS );
        return $data;
    }

    private function package_url( $release ) {
        if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
            foreach ( $release['assets'] as $asset ) {
                if ( ! empty( $asset['browser_download_url'] ) && preg_match( '/^ua-login-[0-9.]+\.zip$/i', $asset['name'] ?? '' ) ) {
                    return esc_url_raw( $asset['browser_download_url'] );
                }
            }
        }
        return ! empty( $release['zipball_url'] ) ? esc_url_raw( $release['zipball_url'] ) : '';
    }


    /**
     * Native WordPress Update URI handler for GitHub-hosted releases.
     * Plugins declaring Update URI do not rely on the legacy WordPress.org flow.
     */
    public function github_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
        if ( UA_LOGIN_BASENAME !== $plugin_file ) {
            return $update;
        }

        $update_uri = isset( $plugin_data['UpdateURI'] ) ? (string) $plugin_data['UpdateURI'] : '';
        $host = strtolower( (string) wp_parse_url( $update_uri, PHP_URL_HOST ) );
        $path = trim( (string) wp_parse_url( $update_uri, PHP_URL_PATH ), '/' );
        if ( 'github.com' !== $host || 'portallcomua/ua-login' !== strtolower( $path ) ) {
            return $update;
        }

        $release = $this->release();
        if ( ! is_array( $release ) || empty( $release['tag_name'] ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) ) {
            return $update;
        }

        $version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
        $local_version = ! empty( $plugin_data['Version'] ) ? sanitize_text_field( $plugin_data['Version'] ) : UA_LOGIN_VERSION;
        $package = $this->package_url( $release );

        if ( ! preg_match( '/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version ) || ! $package ) {
            return $update;
        }

        if ( ! version_compare( $version, $local_version, '>' ) ) {
            return false;
        }

        return (object) array(
            'id'          => 'https://github.com/portallcomua/ua-login',
            'slug'        => 'ua-login',
            'plugin'      => UA_LOGIN_BASENAME,
            'version'     => $version,
            'new_version' => $version,
            'url'         => ! empty( $release['html_url'] ) ? esc_url_raw( $release['html_url'] ) : 'https://github.com/portallcomua/ua-login/releases/latest',
            'package'     => $package,
            'tested'      => '',
            'requires'    => '6.0',
            'requires_php'=> '7.4',
            'icons'       => array(),
            'banners'     => array(),
        );
    }

    public function check( $transient ) {
        if ( ! is_object( $transient ) || empty( $transient->checked ) || ! is_array( $transient->checked ) || ! isset( $transient->checked[ UA_LOGIN_BASENAME ] ) ) {
            return $transient;
        }
        $release = $this->release();
        if ( ! $release ) {
            return $transient;
        }
        $version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
        $package = $this->package_url( $release );
        if ( ! $package ) return $transient;
        if ( version_compare( $version, UA_LOGIN_VERSION, '>' ) ) {
            $transient->response[ UA_LOGIN_BASENAME ] = (object) array(
                'slug'        => 'ua-login',
                'plugin'      => UA_LOGIN_BASENAME,
                'new_version' => $version,
                'url'         => 'https://github.com/' . UA_LOGIN_GITHUB_REPO,
                'package'     => $package,
                'icons'       => array(),
                'banners'     => array(),
                'tested'      => '',
                'requires_php'=> '7.4',
            );
        } else {
            if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
                $transient->no_update = array();
            }
            $transient->no_update[ UA_LOGIN_BASENAME ] = (object) array(
                'slug' => 'ua-login',
                'plugin' => UA_LOGIN_BASENAME,
                'new_version' => $version,
                'url' => 'https://github.com/' . UA_LOGIN_GITHUB_REPO,
                'package' => $package,
            );
        }
        return $transient;
    }

    public function clear_cache( $upgrader, $options ) {
        if ( empty( $options['action'] ) || 'update' !== $options['action'] || empty( $options['type'] ) || 'plugin' !== $options['type'] ) {
            return;
        }
        $plugins = isset( $options['plugins'] ) && is_array( $options['plugins'] ) ? $options['plugins'] : array();
        if ( ! in_array( UA_LOGIN_BASENAME, $plugins, true ) ) {
            return;
        }
        delete_site_transient( 'ua_login_github_release' );
        delete_site_transient( 'update_plugins' );
    }

    public function info( $result, $action, $args ) {
        if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-login' !== $args->slug ) {
            return $result;
        }
        $release = $this->release();
        if ( ! $release ) {
            return $result;
        }
        return (object) array(
            'name'          => 'UA Login',
            'slug'          => 'ua-login',
            'version'       => ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ),
            'author'        => '<a href="https://uaserver.pp.ua/">UAServer</a>',
            'homepage'      => 'https://github.com/' . UA_LOGIN_GITHUB_REPO,
            'requires'      => '6.0',
            'requires_php'  => '7.4',
            'download_link' => $this->package_url( $release ),
            'sections'      => array(
                'description' => esc_html__( 'Modern login, registration, password recovery and native Google OAuth for WordPress.', 'ua-login' ),
                'changelog'   => wp_kses_post( wpautop( make_clickable( (string) ( $release['body'] ?? '' ) ) ) ),
            ),
        );
    }

    public function normalize_folder( $source, $remote_source, $upgrader, $hook_extra ) {
        if ( empty( $hook_extra['plugin'] ) || UA_LOGIN_BASENAME !== $hook_extra['plugin'] ) {
            return $source;
        }
        $expected = trailingslashit( $remote_source ) . 'ua-login';
        if ( untrailingslashit( $source ) === untrailingslashit( $expected ) ) {
            return $source;
        }
        global $wp_filesystem;
        if ( ! $wp_filesystem ) {
            return $source;
        }
        if ( $wp_filesystem->exists( $expected ) ) {
            $wp_filesystem->delete( $expected, true );
        }
        if ( $wp_filesystem->move( $source, $expected, true ) ) {
            return trailingslashit( $expected );
        }
        return $source;
    }
}
