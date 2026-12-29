<?php
namespace HLS\Tools;
if (!defined('ABSPATH')) { exit; }
// Commerce features require WooCommerce; Elementor is presentation-only.
function commerce_ready(): bool { return class_exists('WooCommerce'); }
function dependency_notice(): void {
    // Only administrators need configuration guidance.
    if (!current_user_can('manage_options')) { return; }
    if (!commerce_ready()) {
        echo '<div class="notice notice-warning"><p>Home &amp; Lifestyle Tools: WooCommerce is unavailable. Optional modules are paused.</p></div>';
    }
    if (!did_action('elementor/loaded')) {
        echo '<div class="notice notice-warning"><p>Home &amp; Lifestyle Tools: Elementor is unavailable. Store presentation may differ; no Pro dependency is required.</p></div>';
    }
}
