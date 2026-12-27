<?php
/** Verify the local demonstration configuration without changing database state. */
if (!defined('WP_CLI') || !WP_CLI || !function_exists('WC')) { exit(1); }
if (wp_get_environment_type() !== 'local' || untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') { WP_CLI::error('Local demonstration site required.'); }
$fixture = json_decode(file_get_contents(__DIR__ . '/../../fixtures/woocommerce/store-settings.json'), true, 512, JSON_THROW_ON_ERROR);
$failures = 0;
// Report each assertion independently so configuration drift is easy to locate.
function hls_settings_check($label, $actual, $expected) {
    global $failures;
    if ($actual === $expected) { WP_CLI::log('[PASS] ' . $label); }
    else { $failures++; WP_CLI::warning($label . ': expected ' . wp_json_encode($expected) . ', got ' . wp_json_encode($actual)); }
}
foreach ($fixture['options'] as $key => $value) { hls_settings_check($key, get_option($key), $value); }
// Match zones by name rather than installation-specific database IDs.
$zones = WC_Shipping_Zones::get_zones();
hls_settings_check('Zone count', count($zones), count($fixture['zones']));
foreach ($fixture['zones'] as $expected) {
    $matches = array_values(array_filter($zones, function($zone) use ($expected) { return $zone['zone_name'] === $expected['name']; }));
    if (count($matches) !== 1) { hls_settings_check('Zone ' . $expected['name'], count($matches), 1); continue; }
    $zone = new WC_Shipping_Zone($matches[0]['zone_id']);
    hls_settings_check($expected['name'] . ' priority', (int)$zone->get_zone_order(), $expected['order']);
    $locations = array_map(function($location) { return $location->type . ':' . $location->code; }, $zone->get_zone_locations());
    sort($locations); $wanted = $expected['locations']; sort($wanted);
    hls_settings_check($expected['name'] . ' locations', $locations, $wanted);
    $methods = array_values($zone->get_shipping_methods(true));
    hls_settings_check($expected['name'] . ' enabled method count', count($methods), count($expected['methods']));
    foreach ($expected['methods'] as $method_id => $settings) {
        $found = array_values(array_filter($methods, function($method) use ($method_id) { return $method->id === $method_id; }));
        if (count($found) !== 1) { hls_settings_check($method_id . ' count', count($found), 1); continue; }
        foreach ($settings as $key => $value) { hls_settings_check($expected['name'] . ' ' . $method_id . ' ' . $key, (string)$found[0]->get_option($key), $value); }
    }
}
hls_settings_check('Fallback enabled methods', count((new WC_Shipping_Zone(0))->get_shipping_methods(true)), 0);
// Verify the standard tax fixture using WooCommerce's tax API.
$rates = array_values(WC_Tax::get_rates_for_tax_class(''));
hls_settings_check('Standard tax rate count', count($rates), 1);
if (count($rates) === 1) {
    foreach ($fixture['tax'] as $key => $value) { hls_settings_check('Tax ' . $key, (string)$rates[0]->$key, $value); }
}
// Read coupons via WooCommerce CRUD, independent of post IDs.
foreach ($fixture['coupons'] as $code => $expected) {
    $coupon = new WC_Coupon($code);
    hls_settings_check($code . ' published', $coupon->get_id() > 0 && get_post_status($coupon->get_id()) === 'publish', true);
    foreach ($expected as $key => $value) {
        $getter = 'get_' . $key;
        $actual = $coupon->$getter();
        if (is_float($value) || is_int($value)) { $actual = (float)$actual; $value = (float)$value; }
        hls_settings_check($code . ' ' . $key, $actual, $value);
    }
}
// No payment gateway should be enabled at this milestone.
foreach (WC()->payment_gateways()->payment_gateways() as $gateway) { hls_settings_check('Gateway ' . $gateway->id . ' disabled', $gateway->enabled, 'no'); }
if ($failures) { WP_CLI::error($failures . ' configuration checks failed.'); }
WP_CLI::success('Store configuration verified. Browser acceptance is separate.');
