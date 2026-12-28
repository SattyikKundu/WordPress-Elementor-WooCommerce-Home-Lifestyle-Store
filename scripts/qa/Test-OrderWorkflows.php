<?php
// Read-only checks restricted to the local demonstration site.
if (!defined('WP_CLI') || !WP_CLI || !function_exists('WC')) { exit(1); }
if (wp_get_environment_type() !== 'local' || untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') { WP_CLI::error('Local demonstration site required.'); }
// Load the named version-controlled fixture; malformed JSON fails execution.
function hls10_fixture($name) {
    return json_decode(file_get_contents(__DIR__ . '/../../fixtures/woocommerce/' . $name . '.json'), true, 512, JSON_THROW_ON_ERROR);
}
// Count assertions explicitly to avoid WP-CLI evaluation scope issues.
function hls10_check(array &$counts, $label, $ok) {
    if ($ok) { $counts[0]++; WP_CLI::log('[PASS] ' . $label); }
    else { $counts[1]++; WP_CLI::warning('[FAIL] ' . $label); }
}
$counts = [0, 0];
// Compare currency values in cents to avoid floating-point representation differences.
function hls10_money($actual, $expected) { return (int)round((float)$actual * 100) === (int)round((float)$expected * 100); }
$fixture = hls10_fixture('order-workflows');
hls10_check($counts, 'HPOS enabled', \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled());
// Retrieve known parent orders individually; refunds are distinct CRUD objects.
foreach ($fixture['orders'] as $expected) {
    $o = wc_get_order($expected['id']);
    $label = 'Order ' . $expected['id'];
    hls10_check($counts, $label . ' exists', $o instanceof WC_Order);
    if (!($o instanceof WC_Order)) { continue; }
    $user = $expected['customer'] === null ? null : get_user_by('login', $expected['customer']);
    hls10_check($counts, $label . ' owner', $expected['customer'] === null ? $o->get_customer_id() === 0 : ($user && $o->get_customer_id() === $user->ID));
    hls10_check($counts, $label . ' status', $o->get_status() === $expected['status']);
    hls10_check($counts, $label . ' demo payment', $o->get_payment_method() === 'cod' && $o->get_transaction_id() === '');
    // Verify original financial totals and aggregate refund amount.
    foreach (['total'=>'get_total','refund'=>'get_total_refunded','tax'=>'get_total_tax','shipping'=>'get_shipping_total','discount'=>'get_discount_total'] as $key=>$getter) {
        hls10_check($counts, $label . ' ' . $key, hls10_money($o->$getter(), $expected[$key]));
    }
    $items = [];
    // Aggregate ordered quantities by SKU, including repeated line items.
    foreach ($o->get_items() as $item) {
        $p = $item->get_product();
        if (!$p) { hls10_check($counts, $label . ' product exists', false); continue; }
        $sku = $p->get_sku(); $items[$sku] = ($items[$sku] ?? 0) + $item->get_quantity();
    }
    $wanted = $expected['items']; ksort($items); ksort($wanted);
    hls10_check($counts, $label . ' items', $items === $wanted);
    $refunds = $o->get_refunds(); $sum = 0;
    // Inspect refund objects through refund-specific methods.
    foreach ($refunds as $refund) {
        hls10_check($counts, $label . ' refund parent', $refund->get_parent_id() === $o->get_id());
        $sum += (float)$refund->get_amount();
    }
    hls10_check($counts, $label . ' refund records', hls10_money($sum, $expected['refund']) && count($refunds) === ($expected['refund'] > 0 ? 1 : 0));
    $found = false;
    // Verify the recorded private lifecycle note without printing its contents.
    foreach (wc_get_order_notes(['order_id'=>$o->get_id(), 'type'=>'internal']) as $note) {
        if (strpos($note->content, $expected['note']) !== false) { $found = true; }
    }
    hls10_check($counts, $label . ' private note', $found);
}
// Verify final stock without altering the original catalog import fixture.
foreach ($fixture['stock'] as $sku=>$qty) {
    $p = wc_get_product(wc_get_product_id_by_sku($sku));
    hls10_check($counts, $sku . ' stock', $p && $p->get_stock_quantity() !== null && (int)$p->get_stock_quantity() === $qty);
}
WP_CLI::log('Passed: ' . $counts[0] . '; Failed: ' . $counts[1]);
// Reject any failed or empty verification run.
if ($counts[1] || !$counts[0]) { WP_CLI::error('Verification failed.'); }
WP_CLI::success('Verification passed. Browser evidence remains separate.');
