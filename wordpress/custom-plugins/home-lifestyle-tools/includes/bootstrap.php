<?php
namespace HLS\Tools;
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/dependencies.php';
require_once __DIR__ . '/../modules/admin/bootstrap.php';
// Initialize only our own option; activation never changes commerce records.
function activate(): void {
    add_option(OPTION, defaults());
}
// Register administration even when commerce dependencies are unavailable.
function boot(): void {
    add_action('admin_menu', __NAMESPACE__ . '\register_menu');
    add_action('admin_init', __NAMESPACE__ . '\register_settings');
    add_action('admin_notices', __NAMESPACE__ . '\dependency_notice');
    // Future product and checkout modules register here only when ready and enabled.
    if (commerce_ready() && enabled('admin')) {
        Admin\boot();
    }
}
