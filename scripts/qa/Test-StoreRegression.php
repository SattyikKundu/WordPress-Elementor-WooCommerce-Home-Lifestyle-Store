<?php
/** Read-only successor to the Branch 08 baseline; uses Branch 09 gateway policy. */
if (!defined('WP_CLI') || !WP_CLI || !function_exists('WC')) { exit(1); }
if (wp_get_environment_type() !== 'local' || untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') { WP_CLI::error('Local demonstration site required.'); }
$fixture = json_decode(file_get_contents(__DIR__ . '/../../fixtures/woocommerce/store-settings.json'), true, 512, JSON_THROW_ON_ERROR);
$checkout = json_decode(file_get_contents(__DIR__ . '/../../fixtures/woocommerce/checkout-settings.json'), true, 512, JSON_THROW_ON_ERROR);
$results = ['passed' => 0, 'failed' => 0];
// Explicit reference avoids the historical WP-CLI counter scope defect.
function hls_regression_check(array &$results, $label, $actual, $expected) {
    if ($actual === $expected) { $results['passed']++; WP_CLI::log('[PASS] ' . $label); }
    else { $results['failed']++; WP_CLI::warning($label . ': expected ' . wp_json_encode($expected) . ', got ' . wp_json_encode($actual)); }
}
foreach ($fixture['options'] as $key => $value) { hls_regression_check($results, $key, get_option($key), $value); }
// Match shipping zones by name rather than database ID.
$zones = WC_Shipping_Zones::get_zones();
hls_regression_check($results, 'Zone count', count($zones), count($fixture['zones']));
foreach ($fixture['zones'] as $expected) {
    $matches = array_values(array_filter($zones, function($zone) use ($expected) { return $zone['zone_name'] === $expected['name']; }));
    hls_regression_check($results, 'Zone ' . $expected['name'], count($matches), 1);
    if (count($matches) !== 1) { continue; }
    $zone = new WC_Shipping_Zone($matches[0]['zone_id']);
    hls_regression_check($results, $expected['name'] . ' priority', (int)$zone->get_zone_order(), $expected['order']);
    $locations = array_map(function($location) { return $location->type . ':' . $location->code; }, $zone->get_zone_locations());
    sort($locations); $wanted = $expected['locations']; sort($wanted);
    hls_regression_check($results, $expected['name'] . ' locations', $locations, $wanted);
    $methods = array_values($zone->get_shipping_methods(true));
    hls_regression_check($results, $expected['name'] . ' enabled method count', count($methods), count($expected['methods']));
    foreach ($expected['methods'] as $method_id => $settings) {
        $found = array_values(array_filter($methods, function($method) use ($method_id) { return $method->id === $method_id; }));
        hls_regression_check($results, $method_id . ' count', count($found), 1);
        if (count($found) !== 1) { continue; }
        foreach ($settings as $key => $value) { hls_regression_check($results, $expected['name'] . ' ' . $method_id . ' ' . $key, (string)$found[0]->get_option($key), $value); }
    }
}
hls_regression_check($results, 'Fallback enabled methods', count((new WC_Shipping_Zone(0))->get_shipping_methods(true)), 0);
// Verify standard tax configuration through WooCommerce APIs.
$rates = array_values(WC_Tax::get_rates_for_tax_class(''));
hls_regression_check($results, 'Standard tax rate count', count($rates), 1);
if (count($rates) === 1) {
    foreach ($fixture['tax'] as $key => $value) { hls_regression_check($results, 'Tax ' . $key, (string)$rates[0]->$key, $value); }
}
// Read coupon properties through WooCommerce CRUD.
foreach ($fixture['coupons'] as $code => $expected) {
    $coupon = new WC_Coupon($code);
    hls_regression_check($results, $code . ' published', $coupon->get_id() > 0 && get_post_status($coupon->get_id()) === 'publish', true);
    foreach ($expected as $key => $value) {
        $getter = 'get_' . $key;
        $actual = $coupon->$getter();
        if (is_float($value) || is_int($value)) { $actual = (float)$actual; $value = (float)$value; }
        hls_regression_check($results, $code . ' ' . $key, $actual, $value);
    }
    hls_regression_check($results, $code . ' no expiry', $coupon->get_date_expires(), null);
}
// Compare all effective gateways against the current checkout fixture.
$actual = [];
foreach (WC()->payment_gateways()->payment_gateways() as $gateway) { $actual[$gateway->id] = $gateway->enabled; }
$expected = $checkout['gateways']; ksort($actual); ksort($expected);
hls_regression_check($results, 'Gateway policy', $actual, $expected);
WP_CLI::log('Passed: ' . $results['passed'] . '; Failed: ' . $results['failed']);
if ($results['failed'] || !$results['passed']) { WP_CLI::error('Store regression failed or incomplete.'); }
WP_CLI::success('Store configuration verified. Browser acceptance is separate.');
