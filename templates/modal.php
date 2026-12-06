<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="ua-login-modal" id="ua-login-modal" hidden>
    <div class="ua-login-backdrop" data-ua-close></div>
    <div class="ua-login-dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Account', 'ua-login' ); ?>">
        <button type="button" class="ua-login-close" data-ua-close aria-label="<?php esc_attr_e( 'Close', 'ua-login' ); ?>">×</button>
        <?php $inline = false; $redirect = UA_Login::current_url(); include UA_LOGIN_PATH . 'templates/forms.php'; ?>
    </div>
</div>
