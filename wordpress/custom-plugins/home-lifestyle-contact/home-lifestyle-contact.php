<?php
/**
 * Plugin Name: HLS Demo Contact
 * Description: Validated demonstration contact form with isolated local test delivery.
 * Version: 0.1.0
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) { exit; }
// Render labeled fields and a nonce; no user input is reflected in the response.
function hls_demo_contact_form() {
    if (wp_get_environment_type() !== 'local') { return '<p>Contact testing is disabled outside the local environment.</p>'; }
    $status = isset($_GET['hls_contact']) && is_string($_GET['hls_contact']) ? sanitize_key($_GET['hls_contact']) : '';
    $messages = array('ok'=>'Test message captured.', 'invalid'=>'Please enter a valid name, email and message.', 'failed'=>'Test delivery failed.');
    ob_start();
    if (isset($messages[$status])) { echo '<p role="status">'.esc_html($messages[$status]).'</p>'; }
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="hls_demo_contact">
      <?php wp_nonce_field('hls_demo_contact'); ?>
      <p><label for="hls-name">Test name</label><br><input id="hls-name" name="hls_name" required maxlength="100"></p>
      <p><label for="hls-email">Test email</label><br><input id="hls-email" name="hls_email" type="email" required maxlength="254"></p>
      <p><label for="hls-message">Test message</label><br><textarea id="hls-message" name="hls_message" required maxlength="2000"></textarea></p>
      <button type="submit">Send test message</button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('hls_demo_contact','hls_demo_contact_form');
// Capture only this form's fixed test recipient in memory; never send external mail.
function hls_demo_contact_capture($pre, $mail) {
    return $mail['to'] === 'contact@example.test' && $mail['subject'] === 'HLS demo contact';
}
// Validate scalar fields and nonce before invoking the isolated mail transport.
function hls_demo_contact_submit() {
    if (wp_get_environment_type() !== 'local' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { wp_die('Unavailable', '', array('response'=>403)); }
    check_admin_referer('hls_demo_contact');
    $values = array();
    foreach (array('hls_name','hls_email','hls_message') as $key) {
        $values[$key] = isset($_POST[$key]) && is_string($_POST[$key]) ? trim(wp_unslash($_POST[$key])) : '';
    }
    $name = sanitize_text_field($values['hls_name']);
    $email = $values['hls_email'];
    $message = sanitize_textarea_field($values['hls_message']);
    $status = 'invalid';
    if ($name !== '' && strlen($name)<=100 && strlen($email)<=254 && is_email($email) && $message!=='' && strlen($message)<=2000) {
        // Short-circuit wp_mail for this call only; no submitted content is persisted.
        add_filter('pre_wp_mail','hls_demo_contact_capture',PHP_INT_MAX,2);
        try { $status = wp_mail('contact@example.test','HLS demo contact',"$name\n$email\n$message") ? 'ok' : 'failed'; }
        finally { remove_filter('pre_wp_mail','hls_demo_contact_capture',PHP_INT_MAX); }
    }
    $page = get_page_by_path('contact');
    wp_safe_redirect(add_query_arg('hls_contact',$status,$page ? get_permalink($page) : home_url('/')));
    exit;
}
add_action('admin_post_hls_demo_contact','hls_demo_contact_submit');
add_action('admin_post_nopriv_hls_demo_contact','hls_demo_contact_submit');
