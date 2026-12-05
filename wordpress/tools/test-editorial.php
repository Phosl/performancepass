<?php
// Run against a local WordPress and the locally built Next.js site.
if (PHP_SAPI !== 'cli' || empty($argv[1])) { exit(1); }
require rtrim($argv[1], '/') . '/wp-load.php';
if (wp_get_environment_type() !== 'local') { exit(1); }
$origin = 'http://127.0.0.1:' . (int) ($argv[2] ?? 3021);
$label = 'PP test ' . bin2hex(random_bytes(5));
$posts = [];
$original = [];
$keys = ['options_pp_home_hero_title', '_options_pp_home_hero_title', 'options_pp_home_card_image', '_options_pp_home_card_image'];
foreach ($keys as $key) { $original[$key] = get_option($key, null); }
function pp_test_page($path) {
    global $origin;
    $result = wp_remote_get($origin . $path);
    if (is_wp_error($result) || wp_remote_retrieve_response_code($result) !== 200) { throw new Exception('Pagina non disponibile: ' . $path); }
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8" ?>' . wp_remote_retrieve_body($result));
    return new DOMXPath($doc);
}
function pp_test_check($value, $message) {
    if (!$value) { throw new Exception($message); }
    echo "PASS $message\n";
}
function pp_test_post($type, $suffix, $status = 'draft') {
    global $posts, $label;
    $id = wp_insert_post(['post_type' => $type, 'post_status' => $status, 'post_title' => "$label $suffix"], true);
    if (is_wp_error($id)) { throw new Exception($id->get_error_message()); }
    $posts[] = $id;
    return $id;
}
function pp_test_count($xpath, $selector) { return $xpath->query($selector)->length; }
try {
    wp_set_current_user(get_user_by('login', 'ppadmin')->ID);
    $lesson = pp_test_post('pp_video','lezione');
    update_post_meta($lesson, 'pp_kind', 'lesson');
    $webinar = pp_test_post('pp_webinar','webinar');
    update_field('field_pp_webinar_starts', '2027-01-15 17:00:00', $webinar);
    update_field('field_pp_webinar_speaker', 'Relatore di prova', $webinar);
    $partner = pp_test_post('pp_partner','partner','publish');
    $benefit = pp_test_post('pp_benefit','vantaggio');
    update_post_meta($benefit, 'pp_partner', $partner);
    update_post_meta($benefit, 'pp_benefit_active', '1');
    $content = pp_test_page('/contenuti');
    pp_test_check(!pp_test_count($content, "//*[@id='webinar' or @id='video-lezioni']//*[contains(text(),'$label')]"), 'Bozze assenti da lezioni e webinar');

    update_field('field_pp_home_hero_title', $label, 'option');
    $file = tempnam(sys_get_temp_dir(), 'pp-card');
    copy(__DIR__ . '/../performance-pass/assets/performance-pass-demo.jpg', $file);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $image = media_handle_sideload(['name' => 'pp-test-card.jpg', 'tmp_name' => $file], 0);
    if (is_wp_error($image)) { throw new Exception($image->get_error_message()); }
    update_field('field_pp_home_card_image', $image, 'option');
    update_post_meta($image, '_wp_attachment_image_alt', $label);
    foreach ([$lesson, $webinar, $benefit] as $id) { wp_update_post(['ID' => $id, 'post_status' => 'publish']); }
    $home = pp_test_page('/');
    pp_test_check(trim($home->evaluate('string(//h1)')) === $label, 'Titolo salvato in ACF presente nella home');
    pp_test_check($home->evaluate("string(//figure//img[@alt='$label']/@src)") === wp_get_attachment_url($image), 'Card sostituita da Media e testo alternativo pubblicati');
    pp_test_check(pp_test_count($home, "//a[@href='/vantaggi#vantaggio-$benefit']") && pp_test_count($home, "//a[@href='/contenuti#webinar']"), 'Link reali a vantaggio e webinar in home');
    $content = pp_test_page('/contenuti');
    pp_test_check(pp_test_count($content, "//*[@id='video-lezioni']//a[text()='$label lezione']"), 'Lezione pubblicata visibile anche fuori da un corso');
    pp_test_check(pp_test_count($content, "//*[@id='webinar']//h3[text()='$label webinar']") && pp_test_count($content, "//*[@id='webinar']//time[starts-with(@datetime,'2027-01-15T17:00:00')]"), 'Webinar pubblicato con data e ora WordPress');
    pp_test_check(pp_test_count(pp_test_page('/vantaggi'), "//*[@id='vantaggio-$benefit']"), 'Vantaggio disponibile nella pagina dedicata');
    wp_update_post(['ID' => $webinar, 'post_password' => 'test-only']);
    pp_test_check(!pp_test_count(pp_test_page('/contenuti'), "//*[@id='webinar']//h3[text()='$label webinar']"), 'Webinar protetto da password escluso dal catalogo pubblico');
    update_post_meta($benefit, 'pp_valid_until', '20000101');
    wp_update_post(['ID' => $webinar, 'post_status' => 'draft']);
    wp_update_post(['ID' => $lesson, 'post_status' => 'draft']);
    $content = pp_test_page('/contenuti');
    pp_test_check(!pp_test_count($content, "//*[@id='webinar' or @id='video-lezioni']//*[contains(text(),'$label')]"), 'Lezione e webinar ritirati scompaiono');
    pp_test_check(!pp_test_count(pp_test_page('/'), "//a[@href='/vantaggi#vantaggio-$benefit']") && !pp_test_count(pp_test_page('/vantaggi'), "//*[@id='vantaggio-$benefit']"), 'Offerta scaduta esclusa da home e vantaggi');
} finally {
    foreach ($original as $key => $value) {
        if ($value === null) { delete_option($key); } else { update_option($key, $value); }
    }
    foreach ($posts as $id) { wp_delete_post($id, true); }
    if (isset($image) && is_int($image)) { wp_delete_attachment($image, true); }
}
