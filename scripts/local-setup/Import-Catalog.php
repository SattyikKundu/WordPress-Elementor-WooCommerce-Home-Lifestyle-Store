<?php
// WP-CLI only: create synthetic catalog using WooCommerce CRUD.
// Refuse execution outside WP-CLI and report each failed safety prerequisite.
if (!defined('WP_CLI') || !WP_CLI) { exit(1); }
WP_CLI::log('[START] Catalog importer');
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Expected local environment.'); }
// Normalize only a trailing slash; retain the exact local site restriction.
if (untrailingslashit(home_url()) !== 'http://home-lifestyle-store.test') { WP_CLI::error('Unexpected home URL: '.home_url()); }
if (!class_exists('WC_Product') || !function_exists('wc_create_attribute')) { WP_CLI::error('WooCommerce API unavailable.'); }
WP_CLI::log('[PASS] Local environment and WooCommerce API');
try {
    $fixture = __DIR__.'/../../fixtures/catalog/products.json';
    if (!is_readable($fixture)) { throw new RuntimeException('Fixture not readable: '.$fixture); }
    $data = json_decode(file_get_contents($fixture), true, 512, JSON_THROW_ON_ERROR);
} catch (Throwable $e) { WP_CLI::error($e->getMessage()); }
WP_CLI::log('[PASS] Fixture loaded');
// Refuse to overwrite existing products, including trashed products.
if (get_posts(['post_type'=>['product','product_variation'],'post_status'=>array_values(get_post_stati()),'numberposts'=>1,'fields'=>'ids'])) { WP_CLI::error('Catalog not empty; stop and inspect.'); }
try {
    $cats=[]; $attrs=[]; $terms=[];
    // Create or reuse categories and global attributes by slug.
    foreach ($data['categories'] as $c) {
        $t=get_term_by('slug',$c['slug'],'product_cat');
        $r=$t ? ['term_id'=>$t->term_id] : wp_insert_term($c['name'],'product_cat',['slug'=>$c['slug']]);
        if (is_wp_error($r)) { throw new RuntimeException($r->get_error_message()); }
        $cats[$c['slug']]=(int)$r['term_id'];
    }
    foreach ($data['attributes'] as $slug=>$values) {
        $id=wc_attribute_taxonomy_id_by_name($slug);
        if (!$id) { $id=wc_create_attribute(['name'=>ucfirst($slug),'slug'=>$slug,'type'=>'select','order_by'=>'menu_order']); }
        if (is_wp_error($id) || !$id) { throw new RuntimeException('Attribute creation failed: '.$slug); }
        $tax=wc_attribute_taxonomy_name($slug); $attrs[$slug]=(int)$id;
        // New taxonomies are normally registered on the next request; register for this CLI run.
        if (!taxonomy_exists($tax)) { register_taxonomy($tax,['product'],['hierarchical'=>true,'public'=>false]); }
        foreach ($values as $value) {
            $t=get_term_by('slug',sanitize_title($value),$tax);
            $r=$t ? ['term_id'=>$t->term_id] : wp_insert_term($value,$tax);
            if (is_wp_error($r)) { throw new RuntimeException($r->get_error_message()); }
            $terms[$slug][$value]=(int)$r['term_id'];
        }
    }
    // Set stock and pricing consistently; prohibit backorders for every purchasable SKU.
    function hls_catalog_inventory($p,$row) {
        $p->set_regular_price($row['price']);
        if (isset($row['sale'])) { $p->set_sale_price($row['sale']); }
        $p->set_price($row['sale'] ?? $row['price']);
        $p->set_manage_stock(true); $p->set_stock_quantity($row['stock']);
        $p->set_backorders('no'); $p->set_stock_status($row['stock']>0?'instock':'outofstock');
    }
    foreach ($data['products'] as $row) {
        $variable=$row['type']==='variable';
        $p=$variable?new WC_Product_Variable():new WC_Product_Simple();
        $p->set_name($row['name']); $p->set_sku($row['sku']); $p->set_status('publish');
        $p->set_category_ids([$cats[$row['category']]]);
        $p->set_description(esc_html($row['description']).' <p><a href="/shipping-policy/">Shipping policy</a> | <a href="/refund_returns/">Returns policy</a></p>');
        if ($variable) {
            $slug=$row['attribute']; $a=new WC_Product_Attribute(); $a->set_id($attrs[$slug]);
            $a->set_name(wc_attribute_taxonomy_name($slug)); $a->set_options(array_values($terms[$slug]));
            $a->set_visible(true); $a->set_variation(true); $p->set_attributes([$a]);
        } else { hls_catalog_inventory($p,$row); }
        $id=$p->save();
        // Each configured variation has its own price, SKU and stock.
        if ($variable) {
            foreach ($row['variations'] as $v) {
                $child=new WC_Product_Variation(); $child->set_parent_id($id); $child->set_status('publish');
                $child->set_sku($v['sku']); $child->set_attributes([wc_attribute_taxonomy_name($slug)=>sanitize_title($v['value'])]);
                hls_catalog_inventory($child,$v); $child->save();
            }
            WC_Product_Variable::sync($id);
        }
        WP_CLI::log('[PASS] Created '.$row['sku'].' ID '.$id);
    }
    WP_CLI::success('Catalog import completed.');
} catch (Throwable $e) { WP_CLI::error($e->getMessage().' — partial import possible; do not rerun.'); }
