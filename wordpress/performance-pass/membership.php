<?php
defined('ABSPATH') || exit;
function pp_session_parts($request) {
    $value = (string) $request->get_header('x-pp-session');
    return preg_match('/^([1-9][0-9]*)\.([A-Za-z0-9]{43})$/', $value, $parts) ? [(int) $parts[1], $parts[2]] : null;
}
function pp_session_user($request) {
    $parts = pp_session_parts($request);
    $user = $parts ? get_user_by('id', $parts[0]) : false;
    if (!$user || !in_array('pp_member', $user->roles, true) || !WP_Session_Tokens::get_instance($user->ID)->verify($parts[1])) {
        return pp_error('unauthorized', 'Accedi per continuare.', 401);
    }
    return $user;
}
function pp_member_active($id) {
    $expires = str_replace('-', '', (string) get_user_meta($id, 'pp_expires_on', true));
    return get_user_meta($id, 'pp_status', true) === 'active' && get_user_meta($id, 'pp_email_verified_at', true) && (!$expires || $expires >= wp_date('Ymd'));
}
function pp_profile($user) {
    return [
        'name' => $user->display_name, 'email' => $user->user_email,
        'status' => pp_member_active($user->ID) ? 'member' : 'visitor',
        'membershipState' => pp_member_active($user->ID) ? 'active' : (get_user_meta($user->ID, 'pp_status', true) === 'suspended' ? 'suspended' : 'expired'),
        'memberNumber' => (string) get_user_meta($user->ID, 'pp_member_number', true),
        'azzurroRequestStatus' => get_user_meta($user->ID, 'pp_azzurro_status', true) ?: 'not-requested',
        'favorites' => array_values((array) (get_user_meta($user->ID, 'pp_favorites', true) ?: [])),
    ];
}
function pp_me($request) {
    $user = pp_session_user($request);
    return is_wp_error($user) ? $user : ['profile' => pp_profile($user)];
}
function pp_update_me($request) {
    $user = pp_session_user($request);
    if (is_wp_error($user)) { return $user; }
    $data = $request->get_json_params();
    if (!is_array($data) || count(array_diff(array_keys($data), ['name', 'favoriteId', 'favorite', 'requestAzzurro']))) {
        return pp_error('invalid_fields', 'Campi non consentiti.');
    }
    if (isset($data['name'])) {
        if (!is_string($data['name']) || !trim($data['name']) || mb_strlen($data['name']) > 64) { return pp_error('invalid_name', 'Inserisci un nome di massimo 64 caratteri.'); }
        $name = sanitize_text_field($data['name']);
        $result = wp_update_user(['ID' => $user->ID, 'display_name' => $name]);
        if (is_wp_error($result)) { return pp_error('save_failed', 'Non è stato possibile salvare il nome.', 503); }
    }
    if (isset($data['favoriteId'])) {
        if (!is_string($data['favoriteId']) || !ctype_digit($data['favoriteId']) || !isset($data['favorite']) || !is_bool($data['favorite'])) { return pp_error('invalid_favorite', 'Preferito non valido.'); }
        $post = get_post((int) $data['favoriteId']);
        if (!$post || $post->post_type !== 'pp_video' || $post->post_status !== 'publish') { return pp_error('not_found', 'Contenuto non trovato.', 404); }
        // A per-user database lock prevents concurrent tabs losing each other's changes.
        global $wpdb;
        $lock = 'pp_favorites_' . $user->ID;
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 2)', $lock)) !== 1) { return pp_error('busy', 'Riprova tra un momento.', 503); }
        try {
            wp_cache_delete($user->ID, 'user_meta');
            $favorites = array_map('strval', (array) (get_user_meta($user->ID, 'pp_favorites', true) ?: []));
            $favorites = array_values(array_diff($favorites, [$data['favoriteId']]));
            if ($data['favorite']) { $favorites[] = $data['favoriteId']; }
            if (count($favorites) > 200) { return pp_error('favorites_limit', 'Puoi salvare fino a 200 contenuti.'); }
            update_user_meta($user->ID, 'pp_favorites', $favorites);
        } finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock)); }
    }
    if (isset($data['requestAzzurro'])) {
        if ($data['requestAzzurro'] !== true) { return pp_error('invalid_request', 'Richiesta non valida.'); }
        if (!get_user_meta($user->ID, 'pp_azzurro_status', true) || get_user_meta($user->ID, 'pp_azzurro_status', true) === 'not-requested') {
            update_user_meta($user->ID, 'pp_azzurro_status', 'pending');
        }
    }
    return ['profile' => pp_profile(get_user_by('id', $user->ID))];
}
function pp_logout($request) {
    $parts = pp_session_parts($request);
    if ($parts) { WP_Session_Tokens::get_instance($parts[0])->destroy($parts[1]); }
    return ['ok' => true];
}
add_action('admin_init', function () {
    $user = wp_get_current_user();
    if (in_array('pp_member', $user->roles, true) && !wp_doing_ajax()) {
        wp_safe_redirect(wp_login_url());
        exit;
    }
});
add_filter('manage_users_columns', function ($columns) { $columns['pp_number'] = 'Performance Pass'; $columns['pp_state'] = 'Stato Pass'; return $columns; });
add_filter('manage_users_custom_column', function ($value, $column, $id) {
    if ($column === 'pp_number') { return esc_html(get_user_meta($id, 'pp_member_number', true)); }
    if ($column === 'pp_state' && get_user_meta($id, 'pp_member_number', true)) { return pp_member_active($id) ? 'Attivo' : 'Non attivo'; }
    return $value;
}, 10, 3);

// Staff-created members also receive a stable number, without claiming verified email.
function pp_initialize_member($id) {
    $user = get_user_by('id', $id);
    if (!$user || !in_array('pp_member', $user->roles, true)) { return; }
    if (!get_user_meta($id, 'pp_member_number', true)) { update_user_meta($id, 'pp_member_number', 'PP-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT)); }
    if (!get_user_meta($id, 'pp_status', true)) { update_user_meta($id, 'pp_status', 'suspended'); }
}
add_action('user_register', 'pp_initialize_member');
add_action('set_user_role', 'pp_initialize_member');
add_action('profile_update', function ($id, $old) {
    $user = get_user_by('id', $id);
    if ($user && in_array('pp_member', $user->roles, true) && strtolower($old->user_email) !== strtolower($user->user_email)) {
        delete_user_meta($id, 'pp_email_verified_at');
        WP_Session_Tokens::get_instance($id)->destroy_all();
    }
}, 10, 2);
