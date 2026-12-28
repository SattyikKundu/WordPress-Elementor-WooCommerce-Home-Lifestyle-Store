<?php
/** Read-only checkout configuration verification for the local demonstration. */
if (!defined('WP_CLI') || !WP_CLI || !function_exists('WC')) { exit(1); }
if (wp_get_environment_type() !== 'local' || untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') { WP_CLI::error('Local demonstration site required.'); }
$f = json_decode(file_get_contents(__DIR__ . '/../../fixtures/woocommerce/checkout-settings.json'), true, 512, JSON_THROW_ON_ERROR);
$results = ['passed' => 0, 'failed' => 0];
// Pass counters explicitly because WP-CLI evaluates files in a local scope.
function hls_checkout_check(array &$results, $label, $actual, $expected) {
    if ($actual === $expected) { $results['passed']++; WP_CLI::log('[PASS] ' . $label); }
    else { $results['failed']++; WP_CLI::warning($label . ': expected ' . wp_json_encode($expected) . ', got ' . wp_json_encode($actual)); }
}
// Verify each configured page and its classic shortcode.
foreach ($f['pages'] as $role => $shortcode) {
    $id = wc_get_page_id($role);
    $page = $id > 0 ? get_post($id) : null;
    hls_checkout_check($results, $role . ' published shortcode page', $page && $page->post_status === 'publish' && has_shortcode($page->post_content, $shortcode), true);
    if ($role !== 'myaccount' && $page) { hls_checkout_check($results, $role . ' native block absent', has_block('woocommerce/' . $role, $page), false); }
}
$terms = get_post(wc_get_page_id('terms') > 0 ? wc_get_page_id('terms') : -1);
hls_checkout_check($results, 'Terms page published', $terms && $terms->post_status === 'publish', true);
$actual = [];
// Inspect effective gateway settings, including defaults for absent options.
foreach (WC()->payment_gateways()->payment_gateways() as $gateway) { $actual[$gateway->id] = $gateway->enabled; }
ksort($actual); $expected = $f['gateways']; ksort($expected);
hls_checkout_check($results, 'Gateway policy', $actual, $expected);
foreach ($f['cod'] as $key => $value) { hls_checkout_check($results, 'COD ' . $key, get_option('woocommerce_cod_settings', [])[$key] ?? null, $value); }
// Verify interception and fail-closed rejection without sending email.
$guard = has_filter('pre_wp_mail', 'hls_local_suppress_mail');
hls_checkout_check($results, 'Mail guard registered', $guard === PHP_INT_MAX && function_exists('hls_mail_local') && hls_mail_local(), true);
if ($guard !== false) { hls_checkout_check($results, 'Mail guard rejects empty recipient', hls_local_suppress_mail(null, []), false); }
WP_CLI::log('Passed: ' . $results['passed'] . '; Failed: ' . $results['failed']);
if ($results['failed'] || $results['passed'] !== 15) { WP_CLI::error('Checkout verification failed or incomplete.'); }
WP_CLI::success('Checkout configuration verified; browser and transport evidence are separate.');
