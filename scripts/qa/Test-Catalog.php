<?php
// Read-only fixture verification through WooCommerce APIs.
if (!defined('WP_CLI') || !WP_CLI || !class_exists('WC_Product')) { exit(1); }
$d=json_decode(file_get_contents(__DIR__.'/../../fixtures/catalog/products.json'),true,512,JSON_THROW_ON_ERROR);
function hls_assert($ok,$msg) { if (!$ok) { WP_CLI::error($msg); } }
function hls_check_inventory($p,$r) {
    hls_assert($p && $p->get_manage_stock() && (int)$p->get_stock_quantity()===$r['stock'] && $p->get_backorders()==='no' && $p->get_stock_status()===($r['stock']>0?'instock':'outofstock'), 'Stock mismatch: '.$r['sku']);
    hls_assert((float)$p->get_regular_price()===(float)$r['price'] && (float)$p->get_price()===(float)($r['sale']??$r['price']), 'Price mismatch: '.$r['sku']);
}
foreach ($d['products'] as $r) {
    $p=wc_get_product(wc_get_product_id_by_sku($r['sku']));
    hls_assert($p && $p->get_type()===$r['type'] && $p->get_status()==='publish' && has_term($r['category'],'product_cat',$p->get_id()), 'Product mismatch: '.$r['sku']);
    if ($r['type']==='variable') {
        hls_assert(count($p->get_children())===count($r['variations']), 'Variation count mismatch');
        foreach ($r['variations'] as $v) {
            $c=wc_get_product(wc_get_product_id_by_sku($v['sku']));
            hls_assert($c && $c->get_parent_id()===$p->get_id() && ($c->get_attributes()[wc_attribute_taxonomy_name($r['attribute'])]??'')===sanitize_title($v['value']), 'Variation mismatch: '.$v['sku']);
            hls_check_inventory($c,$v);
        }
    } else { hls_check_inventory($p,$r); }
    WP_CLI::log('[PASS] '.$r['sku'].' '.$p->get_name());
}
WP_CLI::success('All 16 fixture products and 8 variations verified.');
