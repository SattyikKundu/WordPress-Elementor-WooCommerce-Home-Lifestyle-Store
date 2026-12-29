<?php
namespace HLS\Tools;
if (!defined('ABSPATH')) { exit; }
const OPTION = 'hls_tools_modules';
// Only the implemented admin module is exposed; future modules remain absent.
function defaults(): array { return ['admin' => 0]; }
function sanitize_modules($input): array {
    // Reject malformed payloads without overwriting the previous configuration.
    if (!is_array($input) || !isset($input['admin']) || !in_array($input['admin'], [0, 1, '0', '1'], true) || count($input) !== 1) {
        add_settings_error(OPTION, 'invalid_modules', 'Invalid module configuration. Previous settings retained.');
        return modules();
    }
    return ['admin' => (int) $input['admin']];
}
// Normalize stored values so unexpected database content cannot enable a module.
function modules(): array {
    $saved = get_option(OPTION, defaults());
    return ['admin' => is_array($saved) && in_array($saved['admin'] ?? null, [1, '1'], true) ? 1 : 0];
}
function enabled(string $module): bool { return (modules()[$module] ?? 0) === 1; }
function register_settings(): void {
    // WordPress options.php enforces manage_options and the Settings API nonce.
    register_setting('hls_tools', OPTION, ['type'=>'array', 'sanitize_callback'=>__NAMESPACE__ . '\sanitize_modules', 'default'=>defaults()]);
}
function register_menu(): void {
    add_options_page('Home & Lifestyle Tools', 'Home & Lifestyle Tools', 'manage_options', 'hls-tools', __NAMESPACE__ . '\render_settings');
}
function render_settings(): void {
    // Defense in depth for direct invocation of the page callback.
    if (!current_user_can('manage_options')) { wp_die('Access denied.', '', ['response'=>403]); }
    ?>
    <div class="wrap"><h1>Home &amp; Lifestyle Tools</h1>
    <p>Optional modules are disabled by default. Changing a setting does not delete store records.</p>
    <?php settings_errors(); ?>
    <form method="post" action="<?php echo esc_url(admin_url('options.php')); ?>">
    <?php settings_fields('hls_tools'); ?>
    <label><select name="hls_tools_modules[admin]">
    <option value="0" <?php selected(enabled('admin'), false); ?>>Disabled</option>
    <option value="1" <?php selected(enabled('admin'), true); ?>>Enabled</option>
    </select> Administrator status module</label>
    <?php submit_button(); ?>
    </form></div>
    <?php
}
