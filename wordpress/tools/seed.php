<?php
// Run only with PHP CLI: php seed.php /absolute/wordpress/path /absolute/catalog.json
if (PHP_SAPI !== 'cli' || empty($argv[1]) || empty($argv[2])) { exit(1); }
require rtrim($argv[1], '/') . '/wp-load.php';
if (wp_get_environment_type() !== 'local' || !function_exists('pp_catalog')) { fwrite(STDERR, "Local plugin required\n"); exit(1); }
$data = json_decode(file_get_contents($argv[2]), true);
if (!isset($data['videos'], $data['courses'])) { fwrite(STDERR, "Invalid catalog\n"); exit(1); }
function pp_seed_post($type, $key, $title, $slug, $excerpt, $meta) {
    $existing = get_posts(['post_type' => $type, 'post_status' => 'any', 'meta_key' => '_pp_seed_id', 'meta_value' => $key, 'numberposts' => 1]);
    if ($existing) { return $existing[0]->ID; }
    $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_excerpt' => $excerpt], true);
    if (is_wp_error($id)) { throw new Exception($id->get_error_message()); }
    update_post_meta($id, '_pp_seed_id', $key);
    foreach ($meta as $name => $value) {
        update_post_meta($id, $name, $value);
        if ($name !== 'pp_legacy_image') { update_post_meta($id, '_' . $name, 'field_' . $name); }
    }
    return $id;
}
foreach ($data['videos'] as $v) {
    pp_seed_post('pp_video', $v['id'], $v['title'], $v['slug'], $v['description'], [
        'pp_kind' => 'video', 'pp_eyebrow' => $v['eyebrow'], 'pp_duration' => $v['duration'], 'pp_level' => $v['level'], 'pp_access' => $v['access'], 'pp_tags' => implode("\n", $v['tags']), 'pp_disciplines' => $v['disciplines'], 'pp_goals' => $v['goals'], 'pp_legacy_image' => $v['image'], 'pp_image_alt' => $v['imageAlt'], 'pp_accent' => $v['accent'],
    ]);
}
foreach ($data['courses'] as $c) {
    $lessons = [];
    foreach ($c['lessons'] as $i => $lesson) {
        $lessons[] = pp_seed_post('pp_video', $c['id'] . '-lesson-' . $i, $lesson['title'], sanitize_title($lesson['title']), '', [
            'pp_kind' => 'lesson', 'pp_eyebrow' => $c['title'], 'pp_duration' => $lesson['duration'], 'pp_level' => $c['level'], 'pp_access' => $lesson['access'], 'pp_legacy_image' => $c['image'], 'pp_image_alt' => $c['imageAlt'], 'pp_accent' => 'blue',
        ]);
    }
    pp_seed_post('pp_course', $c['id'], $c['title'], sanitize_title($c['title']), '', ['pp_subtitle' => $c['subtitle'], 'pp_category' => $c['category'], 'pp_course_level' => $c['level'], 'pp_legacy_image' => $c['image'], 'pp_course_lessons' => $lessons]);
}
$catalog = pp_catalog();
echo json_encode(array_map('count', $catalog)) . "\n";
