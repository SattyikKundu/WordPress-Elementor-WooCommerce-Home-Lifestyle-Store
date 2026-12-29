<?php
namespace HLS\Tools\Admin;
if (!defined('ABSPATH')) { exit; }
// A small reversible status module demonstrates the registration boundary.
function boot(): void { add_action('admin_notices', __NAMESPACE__ . '\status_notice'); }
function status_notice(): void {
    // Limit the notice to administrators on this plugin's own settings screen.
    if (!current_user_can('manage_options') || get_current_screen()->id !== 'settings_page_hls-tools') { return; }
    echo '<div class="notice notice-info"><p>Administrator status module is active.</p></div>';
}
