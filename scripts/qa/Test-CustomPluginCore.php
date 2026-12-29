<?php
// Read-only checks of module registration, option normalization and role boundaries.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { exit(1); }
$checks = [
    'Core loaded' => function_exists('HLS\Tools\modules'),
    'WooCommerce available' => class_exists('WooCommerce'),
    'Administrator capability' => get_role('administrator')->has_cap('manage_options'),
    'Shop manager denied settings' => !get_role('shop_manager')->has_cap('manage_options'),
    'Customer denied settings' => !get_role('customer')->has_cap('manage_options'),
    'Editor denied settings' => !get_role('editor')->has_cap('manage_options'),
    'Legacy contact override removed' => !function_exists('hls_demo_contact_capture'),
    'Central guard registered' => has_filter('pre_wp_mail', 'hls_local_suppress_mail') === PHP_INT_MAX,
];
if ($checks['Core loaded']) {
    $checks['Known module only'] = array_keys(HLS\Tools\modules()) === ['admin'];
    $checks['Default disabled'] = HLS\Tools\defaults() === ['admin'=>0];
    $checks['Valid input normalized'] = HLS\Tools\sanitize_modules(['admin'=>'1']) === ['admin'=>1];
    $checks['Invalid input preserves settings'] = HLS\Tools\sanitize_modules(['admin'=>'invalid']) === HLS\Tools\modules();
    $checks['Unknown module disabled'] = !HLS\Tools\enabled('unknown');
    $checks['Module hook matches setting'] = (has_action('admin_notices', 'HLS\Tools\Admin\status_notice') !== false) === HLS\Tools\enabled('admin');
}
// Accumulate failures locally so WP-CLI returns a nonzero status on any failure.
foreach ($checks as $label=>$passed) { WP_CLI::log(($passed ? 'PASS: ' : 'FAIL: ') . $label); }
if (in_array(false, $checks, true)) { WP_CLI::error('Core checks failed.'); }
WP_CLI::success('Core checks passed; browser authorization and dependency tests remain separate.');
