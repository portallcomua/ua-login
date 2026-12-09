<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$settings = UA_Login::settings();
$redirect = isset( $redirect ) ? (string) $redirect : '';
$context = isset( $context ) ? (string) $context : UA_Login::current_url();
?>
<div class="ua-login-panel <?php echo ! empty( $inline ) ? 'is-inline' : ''; ?>" data-context="<?php echo esc_attr( $context ); ?>"<?php echo $redirect ? ' data-redirect="' . esc_attr( $redirect ) . '"' : ''; ?>>
    <div class="ua-login-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account actions', 'ua-login' ); ?>">
        <button type="button" role="tab" aria-selected="true" aria-controls="ua-login-tab-login" id="ua-login-tab-button-login" class="is-active" data-tab="login"><?php esc_html_e( 'Login', 'ua-login' ); ?></button>
        <?php if ( '1' === $settings['enable_registration'] ) : ?><button type="button" role="tab" aria-selected="false" aria-controls="ua-login-tab-register" id="ua-login-tab-button-register" data-tab="register"><?php esc_html_e( 'Register', 'ua-login' ); ?></button><?php endif; ?>
        <button type="button" role="tab" aria-selected="false" aria-controls="ua-login-tab-lost" id="ua-login-tab-button-lost" data-tab="lost"><?php esc_html_e( 'Reset password', 'ua-login' ); ?></button>
    </div>

    <?php if ( '1' === $settings['enable_google'] && $settings['google_client_id'] && $settings['google_client_secret'] ) : ?>
        <a class="ua-login-google" href="<?php echo esc_url( UA_Login_Google::start_url( $redirect ) ); ?>"><span>G</span><?php esc_html_e( 'Continue with Google', 'ua-login' ); ?></a>
        <div class="ua-login-divider"><span><?php esc_html_e( 'or', 'ua-login' ); ?></span></div>
    <?php endif; ?>

    <form id="ua-login-tab-login" role="tabpanel" aria-labelledby="ua-login-tab-button-login" class="ua-login-form is-active" data-action="ua_login" data-tab-panel="login">
        <label><?php esc_html_e( 'Email or username', 'ua-login' ); ?><input type="text" name="login" autocomplete="username" required></label>
        <label><?php esc_html_e( 'Password', 'ua-login' ); ?><span class="ua-password-wrap"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="ua-toggle-password" aria-label="<?php esc_attr_e( 'Show password', 'ua-login' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></button></span></label>
        <label class="ua-check"><input type="checkbox" name="remember" value="1"> <?php esc_html_e( 'Remember me', 'ua-login' ); ?></label>
        <button class="ua-submit" type="submit"><?php esc_html_e( 'Login', 'ua-login' ); ?></button>
        <div class="ua-login-message" aria-live="polite"></div>
    </form>

    <?php if ( '1' === $settings['enable_registration'] ) : ?>
    <form id="ua-login-tab-register" role="tabpanel" aria-labelledby="ua-login-tab-button-register" class="ua-login-form" data-action="ua_register" data-tab-panel="register">
        <label><?php esc_html_e( 'Name', 'ua-login' ); ?><input type="text" name="name" autocomplete="name"></label>
        <label><?php esc_html_e( 'Email', 'ua-login' ); ?><input type="email" name="email" autocomplete="email" required></label>
        <label><?php esc_html_e( 'Password', 'ua-login' ); ?><span class="ua-password-wrap"><input type="password" name="password" minlength="8" autocomplete="new-password" required><button type="button" class="ua-toggle-password" aria-label="<?php esc_attr_e( 'Show password', 'ua-login' ); ?>">👁</button></span></label>
        <button class="ua-submit" type="submit"><?php esc_html_e( 'Create account', 'ua-login' ); ?></button>
        <div class="ua-login-message" aria-live="polite"></div>
    </form>
    <?php endif; ?>

    <form id="ua-login-tab-lost" role="tabpanel" aria-labelledby="ua-login-tab-button-lost" class="ua-login-form" data-action="ua_lost_password" data-tab-panel="lost">
        <label><?php esc_html_e( 'Email or username', 'ua-login' ); ?><input type="text" name="login" autocomplete="username" required></label>
        <button class="ua-submit" type="submit"><?php esc_html_e( 'Send reset link', 'ua-login' ); ?></button>
        <div class="ua-login-message" aria-live="polite"></div>
    </form>
</div>
