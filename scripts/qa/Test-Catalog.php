<?php
// Read-only fixture verification through WooCommerce APIs.
if (!defined('WP_CLI') || !WP_CLI || !class_exists('WC_Product')) { exit(1); }
// Restrict fixture verification to the local demonstration site.
if (wp_get_environment_type() !== 'local' || untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') {
    WP_CLI::error('Local demonstration site required.');
}
// Default to the original import baseline; explicitly select the Branch 09 snapshot.
$mode = $args[0] ?? 'initial';
if (!in_array($mode, ['initial', 'branch09'], true)) {
    WP_CLI::error('Expected mode: initial or branch09.');
}
// The snapshot records the four verified stock reductions from order 273.
// It is not a general-purpose inventory reconciliation algorithm.
$reductions = $mode === 'branch09' ? [
    'HLS-HD-002' => 1, 'HLS-WE-002' => 1,
    'HLS-ST-003' => 1, 'HLS-WE-003' => 1,
] : [];
WP_CLI::log('Catalog verification mode: ' . $mode);
$d=json_decode(file_get_contents(__DIR__.'/../../fixtures/catalog/products.json'),true,512,JSON_THROW_ON_ERROR);
function hls_assert($ok,$msg) { if (!$ok) { WP_CLI::error($msg); } }
function hls_check_inventory($p,$r,array $reductions) {
    // Compare against the selected baseline without changing the import fixture.
    $r['stock'] -= $reductions[$r['sku']] ?? 0;
    hls_assert($p && $p->get_manage_stock() && (int)$p->get_stock_quantity()===$r['stock'] && $p->get_backorders()==='no' && $p->get_stock_status()===($r['stock']>0?'instock':'outofstock'), 'Stock mismatch: '.$r['sku']);
    hls_assert((float)$p->get_regular_price()===(float)$r['price'] && (float)$p->get_price()===(float)($r['sale']??$r['price']), 'Price mismatch: '.$r['sku']);
}
// Verify every fixture product and its declared variations.
foreach ($d['products'] as $r) {
    $p=wc_get_product(wc_get_product_id_by_sku($r['sku']));
    hls_assert($p && $p->get_type()===$r['type'] && $p->get_status()==='publish' && has_term($r['category'],'product_cat',$p->get_id()), 'Product mismatch: '.$r['sku']);
    // Variable products require child-level inventory and attribute checks.
    if ($r['type']==='variable') {
        hls_assert(count($p->get_children())===count($r['variations']), 'Variation count mismatch');
        // Match each variation by SKU and its expected parent.
        foreach ($r['variations'] as $v) {
            $c=wc_get_product(wc_get_product_id_by_sku($v['sku']));
            hls_assert($c && $c->get_parent_id()===$p->get_id() && ($c->get_attributes()[wc_attribute_taxonomy_name($r['attribute'])]??'')===sanitize_title($v['value']), 'Variation mismatch: '.$v['sku']);
            hls_check_inventory($c,$v,$reductions);
        }
    } else { hls_check_inventory($p,$r,$reductions); }
    WP_CLI::log('[PASS] '.$r['sku'].' '.$p->get_name());
}
WP_CLI::success('All 16 fixture products and 8 variations verified.');
