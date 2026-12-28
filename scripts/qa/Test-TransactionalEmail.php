<?php
// Exercise actual wp_mail interception, never an external SMTP service.
if (!defined('WP_CLI') || !WP_CLI || !function_exists('hls_mail_local') || !hls_mail_local()) { exit(1); }
if (has_filter('pre_wp_mail','hls_local_suppress_mail') !== PHP_INT_MAX) { WP_CLI::error('Guard missing; no probes sent.'); }
$f = json_decode(file_get_contents(__DIR__.'/../../fixtures/woocommerce/email-settings.json'), true, 512, JSON_THROW_ON_ERROR);
// Stop on the first failure so later probes cannot conceal an unsafe baseline.
function hls11_assert($ok, string $label): void {
    if (!$ok) { WP_CLI::error($label); }
    WP_CLI::log('[PASS] '.$label);
}
foreach (['admin_email','woocommerce_email_from_name','woocommerce_email_from_address'] as $key) {
    hls11_assert(get_option($key)===$f[$key], $key);
}
foreach ($f['admin_notifications'] as $id) {
    hls11_assert((get_option('woocommerce_'.$id.'_settings',[])['recipient']??'')===$f['admin_email'], $id.' recipient');
}
// Count records before and after probes; rejected mail must never enter the capture.
$path='C:/laragon/hls-private-mail/capture.jsonl';
function hls11_records(string $path): array {
    if (!file_exists($path)) { return []; }
    return array_map(static function($line) { return json_decode($line,true,512,JSON_THROW_ON_ERROR); }, file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
}
$before=count(hls11_records($path));
$failures=0;
add_action('wp_mail_failed', static function($error) use (&$failures) {
    if ($error->get_error_code()==='hls_local_mail_rejected') { $failures++; }
});
hls11_assert(wp_mail('admin@example.test','HLS QA capture','Synthetic probe')===true,'Allowed message captured');
hls11_assert(wp_mail('unapproved@example.test','HLS QA rejection','Synthetic probe')===false,'Unapproved recipient rejected');
hls11_assert(wp_mail('admin@example.test','HLS QA header rejection','Synthetic probe',['Bcc: unapproved@example.test'])===false,'Bcc rejected');
hls11_assert(wp_mail('admin@example.test','HLS QA simulated failure','Synthetic probe')===false,'Controlled failure returned');
// Exercise the normalized multiline header formats used by browser notifications.
hls11_assert(wp_mail('admin@example.test','HLS QA multiline headers','Synthetic probe', ["Content-Type: text/html; charset=UTF-8\r\nMIME-Version: 1.0\r\n", 'From: HLS Demo <admin@example.test>', 'Reply-To: admin@example.test'])===true,'Multiline array headers accepted');
hls11_assert(wp_mail('admin@example.test','HLS QA string headers','Synthetic probe', "Content-Type: text/plain\r\nReply-To: HLS Demo <admin@example.test>\r\n")===true,'String headers accepted');
// Ensure normalization cannot hide unauthorized addresses or recipient headers.
hls11_assert(wp_mail('admin@example.test','HLS QA sender rejection','Synthetic probe',['From: unapproved@example.test'])===false,'Unapproved sender rejected');
hls11_assert(wp_mail('admin@example.test','HLS QA reply rejection','Synthetic probe',['Reply-To: unapproved@example.test'])===false,'Unapproved reply-to rejected');
hls11_assert(wp_mail('admin@example.test','HLS QA multiline rejection','Synthetic probe',["Content-Type: text/plain\r\nBcc: admin@example.test"])===false,'Multiline Bcc rejected');
hls11_assert(wp_mail('admin@example.test','HLS QA cc rejection','Synthetic probe',['Cc: admin@example.test'])===false,'Cc rejected');
hls11_assert($failures===7,'Failure events recorded');
$after=hls11_records($path);
hls11_assert(count($after)===$before+3,'Only permitted probes captured');
// Check every accepted probe, not just the final record.
foreach (array_slice($after, $before) as $record) {
    hls11_assert($record['recipients']===['admin@example.test'] && $record['body_present'] && $record['subject_present'] && $record['outcome']==='local-capture','Capture metadata verified');
}
WP_CLI::success('Local transport checks passed; SMTP and inbox delivery not tested.');
