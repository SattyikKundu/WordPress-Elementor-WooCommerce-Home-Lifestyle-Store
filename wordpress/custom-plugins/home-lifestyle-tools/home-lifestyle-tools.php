<?php
/**
 * Plugin Name: Home & Lifestyle Tools
 * Description: Reversible, administrator-controlled store enhancement modules.
 * Version: 0.1.0
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 */
namespace HLS\Tools;
if (!defined('ABSPATH')) { exit; }
// Load the core before WordPress dispatches the plugin lifecycle hooks.
require_once __DIR__ . '/includes/bootstrap.php';
register_activation_hook(__FILE__, __NAMESPACE__ . '\activate');
add_action('plugins_loaded', __NAMESPACE__ . '\boot');
