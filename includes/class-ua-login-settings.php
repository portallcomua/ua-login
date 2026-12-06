<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Settings {
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'menu' ), 20 );
        add_action( 'admin_init', array( $this, 'register' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
    }

    private function menu_icon() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="b" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#38a3ff"/><stop offset="1" stop-color="#0057b8"/></linearGradient><linearGradient id="y" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#ffe66b"/><stop offset="1" stop-color="#ffd500"/></linearGradient><filter id="s"><feDropShadow dx="1.5" dy="2" stdDeviation="1" flood-opacity=".35"/></filter></defs><g filter="url(#s)"><path fill="url(#b)" d="M4 6h11v31c0 9 3 13 9 13s9-4 9-13V6h11v32c0 16-8 24-20 24S4 54 4 38z"/><path fill="url(#y)" d="M33 35V6h13l14 56H49l-2-10H36l-2 10H23l10-27zm5 7h7l-4-19z"/></g></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode( $svg );
    }

    public function menu() {
        global $admin_page_hooks;
        if ( empty( $admin_page_hooks['uaserver-plugins'] ) ) {
            add_menu_page(
                __( 'UAServer Plugins', 'ua-login' ),
                __( 'UAServer Plugins', 'ua-login' ),
                'manage_options',
                'uaserver-plugins',
                array( $this, 'dashboard' ),
                $this->menu_icon(),
                58
            );
        }
        add_submenu_page( 'uaserver-plugins', __( 'UA Login Settings', 'ua-login' ), __( 'UA Login', 'ua-login' ), 'manage_options', 'ua-login', array( $this, 'page' ) );
    }

    public function assets( $hook ) {
        if ( false === strpos( $hook, 'ua-login' ) && false === strpos( $hook, 'uaserver-plugins' ) ) return;
        wp_register_style( 'ua-login-admin', false, array(), UA_LOGIN_VERSION );
        wp_enqueue_style( 'ua-login-admin' );
        wp_add_inline_style( 'ua-login-admin', '.ua-admin-shell{max-width:1100px}.ua-admin-hero{display:flex;justify-content:space-between;align-items:center;gap:20px;margin:20px 0;padding:24px 28px;border:1px solid #dcdcde;border-radius:16px;background:#fff}.ua-admin-hero h1{margin:0 0 6px}.ua-admin-badge{padding:7px 11px;border-radius:999px;background:#e7f5ed;color:#116329;font-weight:600}.ua-tabs{display:flex;gap:6px;margin:0 0 18px;border-bottom:1px solid #dcdcde}.ua-tabs a{padding:11px 16px;text-decoration:none;font-weight:600;border-bottom:3px solid transparent}.ua-tabs a.is-active{color:#135e96;border-bottom-color:#2271b1}.ua-admin-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}.ua-admin-card{background:#fff;border:1px solid #dcdcde;border-radius:14px;padding:22px}.ua-admin-card h2{margin-top:0}.ua-admin-card.is-wide{grid-column:1/-1}.ua-code-row,.ua-admin-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.ua-code-row code{padding:10px 12px;border-radius:8px;background:#f6f7f7;word-break:break-all}.ua-admin-card .regular-text{width:100%;max-width:620px}.ua-menu-list label{display:block;margin:8px 0}.ua-output-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.ua-output{border:1px solid #dcdcde;border-radius:12px;padding:16px;background:#fafafa}.ua-color-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.ua-color-row label{display:grid;gap:7px;font-weight:600}.ua-color-row input[type=color]{width:100%;height:44px;padding:3px}.ua-range{display:grid;grid-template-columns:1fr 90px;gap:12px;align-items:center}@media(max-width:782px){.ua-admin-grid,.ua-output-grid,.ua-color-row{grid-template-columns:1fr}.ua-admin-card.is-wide{grid-column:auto}.ua-admin-hero{align-items:flex-start;flex-direction:column}}' );
    }

    public function dashboard() {
        echo '<div class="wrap ua-admin-shell"><div class="ua-admin-hero"><div><h1>' . esc_html__( 'UAServer Plugins Dashboard', 'ua-login' ) . '</h1><p>' . esc_html__( 'Installed UAServer plugins will appear in this section.', 'ua-login' ) . '</p></div><span class="ua-admin-badge">UAServer</span></div><div class="ua-admin-card"><h2>UA Login</h2><p>' . esc_html__( 'Open plugin settings from the submenu.', 'ua-login' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=ua-login' ) ) . '">' . esc_html__( 'Settings', 'ua-login' ) . '</a></p></div></div>';
    }

    public function register() { register_setting( 'ua_login_group', 'ua_login_settings', array( $this, 'sanitize' ) ); }

    public function sanitize( $input ) {
        $input = is_array( $input ) ? wp_unslash( $input ) : array();
        $out = UA_Login::settings();
        $tab = sanitize_key( $input['_tab'] ?? 'general' );

        // Preserve values from every other tab when options.php saves one tab.
        if ( 'general' === $tab ) {
            $out['enable_registration'] = ! empty( $input['enable_registration'] ) ? '1' : '0';
            $out['login_redirect'] = esc_url_raw( $input['login_redirect'] ?? '' );
            $out['logout_redirect'] = esc_url_raw( $input['logout_redirect'] ?? '' );
        } elseif ( 'google' === $tab ) {
            $out['enable_google'] = ! empty( $input['enable_google'] ) ? '1' : '0';
            $out['google_client_id'] = sanitize_text_field( $input['google_client_id'] ?? '' );
            $out['google_client_secret'] = sanitize_text_field( $input['google_client_secret'] ?? '' );
        } elseif ( 'design' === $tab ) {
            $out['auto_menu'] = ! empty( $input['auto_menu'] ) ? '1' : '0';
            $out['floating_button'] = ! empty( $input['floating_button'] ) ? '1' : '0';
            $out['menu_locations'] = isset( $input['menu_locations'] ) ? array_map( 'sanitize_key', (array) $input['menu_locations'] ) : array();
            $out['button_text'] = sanitize_text_field( $input['button_text'] ?? '' );
            $out['floating_position'] = in_array( $input['floating_position'] ?? 'right', array( 'left', 'right' ), true ) ? $input['floating_position'] : 'right';
            foreach ( array( 'primary_color' => '#2563eb', 'text_color' => '#172033', 'surface_color' => '#ffffff' ) as $key => $default ) {
                $out[ $key ] = sanitize_hex_color( $input[ $key ] ?? '' ) ?: $default;
            }
            $out['border_radius'] = min( 40, max( 0, absint( $input['border_radius'] ?? 16 ) ) );
            $out['form_width'] = min( 720, max( 320, absint( $input['form_width'] ?? 440 ) ) );
        }
        return $out;
    }

    public function page() {
        $s = UA_Login::settings(); $locations = get_registered_nav_menus();
        $tab = sanitize_key( $_GET['tab'] ?? 'general' ); if ( ! in_array( $tab, array('general','google','design','help'), true ) ) $tab='general';
        $base = admin_url( 'admin.php?page=ua-login' );
        $test_url = wp_nonce_url( admin_url( 'admin-post.php?action=ua_google_test' ), 'ua_google_test' );
        $status = sanitize_key( $_GET['ua_google_test'] ?? '' ); $message = sanitize_text_field( wp_unslash( $_GET['message'] ?? '' ) );
        ?>
        <div class="wrap ua-admin-shell">
            <?php if ( ! UA_Login::is_pro() ) : ?>
                <div class="notice notice-info"><p><strong>UA Login PRO:</strong> <?php esc_html_e( 'Custom redirects, floating login button and advanced form design are PRO features. Basic login, registration, Google OAuth, menu, widget and shortcode remain available in Free.', 'ua-login' ); ?> <?php if ( class_exists( 'UA_Login_PayBox' ) ) { echo wp_kses_post( UA_Login_PayBox::buy_button() ); } ?></p></div>
            <?php endif; ?>
            <div class="ua-admin-hero"><div><h1><?php esc_html_e( 'UA Login Settings', 'ua-login' ); ?></h1><p><?php esc_html_e( 'The interface language is selected automatically: Ukrainian for a Ukrainian site, English for all other site languages.', 'ua-login' ); ?></p></div><span class="ua-admin-badge"><?php echo esc_html( sprintf( '%s %s', __( 'Version', 'ua-login' ), UA_LOGIN_VERSION ) ); ?></span></div>
            <nav class="ua-tabs">
                <?php foreach ( array('general'=>__('General','ua-login'),'google'=>__('Google OAuth','ua-login'),'design'=>__('Design','ua-login'),'help'=>__('Output and help','ua-login')) as $key=>$label ) : ?><a class="<?php echo $tab===$key?'is-active':''; ?>" href="<?php echo esc_url( add_query_arg('tab',$key,$base) ); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?>
            </nav>
            <?php if ( 'success' === $status ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Google OAuth test completed successfully.', 'ua-login' ); ?></p></div><?php endif; ?>
            <?php if ( 'error' === $status ) : ?><div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Google OAuth test failed.', 'ua-login' ); ?> <?php echo esc_html( $message ); ?></p></div><?php endif; ?>
            <form method="post" action="options.php"><?php settings_fields( 'ua_login_group' ); ?><input type="hidden" name="ua_login_settings[_tab]" value="<?php echo esc_attr( $tab ); ?>">
            <?php if ( 'general' === $tab ) : ?><div class="ua-admin-grid">
                <section class="ua-admin-card"><h2><?php esc_html_e('General','ua-login'); ?></h2><p><label><input type="checkbox" name="ua_login_settings[enable_registration]" value="1" <?php checked($s['enable_registration'],'1'); ?>> <?php esc_html_e('Allow new user registration','ua-login'); ?></label></p><p><label><strong><?php esc_html_e('After login','ua-login'); ?></strong></label><br><input class="regular-text" type="url" name="ua_login_settings[login_redirect]" value="<?php echo esc_attr($s['login_redirect']); ?>"></p><p><label><strong><?php esc_html_e('After logout','ua-login'); ?></strong></label><br><input class="regular-text" type="url" name="ua_login_settings[logout_redirect]" value="<?php echo esc_attr($s['logout_redirect']); ?>"></p></section>
                <section class="ua-admin-card"><h2><?php esc_html_e('Compatibility','ua-login'); ?></h2><p>WordPress, WooCommerce, Elementor, Bricks, Gutenberg.</p><p><?php esc_html_e('GitHub updates','ua-login'); ?>: <code><?php echo esc_html(UA_LOGIN_GITHUB_REPO); ?></code></p></section></div>
            <?php elseif ( 'google' === $tab ) : ?><section class="ua-admin-card"><h2><?php esc_html_e('Google OAuth','ua-login'); ?></h2><p><label><input type="checkbox" name="ua_login_settings[enable_google]" value="1" <?php checked($s['enable_google'],'1'); ?>> <?php esc_html_e('Enable Google OAuth','ua-login'); ?></label></p><p><label><strong>Client ID</strong></label><br><input class="regular-text" type="text" name="ua_login_settings[google_client_id]" value="<?php echo esc_attr($s['google_client_id']); ?>"></p><p><label><strong>Client Secret</strong></label><br><input class="regular-text" type="password" name="ua_login_settings[google_client_secret]" value="<?php echo esc_attr($s['google_client_secret']); ?>"></p><p><strong><?php esc_html_e('Authorized redirect URI','ua-login'); ?></strong></p><div class="ua-code-row"><code id="ua-callback-url"><?php echo esc_html(UA_Login_Google::callback_url()); ?></code><button type="button" class="button" id="ua-copy-callback"><?php esc_html_e('Copy','ua-login'); ?></button></div><p class="description"><?php esc_html_e('Add this exact URL to your Google OAuth web application.','ua-login'); ?></p><p><a class="button button-secondary" href="<?php echo esc_url($test_url); ?>"><?php esc_html_e('Test Google OAuth','ua-login'); ?></a></p></section>
            <?php elseif ( 'design' === $tab ) : ?><div class="ua-admin-grid"><section class="ua-admin-card is-wide"><h2><?php esc_html_e('Output methods','ua-login'); ?></h2><div class="ua-output-grid"><div class="ua-output"><h3><?php esc_html_e('Site menu','ua-login'); ?></h3><label><input type="checkbox" name="ua_login_settings[auto_menu]" value="1" <?php checked($s['auto_menu'],'1'); ?>> <?php esc_html_e('Add login/account item to selected menus','ua-login'); ?></label><div class="ua-menu-list"><?php foreach($locations as $key=>$label): ?><label><input type="checkbox" name="ua_login_settings[menu_locations][]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key,(array)$s['menu_locations'],true)); ?>> <?php echo esc_html($label); ?></label><?php endforeach; ?></div></div><div class="ua-output"><h3><?php esc_html_e('Floating popup button','ua-login'); ?></h3><label><input type="checkbox" name="ua_login_settings[floating_button]" value="1" <?php checked($s['floating_button'],'1'); ?>> <?php esc_html_e('Show floating login button','ua-login'); ?></label><p><select name="ua_login_settings[floating_position]"><option value="right" <?php selected($s['floating_position'],'right'); ?>><?php esc_html_e('Bottom right','ua-login'); ?></option><option value="left" <?php selected($s['floating_position'],'left'); ?>><?php esc_html_e('Bottom left','ua-login'); ?></option></select></p></div><div class="ua-output"><h3><?php esc_html_e('Widget','ua-login'); ?></h3><p><?php esc_html_e('Add the UA Login widget in Appearance → Widgets or in the site editor.','ua-login'); ?></p></div><div class="ua-output"><h3><?php esc_html_e('Shortcode','ua-login'); ?></h3><p><code>[ua_login]</code></p><p><code>[ua_login display="form"]</code></p></div></div></section><section class="ua-admin-card is-wide"><h2><?php esc_html_e('Appearance','ua-login'); ?></h2><p><label><strong><?php esc_html_e('Button text','ua-login'); ?></strong></label><br><input class="regular-text" type="text" name="ua_login_settings[button_text]" value="<?php echo esc_attr($s['button_text']); ?>"></p><div class="ua-color-row"><label><?php esc_html_e('Primary color','ua-login'); ?><input type="color" name="ua_login_settings[primary_color]" value="<?php echo esc_attr($s['primary_color']); ?>"></label><label><?php esc_html_e('Text color','ua-login'); ?><input type="color" name="ua_login_settings[text_color]" value="<?php echo esc_attr($s['text_color']); ?>"></label><label><?php esc_html_e('Form background','ua-login'); ?><input type="color" name="ua_login_settings[surface_color]" value="<?php echo esc_attr($s['surface_color']); ?>"></label></div><p class="ua-range"><label><?php esc_html_e('Corner radius','ua-login'); ?></label><input type="number" min="0" max="40" name="ua_login_settings[border_radius]" value="<?php echo esc_attr($s['border_radius']); ?>"></p><p class="ua-range"><label><?php esc_html_e('Form width','ua-login'); ?></label><input type="number" min="320" max="720" name="ua_login_settings[form_width]" value="<?php echo esc_attr($s['form_width']); ?>"></p></section></div>
            <?php else : ?><section class="ua-admin-card"><h2><?php esc_html_e('Output and help','ua-login'); ?></h2><p><code>[ua_login]</code> — <?php esc_html_e('button','ua-login'); ?></p><p><code>[ua_login display="form"]</code> — <?php esc_html_e('inline form','ua-login'); ?></p><p><?php esc_html_e('The widget is available in WordPress widgets and compatible page builders.','ua-login'); ?></p></section><?php endif; ?>
            <?php submit_button(__('Save changes','ua-login')); ?></form>
            <script>var c=document.getElementById('ua-copy-callback');if(c)c.addEventListener('click',function(){var b=this,t=document.getElementById('ua-callback-url').innerText;var done=function(){b.textContent=<?php echo wp_json_encode(__('Copied','ua-login')); ?>;};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(done);return;}var a=document.createElement('textarea');a.value=t;a.style.position='fixed';a.style.opacity='0';document.body.appendChild(a);a.select();try{document.execCommand('copy');done();}finally{a.remove();}});</script>
        </div><?php
    }
}
