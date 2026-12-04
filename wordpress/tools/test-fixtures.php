<?php
// Internal CLI-only test harness. It never accepts HTTP requests.
if (PHP_SAPI !== 'cli' || count($argv) < 4) { exit(1); }
require rtrim($argv[1], '/') . '/wp-load.php';
if (wp_get_environment_type() !== 'local' || !pp_local_mailbox()) { exit(1); }
$run = $argv[2]; $action = $argv[3];
if (!preg_match('/^pp-test-[a-z0-9]+$/', $run)) { exit(1); }
$email = isset($argv[4]) ? $argv[4] : '';
if ($email && strpos($email, $run . '-') !== 0) { exit(1); }
function fixture_post($run, $type, $title, $meta) {
    $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => sanitize_title($title)]);
    update_post_meta($id, '_pp_test_run', $run);
    foreach ($meta as $key => $value) { update_post_meta($id, $key, $value); }
    return $id;
}
if ($action === 'setup') {
    $public = fixture_post($run, 'pp_video', $run . '-public', ['pp_access' => 'preview', 'pp_member_text' => 'PUBLIC_TEXT_' . $run]);
    $private = fixture_post($run, 'pp_video', $run . '-private', ['pp_access' => 'member', 'pp_member_text' => 'PRIVATE_TEXT_' . $run]);
    $partner = fixture_post($run, 'pp_partner', $run . '-partner', []);
    $benefit = fixture_post($run, 'pp_benefit', $run . '-benefit', ['pp_partner' => $partner, 'pp_benefit_active' => 1, 'pp_valid_until' => wp_date('Ymd', time() + DAY_IN_SECONDS), 'pp_benefit_code' => 'SECRET_CODE_' . $run, 'pp_redemption_url' => 'https://example.com/redeem']);
    echo json_encode(compact('public', 'private', 'partner', 'benefit'));
} elseif ($action === 'email') {
    foreach (array_reverse((array) get_option('pp_local_messages', [])) as $m) { if ($m['email'] === $email) { echo json_encode(['token' => substr($m['url'], strpos($m['url'], '#token=') + 7)]); exit; } }
    echo '{}';
} elseif ($action === 'user') {
    $user = get_user_by('email', $email);
    echo json_encode(['exists' => (bool) $user, 'role' => $user ? $user->roles : [], 'number' => $user ? get_user_meta($user->ID, 'pp_member_number', true) : '']);
} elseif ($action === 'suspend' || $action === 'activate' || $action === 'expire-member') {
    $user = get_user_by('email', $email);
    if (!$user) { exit(1); }
    if ($action === 'expire-member') { update_user_meta($user->ID, 'pp_expires_on', '20200101'); }
    else { update_user_meta($user->ID, 'pp_status', $action === 'suspend' ? 'suspended' : 'active'); }
    echo '{}';
} elseif ($action === 'manual-member') {
    $id = wp_insert_user(['user_login' => $run . '-manual', 'user_email' => $email, 'user_pass' => wp_generate_password(48), 'display_name' => 'Membro inserito da staff', 'role' => 'pp_member']);
    if (is_wp_error($id)) { exit(1); }
    echo json_encode(['number'=>get_user_meta($id,'pp_member_number',true),'status'=>get_user_meta($id,'pp_status',true),'verified'=>get_user_meta($id,'pp_email_verified_at',true)]);
} elseif ($action === 'change-email') {
    $user = get_user_by('email', $email);
    if (!$user) { exit(1); }
    wp_update_user(['ID'=>$user->ID,'user_email'=>$run . '-changed@example.test']);
    echo '{}';
} elseif ($action === 'expire-token') {
    $wpdb->update($wpdb->prefix . 'pp_email_tokens', ['expires' => time()-1], ['email_hash' => hash('sha256', $email)]);
    echo '{}';
} elseif ($action === 'expire-benefit') {
    foreach (get_posts(['post_type'=>'pp_benefit','meta_key'=>'_pp_test_run','meta_value'=>$run,'numberposts'=>-1]) as $p) { update_post_meta($p->ID,'pp_valid_until','20200101'); }
    echo '{}';
} elseif ($action === 'cleanup') {
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach (get_users(['search' => $run . '-*', 'search_columns' => ['user_email']]) as $u) {
        if (strpos($u->user_email,$run . '-')===0) { wp_delete_user($u->ID); }
    }
    foreach (get_posts(['post_type'=>['pp_video','pp_partner','pp_benefit'],'post_status'=>'any','meta_key'=>'_pp_test_run','meta_value'=>$run,'numberposts'=>-1]) as $p) { wp_delete_post($p->ID,true); }
    $messages = array_filter((array)get_option('pp_local_messages',[]), function($m) use ($run) { return strpos($m['email'],$run . '-')!==0; });
    update_option('pp_local_messages', array_values($messages), false);
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}pp_email_tokens WHERE email LIKE %s",$wpdb->esc_like($run . '-') . '%'));
    echo '{}';
} else { exit(1); }
