<?php
defined('ABSPATH') || exit;
function pp_register_content() {
    foreach (['pp_video' => ['Video', 'Video', 'video-alt3'], 'pp_webinar' => ['Webinar', 'Webinar', 'calendar-alt'], 'pp_course' => ['Corsi', 'Corso', 'welcome-learn-more'], 'pp_partner' => ['Partner', 'Partner', 'store'], 'pp_benefit' => ['Vantaggi', 'Vantaggio', 'tickets-alt']] as $type => $labels) {
        register_post_type($type, [
            'labels' => ['name' => $labels[0], 'singular_name' => $labels[1], 'add_new_item' => 'Aggiungi ' . strtolower($labels[1]), 'edit_item' => 'Modifica ' . strtolower($labels[1])],
            'public' => false, 'show_ui' => true, 'show_in_menu' => 'performance-pass', 'show_in_rest' => false,
            'supports' => ['title', 'excerpt'], 'menu_icon' => 'dashicons-' . $labels[2],
            'capability_type' => 'post', 'map_meta_cap' => true, 'rewrite' => false,
        ]);
    }
}
add_action('init', 'pp_register_content');
function pp_meta($id, $name, $default = '') {
    $value = get_post_meta($id, $name, true);
    return $value === '' ? $default : $value;
}
function pp_image($id, $field, $fallback = '/images/generated/athletics-sprint.webp') {
    $image = wp_get_attachment_image_url((int) pp_meta($id, $field), 'large');
    if ($image) { return esc_url_raw($image); }
    $legacy = (string) pp_meta($id, 'pp_legacy_image', $fallback);
    return strpos($legacy, '/images/') === 0 ? $legacy : $fallback;
}
function pp_video_data($post) {
    $id = $post->ID;
    return [
        'kind' => pp_meta($id, 'pp_kind', 'video'), 'id' => (string) $id, 'slug' => $post->post_name, 'title' => get_the_title($post),
        'eyebrow' => (string) pp_meta($id, 'pp_eyebrow'), 'description' => wp_strip_all_tags($post->post_excerpt),
        'duration' => max(0, (int) pp_meta($id, 'pp_duration')), 'level' => pp_meta($id, 'pp_level', 'Principiante'),
        'access' => pp_meta($id, 'pp_access') === 'preview' ? 'preview' : 'member',
        'tags' => array_values(array_filter(array_map('trim', explode("\n", (string) pp_meta($id, 'pp_tags'))))),
        'disciplines' => (array) pp_meta($id, 'pp_disciplines', []), 'goals' => (array) pp_meta($id, 'pp_goals', []),
        'image' => pp_image($id, 'pp_image'), 'imageAlt' => pp_meta($id, 'pp_image_alt', get_the_title($post)),
        'accent' => pp_meta($id, 'pp_accent', 'blue'),
    ];
}
function pp_published($type) { return get_posts(['post_type' => $type, 'post_status' => 'publish', 'has_password' => false, 'numberposts' => -1, 'orderby' => 'menu_order ID', 'order' => 'ASC']); }
function pp_benefit_available($id) {
    $until = (string) pp_meta($id, 'pp_valid_until');
    $today = wp_date('Ymd');
    $until = str_replace('-', '', $until);
    return (bool) pp_meta($id, 'pp_benefit_active', false) && (!$until || $until >= $today);
}
function pp_catalog() {
    $videos = array_map('pp_video_data', pp_published('pp_video'));
    $courses = [];
    foreach (pp_published('pp_course') as $post) {
        $lessons = [];
        foreach ((array) pp_meta($post->ID, 'pp_course_lessons', []) as $id) {
            $video = get_post((int) $id);
            if ($video && $video->post_type === 'pp_video' && $video->post_status === 'publish' && $video->post_password === '') {
                $lessons[] = pp_video_data($video);
            }
        }
        $courses[] = ['id' => (string) $post->ID, 'title' => get_the_title($post), 'subtitle' => pp_meta($post->ID, 'pp_subtitle'), 'category' => pp_meta($post->ID, 'pp_category'), 'level' => pp_meta($post->ID, 'pp_course_level', 'Principiante'), 'image' => pp_image($post->ID, 'pp_course_image'), 'imageAlt' => get_the_title($post), 'lessons' => $lessons];
    }
    $partners = [];
    foreach (pp_published('pp_partner') as $post) {
        $partners[] = ['id' => (string) $post->ID, 'name' => get_the_title($post), 'description' => (string) pp_meta($post->ID, 'pp_partner_description'), 'url' => esc_url_raw(pp_meta($post->ID, 'pp_partner_url')), 'logo' => pp_image($post->ID, 'pp_partner_logo', '')];
    }
    $benefits = [];
    foreach (pp_published('pp_benefit') as $post) {
        $partner = get_post((int) pp_meta($post->ID, 'pp_partner'));
        if (!pp_benefit_available($post->ID) || !$partner || $partner->post_type !== 'pp_partner' || $partner->post_status !== 'publish' || $partner->post_password !== '') { continue; }
        $benefits[] = ['id' => (string) $post->ID, 'title' => get_the_title($post), 'partnerId' => (string) $partner->ID, 'partnerName' => get_the_title($partner), 'description' => (string) pp_meta($post->ID, 'pp_benefit_description'), 'conditions' => (string) pp_meta($post->ID, 'pp_conditions'), 'validUntil' => (string) pp_meta($post->ID, 'pp_valid_until')];
    }
    return ['videos' => $videos, 'courses' => $courses, 'partners' => $partners, 'benefits' => $benefits, 'webinars' => pp_webinars(), 'home' => pp_home_data()];
}
function pp_content_detail($request) {
    $posts = get_posts(['post_type' => 'pp_video', 'post_status' => 'publish', 'has_password' => false, 'name' => $request['slug'], 'numberposts' => 1]);
    if (!$posts) { return pp_error('not_found', 'Contenuto non trovato.', 404); }
    $post = $posts[0];
    $public = pp_meta($post->ID, 'pp_access') === 'preview';
    $user = pp_session_user($request);
    if (!$public && (is_wp_error($user) || !pp_member_active($user->ID))) { return pp_error('membership_required', 'Questo contenuto richiede un Pass attivo.', 403); }
    return ['text' => (string) pp_meta($post->ID, 'pp_member_text')];
}
function pp_redeem_benefit($request) {
    $user = pp_session_user($request);
    if (is_wp_error($user)) { return $user; }
    if (!pp_member_active($user->ID)) { return pp_error('membership_required', 'È necessario un Pass attivo.', 403); }
    $post = get_post((int) $request['id']);
    $partner = $post ? get_post((int) pp_meta($post->ID, 'pp_partner')) : null;
    if (!$post || $post->post_type !== 'pp_benefit' || $post->post_status !== 'publish' || $post->post_password !== '' || !pp_benefit_available($post->ID) || !$partner || $partner->post_type !== 'pp_partner' || $partner->post_status !== 'publish' || $partner->post_password !== '') {
        return pp_error('not_found', 'Vantaggio non disponibile.', 404);
    }
    return ['code' => (string) pp_meta($post->ID, 'pp_benefit_code'), 'url' => esc_url_raw(pp_meta($post->ID, 'pp_redemption_url'))];
}
