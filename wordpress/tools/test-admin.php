<?php
// Local-only integration checks for editor filters, using disposable users and posts.
if (PHP_SAPI !== 'cli' || empty($argv[1])) { exit(1); }
define('WP_ADMIN', true);
require rtrim($argv[1], '/') . '/wp-load.php';
if (wp_get_environment_type() !== 'local' || !function_exists('pp_admin_member_meta_query')) { exit(1); }
require_once ABSPATH . 'wp-admin/includes/user.php';
$admin = get_user_by('login', 'ppadmin'); wp_set_current_user($admin->ID);
$users = []; $posts = []; $prefix = 'pp-admin-test-' . bin2hex(random_bytes(5)); $checks = 0;
function pp_admin_assert($truth, $label) { global $checks; if (!$truth) { throw new Exception($label); } $checks++; echo "PASS $label\n"; }
try {
    foreach (['active', 'suspended', 'unverified', 'expired', 'today', 'future-hyphen'] as $state) {
        $id = wp_insert_user(['user_login' => $prefix . $state, 'user_email' => $prefix . $state . '@example.test', 'user_pass' => wp_generate_password(40), 'role' => 'pp_member']);
        if (is_wp_error($id)) { throw new Exception($id->get_error_message()); } $users[$state] = $id;
        update_user_meta($id, 'pp_status', $state === 'suspended' ? 'suspended' : 'active');
        if ($state !== 'unverified') { update_user_meta($id, 'pp_email_verified_at', gmdate('c')); }
        if ($state === 'expired') { update_user_meta($id, 'pp_expires_on', '20200101'); }
        if ($state === 'today') { update_user_meta($id, 'pp_expires_on', wp_date('Ymd')); }
        if ($state === 'future-hyphen') { update_user_meta($id, 'pp_expires_on', '2099-12-31'); }
    }
    foreach (pp_admin_member_states() as $state => $label) {
        $query = new WP_User_Query(['role' => 'pp_member', 'fields' => 'ID', 'include' => array_values($users), 'meta_query' => pp_admin_member_meta_query($state)]);
        $actual = array_map('intval', $query->get_results()); sort($actual);
        $expected = $state === 'active' ? [$users['active'], $users['today'], $users['future-hyphen']] : [$users[$state]]; sort($expected);
        pp_admin_assert($actual === $expected, 'Filtro membri ' . $state);
    }
    foreach ($users as $state => $id) { $expected = in_array($state, ['today', 'future-hyphen'], true) ? 'active' : $state; pp_admin_assert(pp_admin_member_state($id) === $expected, 'Stato in elenco ' . $state); }
    update_user_meta($users['active'], 'pp_azzurro_status', 'pending');
    $_GET = ['pp_pass_status' => 'active', 'pp_azzurro' => 'pending'];
    $args = apply_filters('users_list_table_query_args', ['include' => array_values($users), 'fields' => 'ID']);
    pp_admin_assert(array_map('intval', (new WP_User_Query($args))->get_results()) === [$users['active']], 'Stato Pass e richiesta Azzurro combinati');
    $_GET = ['pp_pass_status' => ['active'], 'pp_azzurro' => 'unexpected'];
    pp_admin_assert(apply_filters('users_list_table_query_args', ['fields' => 'ID']) === ['fields' => 'ID'], 'Parametri non validi ignorati');
    wp_set_current_user($users['active']); $_GET = ['pp_pass_status' => 'active'];
    pp_admin_assert(apply_filters('users_list_table_query_args', ['fields' => 'ID']) === ['fields' => 'ID'], 'Filtro membri riservato allo staff');
    ob_start(); pp_admin_overview(); $output = ob_get_clean(); pp_admin_assert($output === '', 'Panoramica non visibile ai membri');
    wp_set_current_user($admin->ID);
    $meta = ['video' => 'member', 'lesson' => 'preview'];
    foreach ($meta as $kind => $access) {
        $id = wp_insert_post(['post_type' => 'pp_video', 'post_status' => 'publish', 'post_title' => $prefix . $kind]); $posts[] = $id;
        update_post_meta($id, 'pp_kind', $kind); update_post_meta($id, 'pp_access', $access);
    }
    $_GET = ['pp_kind' => 'lesson', 'pp_access' => 'preview'];
    $original_query = $GLOBALS['wp_the_query']; $query = new WP_Query(); $GLOBALS['wp_the_query'] = $query;
    $result = $query->query(['post_type' => 'pp_video', 'post__in' => $posts, 'fields' => 'ids']); $GLOBALS['wp_the_query'] = $original_query;
    pp_admin_assert(array_map('intval', $result) === [$posts[1]], 'Filtri video e accesso combinati');
    $field = acf_prepare_field(acf_get_valid_field(['key' => 'field_pp_member_text', 'name' => 'pp_member_text', 'prefix' => 'acf', 'type' => 'textarea', 'value' => 'Testo esistente', 'wrapper' => []]));
    pp_admin_assert($field['value'] === 'Testo esistente' && strpos($field['instructions'], 'Accesso') !== false, 'Aiuto editoriale senza modifica del contenuto');
    $field = acf_prepare_field(acf_get_valid_field(['key' => 'field_pp_access', 'name' => 'pp_access', 'type' => 'select', 'value' => 'member', 'wrapper' => []]));
    pp_admin_assert($field['wrapper']['width'] === '50' && $field['value'] === 'member', 'Layout ACF applicato durante il rendering reale');
    pp_admin_assert(pp_admin_date('2099-12-31') === pp_admin_date('20991231'), 'Date ACF e ISO visualizzate coerentemente');
    $partner = wp_insert_post(['post_type' => 'pp_partner', 'post_status' => 'publish', 'post_title' => $prefix . 'partner']); $posts[] = $partner;
    $benefit = wp_insert_post(['post_type' => 'pp_benefit', 'post_status' => 'draft', 'post_title' => $prefix . 'benefit']); $posts[] = $benefit;
    update_post_meta($benefit, 'pp_partner', $partner); update_post_meta($benefit, 'pp_benefit_active', '1');
    ob_start(); do_action('manage_pp_benefit_posts_custom_column', 'pp_availability', $benefit); $output = ob_get_clean();
    pp_admin_assert(strpos($output, 'Da pubblicare') !== false && strpos($output, 'pp-status--active') === false, 'Vantaggio in bozza non indicato come disponibile');
    wp_update_post(['ID' => $benefit, 'post_status' => 'publish']);
    ob_start(); do_action('manage_pp_benefit_posts_custom_column', 'pp_availability', $benefit); $output = ob_get_clean();
    pp_admin_assert(strpos($output, 'Disponibile') !== false && strpos($output, 'pp-status--active') !== false, 'Vantaggio pubblicato e attivo indicato come disponibile');
    wp_update_post(['ID' => $partner, 'post_status' => 'draft']);
    ob_start(); do_action('manage_pp_benefit_posts_custom_column', 'pp_availability', $benefit); $output = ob_get_clean();
    pp_admin_assert(strpos($output, 'Partner da pubblicare') !== false && strpos($output, 'pp-status--active') === false, 'Vantaggio con partner in bozza non indicato come disponibile');
    echo "$checks controlli admin superati.\n";
} finally {
    $_GET = [];
    foreach ($users as $id) { wp_delete_user($id); }
    foreach ($posts as $id) { wp_delete_post($id, true); }
    echo "Fixture locali rimosse.\n";
}
