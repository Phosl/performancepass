<?php
defined('ABSPATH') || exit;
function pp_local_mailbox() { return defined('PP_LOCAL_MAILBOX') && PP_LOCAL_MAILBOX && wp_get_environment_type() === 'local'; }
function pp_limit($bucket, $max, $seconds = 900) {
    global $wpdb;
    $table = $wpdb->prefix . 'pp_limits';
    $now = time();
    $key = hash('sha256', $bucket);
    $sql = $wpdb->prepare("INSERT INTO $table (bucket,hits,expires) VALUES (%s,1,%d) ON DUPLICATE KEY UPDATE hits=IF(expires<%d,1,hits+1), expires=IF(expires<%d,%d,expires)", $key, $now + $seconds, $now, $now, $now + $seconds);
    if ($wpdb->query($sql) === false) { return false; }
    return (int) $wpdb->get_var($wpdb->prepare("SELECT hits FROM $table WHERE bucket=%s", $key)) <= $max;
}
function pp_send_link($email, $token) {
    if (!defined('PP_FRONTEND_URL')) { return false; }
    $url = rtrim(PP_FRONTEND_URL, '/') . '/verifica-email#token=' . $token;
    if (pp_local_mailbox()) {
        $messages = (array) get_option('pp_local_messages', []);
        $messages[] = ['email' => $email, 'url' => $url, 'created' => time()];
        update_option('pp_local_messages', array_slice($messages, -20), false);
        return true;
    }
    return wp_mail($email, 'Accedi a Performance Pass', "Conferma la tua email e accedi a Performance Pass:\n\n$url\n\nIl link scade tra 20 minuti e funziona nel browser da cui lo hai richiesto. Se non hai richiesto l’accesso, ignora questa email.");
}
function pp_request_email($request) {
    global $wpdb;
    $data = $request->get_json_params();
    if (!is_array($data) || !isset($data['email'], $data['purpose'], $data['challenge']) || !is_string($data['email']) || !is_string($data['purpose']) || !is_string($data['challenge'])) { return pp_error('invalid_request', 'Controlla i dati inseriti.'); }
    $email = strtolower(trim($data['email']));
    $purpose = $data['purpose'];
    $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
    if (strlen($email) > 254 || !is_email($email) || !in_array($purpose, ['register', 'login'], true) || !preg_match('/^[a-f0-9]{64}$/', $data['challenge'])) { return pp_error('invalid_request', 'Inserisci un indirizzo email valido.'); }
    if ($purpose === 'register' && (!$name || mb_strlen($name) > 64)) { return pp_error('invalid_name', 'Inserisci un nome di massimo 64 caratteri.'); }
    $ip = (string) $request->get_header('x-pp-client-ip');
    if (!pp_limit('request-ip:' . $ip, 30) || !pp_limit('request-email:' . $email, 5)) { return pp_error('rate_limited', 'Hai richiesto troppi link. Riprova tra 15 minuti.', 429); }
    $generic = ['message' => 'Se l’indirizzo è abilitato, riceverai un link per confermare l’email e accedere.', 'delivery' => pp_local_mailbox() ? 'local' : 'email'];
    $existing = get_user_by('email', $email);
    if (($existing && !in_array('pp_member', $existing->roles, true)) || (!$existing && $purpose === 'login')) { return $generic; }
    $token = bin2hex(random_bytes(32));
    $table = $wpdb->prefix . 'pp_email_tokens';
    $result = $wpdb->replace($table, [
        'email_hash' => hash('sha256', $email), 'token_hash' => hash('sha256', $token),
        'challenge_hash' => $data['challenge'], 'email' => $email, 'name' => sanitize_text_field($name),
        'purpose' => $purpose, 'azzurro' => !empty($data['requestAzzurro']) ? 1 : 0, 'expires' => time() + 1200,
    ]);
    if ($result === false) { return pp_error('unavailable', 'Accesso temporaneamente non disponibile.', 503); }
    if (!pp_send_link($email, $token)) {
        $wpdb->delete($table, ['token_hash' => hash('sha256', $token)]);
        return pp_error('mail_failed', 'Non è stato possibile inviare l’email. Riprova più tardi.', 503);
    }
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires < %d", time()));
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}pp_limits WHERE expires < %d", time()));
    return $generic;
}
function pp_verify_email($request) {
    global $wpdb;
    $data = $request->get_json_params();
    if (!is_array($data) || !isset($data['token'], $data['challenge']) || !is_string($data['token']) || !is_string($data['challenge']) || !preg_match('/^[a-f0-9]{64}$/', $data['token']) || !preg_match('/^[a-f0-9]{64}$/', $data['challenge'])) { return pp_error('invalid_link', 'Link non valido. Richiedine uno nuovo.'); }
    if (!pp_limit('verify:' . $request->get_header('x-pp-client-ip'), 40)) { return pp_error('rate_limited', 'Troppi tentativi. Riprova tra 15 minuti.', 429); }
    $table = $wpdb->prefix . 'pp_email_tokens';
    $wpdb->query('START TRANSACTION');
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE token_hash=%s FOR UPDATE", hash('sha256', $data['token'])));
    if (!$row || (int) $row->expires < time() || !hash_equals($row->challenge_hash, $data['challenge'])) {
        $wpdb->query('ROLLBACK');
        return pp_error('invalid_link', 'Il link è scaduto, è già stato usato oppure è stato aperto in un altro browser. Richiedine uno nuovo.');
    }
    $user = get_user_by('email', $row->email);
    if (!$user && $row->purpose === 'register') {
        $id = wp_insert_user(['user_login' => 'pp_' . substr(hash('sha256', $row->email), 0, 24), 'user_email' => $row->email, 'display_name' => $row->name, 'user_pass' => wp_generate_password(48, true, true), 'role' => 'pp_member']);
        if (is_wp_error($id)) { $wpdb->query('ROLLBACK'); return pp_error('registration_failed', 'Non è stato possibile completare l’iscrizione. Richiedi un nuovo link.', 503); }
        update_user_meta($id, 'pp_member_number', 'PP-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT));
        update_user_meta($id, 'pp_status', 'active');
        update_user_meta($id, 'pp_email_verified_at', gmdate('c'));
        update_user_meta($id, 'pp_azzurro_status', $row->azzurro ? 'pending' : 'not-requested');
        $user = get_user_by('id', $id);
    }
    if (!$user || !in_array('pp_member', $user->roles, true)) { $wpdb->query('ROLLBACK'); return pp_error('invalid_link', 'Accesso non disponibile.', 403); }
    // Verifying an email never overrides a staff suspension or an expired Pass.
    if (!get_user_meta($user->ID, 'pp_email_verified_at', true)) { update_user_meta($user->ID, 'pp_email_verified_at', gmdate('c')); }
    $deleted = $wpdb->delete($table, ['token_hash' => hash('sha256', $data['token'])]);
    if ($deleted !== 1) { $wpdb->query('ROLLBACK'); return pp_error('invalid_link', 'Il link non è più disponibile.'); }
    $expires = time() + 7 * DAY_IN_SECONDS;
    $session = WP_Session_Tokens::get_instance($user->ID)->create($expires);
    $wpdb->query('COMMIT');
    return ['profile' => pp_profile($user), 'session' => $user->ID . '.' . $session, 'expires' => $expires];
}
add_action('admin_menu', function () {
    if (!pp_local_mailbox()) { return; }
    add_management_page('Email di prova', 'Email di prova Pass', 'manage_options', 'pp-mailbox', function () {
        if (!current_user_can('manage_options')) { wp_die('Accesso non consentito.'); }
        echo '<div class="wrap"><h1>Email di prova Performance Pass</h1><p>Solo sviluppo locale. Queste email non vengono inviate a destinatari esterni. Apri i link nel browser da cui hai richiesto l’accesso.</p><table class="widefat"><thead><tr><th>Destinatario</th><th>Ora</th><th>Link di verifica</th></tr></thead><tbody>';
        foreach (array_reverse((array) get_option('pp_local_messages', [])) as $message) {
            if ($message['created'] < time() - 1200) { continue; }
            echo '<tr><td>' . esc_html($message['email']) . '</td><td>' . esc_html(wp_date('H:i', $message['created'])) . '</td><td><a href="' . esc_url($message['url']) . '" target="_blank" rel="noreferrer">Conferma email e accedi</a></td></tr>';
        }
        echo '</tbody></table></div>';
    });
});
