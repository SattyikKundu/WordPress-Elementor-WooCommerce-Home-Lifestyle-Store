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
// Compare every account setting against its expected value.
foreach (hls10_fixture('account-settings') as $key => $value) {
    hls10_check($counts, $key, get_option($key) === $value);
}
// Inspect actual user capabilities, not just role labels or menu visibility.
foreach (hls10_fixture('role-expectations') as $login => $expected) {
    $user = get_user_by('login', $login);
    hls10_check($counts, $login . ' role', $user && $user->roles === [$expected['role']]);
    // Missing users already fail the role assertion; avoid dereferencing them.
    if (!$user) { continue; }
    foreach ($expected['capabilities'] as $cap => $allowed) {
        hls10_check($counts, $login . ' ' . $cap, user_can($user, $cap) === $allowed);
    }
}
WP_CLI::log('Passed: ' . $counts[0] . '; Failed: ' . $counts[1]);
// Reject any failed or empty verification run.
if ($counts[1] || !$counts[0]) { WP_CLI::error('Verification failed.'); }
WP_CLI::success('Verification passed. Browser evidence remains separate.');
