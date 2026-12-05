<?php
defined('ABSPATH') || exit;

add_action('acf/init', function () {
    if (function_exists('acf_add_options_sub_page')) {
        acf_add_options_sub_page([
            'page_title' => 'Home Performance Pass',
            'menu_title' => 'Home',
            'menu_slug' => 'pp-home',
            'parent_slug' => 'performance-pass',
            'capability' => 'edit_others_posts',
            'update_button' => 'Salva home',
            'updated_message' => 'Home aggiornata.',
        ]);
    }
});

// Import the original artwork once so the first editor sees the existing card in Media.
function pp_seed_home_card() {
    if (get_option('pp_home_card_seeded') || !current_user_can('edit_others_posts')) {
        return;
    }
    if (get_option('options_pp_home_card_image')) {
        update_option('pp_home_card_seeded', 1, false);
        return;
    }
    if (!add_option('pp_home_card_seed_lock', time(), '', false)) {
        if ((int) get_option('pp_home_card_seed_lock') < time() - 300) {
            delete_option('pp_home_card_seed_lock');
        }
        return;
    }
    try {
        $source = __DIR__ . '/assets/performance-pass-demo.jpg';
        if (!is_readable($source)) { return; }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = wp_tempnam('performance-pass-demo.jpg');
        if (!$tmp || !copy($source, $tmp)) { return; }
        $id = media_handle_sideload(['name' => 'performance-pass-demo.jpg', 'tmp_name' => $tmp], 0, 'Card demo Performance Pass');
        if (is_wp_error($id)) {
            wp_delete_file($tmp);
            return;
        }
        update_post_meta($id, '_wp_attachment_image_alt', 'Card demo Performance Pass by Atletica TV di Alessandro Canale, numero 000001, Founding Member');
        update_field('field_pp_home_card_image', $id, 'option');
        update_option('pp_home_card_seeded', 1, false);
    } finally {
        delete_option('pp_home_card_seed_lock');
    }
}
add_action('admin_init', 'pp_seed_home_card');

function pp_home_data() {
    $group = json_decode(file_get_contents(__DIR__ . '/acf-json/group_pp_home.json'), true);
    $fields = array_filter($group['fields'], function ($field) {
        return in_array($field['type'], ['text', 'textarea'], true);
    });
    $names = array_map(function ($field) { return 'options_' . $field['name']; }, $fields);
    wp_prime_option_caches(array_merge($names, ['options_pp_home_card_image']));
    $copy = [];
    foreach ($fields as $field) {
        $value = get_option('options_' . $field['name'], $field['default_value']);
        $copy[substr($field['name'], strlen('pp_home_'))] = wp_strip_all_tags((string) $value);
    }
    $id = (int) get_option('options_pp_home_card_image');
    $image = $id ? wp_get_attachment_image_src($id, 'full') : false;
    return [
        'copy' => $copy,
        'card' => [
            'src' => $image ? $image[0] : plugins_url('assets/performance-pass-demo.jpg', __FILE__),
            'width' => $image ? (int) $image[1] : 1578,
            'height' => $image ? (int) $image[2] : 997,
            'alt' => $image ? (string) get_post_meta($id, '_wp_attachment_image_alt', true) : 'Card demo Performance Pass by Atletica TV',
        ],
    ];
}

function pp_webinars() {
    $items = [];
    foreach (pp_published('pp_webinar') as $post) {
        $starts = pp_meta($post->ID, 'pp_webinar_starts');
        $starts = $starts ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts, wp_timezone()) : false;
        $items[] = [
            'id' => (string) $post->ID,
            'title' => get_the_title($post),
            'description' => wp_strip_all_tags($post->post_excerpt),
            'speaker' => wp_strip_all_tags((string) pp_meta($post->ID, 'pp_webinar_speaker')),
            'startsAt' => $starts ? $starts->format(DATE_ATOM) : '',
            'dateLabel' => $starts ? wp_date('j F Y · H:i T', $starts->getTimestamp()) : '',
            'url' => esc_url_raw(pp_meta($post->ID, 'pp_webinar_url'), ['http', 'https']),
        ];
    }
    usort($items, function ($a, $b) {
        return strcmp($a['startsAt'] ?: '9999', $b['startsAt'] ?: '9999');
    });
    return $items;
}
