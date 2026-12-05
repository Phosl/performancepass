<?php
/**
 * Plugin Name: Performance Pass
 * Description: Contenuti ACF, membri WordPress e accesso tramite email per il frontend Performance Pass.
 * Version: 0.3.0
 * Requires PHP: 7.4
 */
defined('ABSPATH') || exit;
require_once __DIR__ . '/editorial.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/membership.php';
require_once __DIR__ . '/auth.php';
if (is_admin()) { require_once __DIR__ . '/admin.php'; }

// WordPress serves the editor and API; the public experience lives on the frontend.
add_action('template_redirect', function () {
    if (defined('PP_FRONTEND_URL')) {
        wp_redirect(esc_url_raw(PP_FRONTEND_URL), 302, 'Performance Pass');
        exit;
    }
});

function pp_install_backend() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$wpdb->prefix}pp_email_tokens (
        email_hash char(64) NOT NULL,
        token_hash char(64) NOT NULL,
        challenge_hash char(64) NOT NULL,
        email varchar(254) NOT NULL,
        name varchar(100) NOT NULL,
        purpose varchar(10) NOT NULL,
        azzurro tinyint NOT NULL DEFAULT 0,
        expires bigint unsigned NOT NULL,
        PRIMARY KEY  (email_hash),
        UNIQUE KEY token_hash (token_hash)
    ) ENGINE=InnoDB $charset;");
    dbDelta("CREATE TABLE {$wpdb->prefix}pp_limits (
        bucket char(64) NOT NULL,
        hits int unsigned NOT NULL,
        expires bigint unsigned NOT NULL,
        PRIMARY KEY  (bucket)
    ) ENGINE=InnoDB $charset;");
    add_role('pp_member', 'Membro Performance Pass', ['read' => true]);
    pp_register_content();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'pp_install_backend');

function pp_error($code, $message, $status = 400) { return new WP_Error($code, $message, ['status' => $status]); }
function pp_bridge_permission($request) {
    if (!defined('PP_BRIDGE_KEY') || strlen(PP_BRIDGE_KEY) < 32 || !hash_equals(PP_BRIDGE_KEY, (string) $request->get_header('x-pp-bridge'))) {
        return pp_error('forbidden', 'Richiesta non autorizzata.', 403);
    }
    return true;
}
add_action('rest_api_init', function () {
    foreach ([
        ['/catalog', 'GET', 'pp_catalog'],
        ['/content/(?P<slug>[a-z0-9-]+)', 'GET', 'pp_content_detail'],
        ['/benefits/(?P<id>\d+)/redeem', 'GET', 'pp_redeem_benefit'],
        ['/auth/request', 'POST', 'pp_request_email'],
        ['/auth/verify', 'POST', 'pp_verify_email'],
        ['/auth/logout', 'POST', 'pp_logout'],
        ['/me', 'GET', 'pp_me'],
        ['/me', 'PATCH', 'pp_update_me'],
    ] as $route) {
        register_rest_route('performance-pass/v1', $route[0], ['methods' => $route[1], 'callback' => $route[2], 'permission_callback' => 'pp_bridge_permission']);
    }
});
add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (strpos($request->get_route(), '/performance-pass/v1/') === 0) {
        $response->header('Cache-Control', 'private, no-store');
        $response->header('Referrer-Policy', 'no-referrer');
    }
    return $response;
}, 10, 3);

add_action('acf/init', function () {
    if (get_option('pp_fields_version') === '3' || !function_exists('acf_import_field_group')) { return; }
    $files = glob(__DIR__ . '/acf-json/group_*.json');
    if (count($files) < 7) { return; }
    foreach ($files as $file) {
        $group = json_decode(file_get_contents($file), true);
        if (!acf_get_field_group($group['key'])) { acf_import_field_group($group); }
    }
    update_option('pp_fields_installed', 1, false);
    update_option('pp_fields_version', '3', false);
});
add_filter('acf/settings/save_json', function ($path) {
    return isset($_POST['acf_field_group']['key']) && strpos(sanitize_key($_POST['acf_field_group']['key']), 'group_pp_') === 0 ? __DIR__ . '/acf-json' : $path;
});
// Membership privileges are edited only by staff; profile updates use the scoped API.
add_filter('acf/update_value', function ($value, $post_id, $field) {
    if (strpos((string) $post_id, 'user_') === 0 && strpos($field['name'], 'pp_') === 0 && !current_user_can('edit_users')) {
        return get_user_meta((int) substr($post_id, 5), $field['name'], true);
    }
    return $value;
}, 10, 3);
