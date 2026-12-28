<?php
/**
 * Plugin Name: HLS Local Mail Guard
 * Description: Local-only synthetic mail capture; never invokes an external transport.
 * Version: 0.2.1
 */
if (!defined('ABSPATH')) { exit; }

// Require both the intended environment and site URL.
function hls_mail_local(): bool {
    return wp_get_environment_type() === 'local' && untrailingslashit(home_url()) === 'http://home-lifestyle-store.test';
}

// Report controlled failures without logging message contents or addresses.
function hls_mail_reject(string $reason): bool {
    $context = defined('WP_CLI') && WP_CLI ? 'CLI' : 'WEB';
    error_log('[HLS Mail][' . $context . '] ' . $reason);
    do_action('wp_mail_failed', new WP_Error('hls_local_mail_rejected', $reason));
    return false;
}

// Short-circuit standard wp_mail calls; accepted messages are captured locally only.
function hls_local_suppress_mail($result, $attributes): bool {
    if (!hls_mail_local()) { return hls_mail_reject('Local site required.'); }
    $allowed = ['admin@example.test', 'customer@example.test', 'jordan.customer@example.test', 'manager@example.test'];
    $to = $attributes['to'] ?? [];
    $to = is_array($to) ? $to : explode(',', $to);
    $recipients = [];
    // Accept only explicitly approved synthetic recipients.
    foreach ($to as $address) {
        $address = strtolower(trim((string) $address));
        if (!in_array($address, $allowed, true)) { return hls_mail_reject('Recipient not approved.'); }
        $recipients[] = $address;
    }
    if (!$recipients || !empty($attributes['attachments']) || !empty($attributes['embeds'])) {
        return hls_mail_reject('Missing recipient or unsupported attachment.');
    }
    // Normalize multiline strings and array entries before validating each header.
    $headers = $attributes['headers'] ?? [];
    $headers = is_array($headers) ? $headers : [$headers];
    foreach ($headers as $block) {
        if (!is_string($block)) { return hls_mail_reject('Invalid mail header format.'); }
        foreach (preg_split('/\r\n|\r|\n/', $block) as $header) {
            $header = trim($header);
            if ($header === '') { continue; }
            if (!preg_match('/^([A-Za-z0-9-]{1,64}):[ \t]*(.+)$/D', $header, $parts)) {
                return hls_mail_reject('Malformed mail header.');
            }
            $name = strtolower($parts[1]);
            $value = trim($parts[2]);
            // Standard formatting headers are accepted but never forwarded.
            if ($name === 'content-type' || ($name === 'mime-version' && $value === '1.0')) { continue; }
            // Sender and reply-to addresses must also belong to the synthetic allowlist.
            if (in_array($name, ['from', 'reply-to'], true)) {
                $address = $value;
                if (preg_match('/^[^<>]*<([^<>]+)>$/D', $value, $matches)) { $address = $matches[1]; }
                if (!in_array(strtolower(trim($address)), $allowed, true)) {
                    return hls_mail_reject('Header address not approved.');
                }
                continue;
            }
            // Reject CC, BCC and other unapproved headers; log no values.
            return hls_mail_reject('Unsupported mail header: ' . $name);
        }
    }
    // Exercise controlled failure only from the CLI test probe.
    if (defined('WP_CLI') && WP_CLI && ($attributes['subject'] ?? '') === 'HLS QA simulated failure') {
        return hls_mail_reject('Simulated capture failure.');
    }
    // Classify notifications without retaining subjects, bodies or reset tokens.
    $body = (string) ($attributes['message'] ?? '');
    $subject = (string) ($attributes['subject'] ?? '');
    $kind = 'other';
    foreach (['password reset'=>'password-reset', 'reset your password'=>'password-reset', 'new account'=>'new-account', 'account has been created'=>'new-account', 'order'=>'order'] as $needle => $label) {
        if (stripos($subject, $needle) !== false) { $kind = $label; break; }
    }
    $record = ['time'=>gmdate('c'), 'recipients'=>$recipients, 'kind'=>$kind,
        'subject_present'=>trim($subject)!=='', 'body_present'=>trim($body)!=='',
        'reset_link_present'=>strpos($body, 'key=')!==false && (strpos($body, 'action=rp')!==false || strpos($body, 'reset')!==false),
        'outcome'=>'local-capture'];
    // Write metadata outside the web root; fail closed if storage is unavailable.
    $path = 'C:/laragon/hls-private-mail/capture.jsonl';
    $line = wp_json_encode($record);
    if (!$line || !is_dir(dirname($path)) || !is_writable(dirname($path))) {
        return hls_mail_reject('Capture directory unavailable.');
    }
    $bytes = file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    if ($bytes !== strlen($line . PHP_EOL)) { return hls_mail_reject('Capture write failed.'); }
    // Success means local capture, not SMTP or inbox delivery.
    return true;
}
add_filter('pre_wp_mail', 'hls_local_suppress_mail', PHP_INT_MAX, 2);
