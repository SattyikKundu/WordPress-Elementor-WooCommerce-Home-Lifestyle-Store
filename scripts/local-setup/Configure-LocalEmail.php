<?php
// Explicit local-only configuration; preserve unrelated WooCommerce email options.
if (!defined('WP_CLI') || !WP_CLI || !function_exists('WC') || !function_exists('hls_mail_local') || !hls_mail_local()) { exit(1); }
$f = json_decode(file_get_contents(__DIR__.'/../../fixtures/woocommerce/email-settings.json'), true, 512, JSON_THROW_ON_ERROR);
// Direct local option updates avoid sending an administrator change confirmation.
foreach (['admin_email','woocommerce_email_from_name','woocommerce_email_from_address'] as $key) {
    update_option($key, $f[$key]);
    if (get_option($key) !== $f[$key]) { WP_CLI::error('Option verification failed: '.$key); }
}
// Set only the recipient field; preserve enabled state, templates and subject settings.
foreach ($f['admin_notifications'] as $id) {
    $key = 'woocommerce_'.$id.'_settings';
    $settings = get_option($key, []);
    $settings['recipient'] = $f['admin_email'];
    update_option($key, $settings);
    if ((get_option($key)['recipient'] ?? '') !== $f['admin_email']) { WP_CLI::error('Recipient update failed: '.$id); }
}
WP_CLI::success('Synthetic local sender and administrative recipients configured.');
