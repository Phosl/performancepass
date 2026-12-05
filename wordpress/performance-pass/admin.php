<?php
defined('ABSPATH') || exit;

function pp_admin_choice($name, $allowed) {
    $value = isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_key(wp_unslash($_GET[$name])) : '';
    return in_array($value, $allowed, true) ? $value : '';
}
function pp_admin_select($name, $label, $choices, $value) {
    echo '<label class="screen-reader-text" for="' . esc_attr($name) . '">' . esc_html($label) . '</label><select name="' . esc_attr($name) . '" id="' . esc_attr($name) . '"><option value="">' . esc_html($label) . '</option>';
    foreach ($choices as $key => $text) { echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($text) . '</option>'; }
    echo '</select>';
}
function pp_admin_member_state($id) {
    if (get_user_meta($id, 'pp_status', true) === 'suspended') { return 'suspended'; }
    if (!get_user_meta($id, 'pp_email_verified_at', true)) { return 'unverified'; }
    return pp_member_active($id) ? 'active' : 'expired';
}
function pp_admin_member_states() {
    return ['active' => 'Attivo', 'suspended' => 'Sospeso', 'expired' => 'Scaduto', 'unverified' => 'Email da verificare'];
}
function pp_admin_member_meta_query($state) {
    $status = ['key' => 'pp_status', 'value' => 'active'];
    $verified = ['key' => 'pp_email_verified_at', 'value' => '', 'compare' => '!='];
    if ($state === 'suspended') { return [['key' => 'pp_status', 'value' => 'suspended']]; }
    if ($state === 'unverified') { return [$status, ['relation' => 'OR', ['key' => 'pp_email_verified_at', 'compare' => 'NOT EXISTS'], ['key' => 'pp_email_verified_at', 'value' => '']]]; }
    if ($state === 'expired') { return [$status, $verified, ['key' => 'pp_expires_on', 'value' => wp_date('Y-m-d'), 'compare' => '<', 'type' => 'DATE']]; }
    if ($state === 'active') { return [$status, $verified, ['relation' => 'OR', ['key' => 'pp_expires_on', 'compare' => 'NOT EXISTS'], ['key' => 'pp_expires_on', 'value' => ''], ['key' => 'pp_expires_on', 'value' => wp_date('Y-m-d'), 'compare' => '>=', 'type' => 'DATE']]]; }
    return [];
}
function pp_admin_date($value) {
    if (!$value) { return 'Senza scadenza'; }
    $date = DateTimeImmutable::createFromFormat('!Ymd', str_replace('-', '', $value));
    return $date ? $date->format('d/m/Y') : 'Data non valida';
}
function pp_admin_badge($label, $positive = false) {
    return '<span class="pp-status' . ($positive ? ' pp-status--active' : '') . '">' . esc_html($label) . '</span>';
}

add_action('admin_menu', function () {
    add_menu_page('Gestione Performance Pass', 'Performance Pass', 'edit_posts', 'performance-pass', 'pp_admin_overview', 'dashicons-tickets-alt', 3);
    add_submenu_page('performance-pass', 'Panoramica', 'Panoramica', 'edit_posts', 'performance-pass', 'pp_admin_overview');
    add_submenu_page('performance-pass', 'Membri', 'Membri', 'list_users', 'users.php?role=pp_member');
}, 9);
add_filter('parent_file', function ($parent) {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'users' && (pp_admin_choice('role', ['pp_member']) || pp_admin_choice('pp_pass_status', array_keys(pp_admin_member_states())) || pp_admin_choice('pp_azzurro', ['pending', 'approved', 'rejected']))) { return 'performance-pass'; }
    return $parent;
});
add_filter('submenu_file', function ($submenu, $parent) {
    $screen = get_current_screen();
    return $parent === 'performance-pass' && $screen && $screen->id === 'users' ? 'users.php?role=pp_member' : $submenu;
}, 10, 2);
function pp_admin_overview() {
    if (!current_user_can('edit_posts')) { return; }
    echo '<div class="wrap pp-admin"><div class="pp-heading"><div><p class="pp-eyebrow">ATLETICA TV</p><h1>Gestione Performance Pass</h1><p>Contenuti, vantaggi e community in un unico posto.</p></div><a class="button" href="' . esc_url(defined('PP_FRONTEND_URL') ? PP_FRONTEND_URL : home_url()) . '" target="_blank" rel="noopener">Apri il sito</a></div><div class="pp-grid">';
    foreach (['pp_video' => ['Video e lezioni', 'I video del catalogo e le lezioni dei corsi.'], 'pp_course' => ['Corsi', 'Percorsi formativi e ordine delle lezioni.'], 'pp_webinar' => ['Webinar', 'Date, relatori e pagine degli incontri.'], 'pp_partner' => ['Partner', 'Le realtà che partecipano alla community.'], 'pp_benefit' => ['Vantaggi', 'Offerte, condizioni e scadenze.']] as $type => $copy) {
        $counts = wp_count_posts($type, 'readable');
        echo '<section class="pp-card"><h2>' . esc_html($copy[0]) . '</h2><p class="pp-count">' . (int) $counts->publish . '<span> pubblicati</span></p><p>' . esc_html($copy[1]) . '</p><p>' . (int) $counts->draft . ' bozze</p><div class="pp-actions"><a class="button" href="' . esc_url(admin_url('edit.php?post_type=' . $type)) . '">Gestisci</a><a href="' . esc_url(admin_url('post-new.php?post_type=' . $type)) . '">Aggiungi</a></div></section>';
    }
    echo '</div>';
    if (current_user_can('list_users')) {
        $members = new WP_User_Query(['role' => 'pp_member', 'fields' => 'ID', 'number' => 1, 'count_total' => true]);
        $pending = new WP_User_Query(['role' => 'pp_member', 'fields' => 'ID', 'number' => 1, 'count_total' => true, 'meta_key' => 'pp_azzurro_status', 'meta_value' => 'pending']);
        echo '<section class="pp-card pp-members"><div><h2>Membri</h2><p><strong>' . (int) $members->get_total() . '</strong> iscritti · <strong>' . (int) $pending->get_total() . '</strong> richieste Azzurro da valutare</p><p>Il Pass si attiva dopo la verifica email. La richiesta Azzurro viene valutata separatamente.</p></div><div class="pp-actions"><a class="button button-primary" href="' . esc_url(admin_url('users.php?role=pp_member')) . '">Gestisci membri</a><a href="' . esc_url(admin_url('users.php?role=pp_member&pp_azzurro=pending')) . '">Richieste Azzurro</a></div></section>';
    }
    echo '<section class="pp-card"><h2>Pubblicare un contenuto</h2><ol><li>Crea un video o una lezione: scegli se il contenuto è pubblico o riservato ai membri.</li><li>Per un corso, aggiungi le lezioni e trascinale nell’ordine desiderato.</li><li>Per un vantaggio, collega un partner pubblicato, compila le condizioni e attiva l’offerta.</li></ol><p>Le bozze rimangono nel pannello. I contenuti pubblicati compaiono sul sito al successivo caricamento.</p></section></div>';
}
add_action('wp_dashboard_setup', function () {
    if (!current_user_can('edit_posts')) { return; }
    wp_add_dashboard_widget('pp_dashboard', 'Performance Pass', function () {
        echo '<p>Gestisci contenuti, corsi, partner e vantaggi dalla panoramica dedicata.</p><p><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=performance-pass')) . '">Apri Performance Pass</a></p>';
    }, null, null, 'normal', 'high');
});
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ($screen && ($screen->id === 'toplevel_page_performance-pass' || strpos((string) $screen->post_type, 'pp_') === 0 || in_array($screen->id, ['users', 'user-edit', 'profile'], true))) {
        wp_enqueue_style('performance-pass-admin', plugins_url('admin.css', __FILE__), [], (string) filemtime(__DIR__ . '/admin.css'));
    }
});

foreach (['pp_video', 'pp_course', 'pp_partner', 'pp_benefit'] as $type) {
    add_filter('manage_' . $type . '_posts_columns', function ($columns) use ($type) {
        $extra = ['pp_video' => ['pp_kind' => 'Tipo', 'pp_access' => 'Accesso', 'pp_duration' => 'Durata'], 'pp_course' => ['pp_lessons' => 'Lezioni'], 'pp_partner' => ['pp_website' => 'Sito'], 'pp_benefit' => ['pp_partner_name' => 'Partner', 'pp_availability' => 'Disponibilità', 'pp_until' => 'Scadenza']];
        $date = $columns['date'] ?? 'Data'; unset($columns['date']);
        return array_merge($columns, $extra[$type], ['date' => $date]);
    });
    add_action('manage_' . $type . '_posts_custom_column', function ($column, $id) {
        if ($column === 'pp_kind') { echo pp_meta($id, 'pp_kind', 'video') === 'lesson' ? 'Lezione' : 'Video'; }
        if ($column === 'pp_access') { echo pp_admin_badge(pp_meta($id, 'pp_access') === 'preview' ? 'Pubblico' : 'Membri'); }
        if ($column === 'pp_duration') { echo (int) pp_meta($id, 'pp_duration') . ' min'; }
        if ($column === 'pp_lessons') { echo count((array) pp_meta($id, 'pp_course_lessons', [])); }
        if ($column === 'pp_website') { $url = esc_url(pp_meta($id, 'pp_partner_url')); echo $url ? '<a href="' . $url . '" target="_blank" rel="noopener">Apri sito</a>' : '—'; }
        if ($column === 'pp_partner_name') { $partner = get_post((int) pp_meta($id, 'pp_partner')); echo esc_html($partner && $partner->post_type === 'pp_partner' ? get_the_title($partner) : 'Da collegare'); }
        if ($column === 'pp_until') { echo esc_html(pp_admin_date((string) pp_meta($id, 'pp_valid_until'))); }
        if ($column === 'pp_availability') {
            $partner = get_post((int) pp_meta($id, 'pp_partner'));
            $published = get_post_status($id) === 'publish' && get_post_field('post_password', $id) === '';
            $ready = $published && pp_benefit_available($id) && $partner && $partner->post_type === 'pp_partner' && $partner->post_status === 'publish' && $partner->post_password === '';
            $label = !$published ? 'Da pubblicare' : (!pp_meta($id, 'pp_benefit_active', false) ? 'Disattivato' : (!pp_benefit_available($id) ? 'Scaduto' : ($ready ? 'Disponibile' : 'Partner da pubblicare')));
            echo pp_admin_badge($label, $ready);
        }
    }, 10, 2);
}
add_action('restrict_manage_posts', function ($type, $which) {
    if ($type !== 'pp_video' || $which !== 'top') { return; }
    pp_admin_select('pp_kind', 'Tutti i tipi', ['video' => 'Video', 'lesson' => 'Lezioni'], pp_admin_choice('pp_kind', ['video', 'lesson']));
    pp_admin_select('pp_access', 'Tutti gli accessi', ['preview' => 'Pubblico', 'member' => 'Membri'], pp_admin_choice('pp_access', ['preview', 'member']));
}, 10, 2);
add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'pp_video') { return; }
    $meta = [];
    foreach (['pp_kind' => ['video', 'lesson'], 'pp_access' => ['preview', 'member']] as $key => $allowed) {
        $value = pp_admin_choice($key, $allowed); if ($value) { $meta[] = ['key' => $key, 'value' => $value]; }
    }
    if ($meta) { $query->set('meta_query', array_merge(['relation' => 'AND'], $meta, $query->get('meta_query') ? [$query->get('meta_query')] : [])); }
});
add_filter('manage_users_columns', function ($columns) {
    return array_merge($columns, ['pp_number' => 'Numero Pass', 'pp_state' => 'Stato Pass', 'pp_expires' => 'Scadenza', 'pp_azzurro' => 'Azzurro']);
});
add_filter('manage_users_custom_column', function ($value, $column, $id) {
    $user = get_userdata($id);
    if (!$user || !in_array('pp_member', $user->roles, true)) { return $value; }
    if ($column === 'pp_number') { return esc_html(get_user_meta($id, 'pp_member_number', true)); }
    if ($column === 'pp_state') { $state = pp_admin_member_state($id); return pp_admin_badge(pp_admin_member_states()[$state], $state === 'active'); }
    if ($column === 'pp_expires') { return esc_html(pp_admin_date((string) get_user_meta($id, 'pp_expires_on', true))); }
    if ($column === 'pp_azzurro') { $labels = ['pending' => 'Da valutare', 'approved' => 'Approvato', 'rejected' => 'Non approvato']; return esc_html($labels[get_user_meta($id, 'pp_azzurro_status', true)] ?? '—'); }
    return $value;
}, 10, 3);
add_action('restrict_manage_users', function ($which) {
    if ($which !== 'top' || !current_user_can('list_users')) { return; }
    pp_admin_select('pp_pass_status', 'Tutti gli stati Pass', pp_admin_member_states(), pp_admin_choice('pp_pass_status', array_keys(pp_admin_member_states())));
    pp_admin_select('pp_azzurro', 'Tutte le richieste Azzurro', ['pending' => 'Da valutare', 'approved' => 'Approvate', 'rejected' => 'Non approvate'], pp_admin_choice('pp_azzurro', ['pending', 'approved', 'rejected']));
    submit_button('Filtra membri', 'secondary', 'pp_filter', false);
});
add_filter('users_list_table_query_args', function ($args) {
    if (!current_user_can('list_users')) { return $args; }
    $state = pp_admin_choice('pp_pass_status', array_keys(pp_admin_member_states()));
    $azzurro = pp_admin_choice('pp_azzurro', ['pending', 'approved', 'rejected']);
    if (!$state && !$azzurro) { return $args; }
    $meta = pp_admin_member_meta_query($state);
    if ($azzurro) { $meta[] = ['key' => 'pp_azzurro_status', 'value' => $azzurro]; }
    $args['role'] = 'pp_member';
    $args['meta_query'] = array_merge(['relation' => 'AND'], $meta, empty($args['meta_query']) ? [] : [$args['meta_query']]);
    return $args;
});

add_filter('acf/prepare_field', function ($field) {
    $name = $field['_name'] ?? $field['name'] ?? '';
    $half = ['pp_kind', 'pp_access', 'pp_duration', 'pp_level', 'pp_image', 'pp_image_alt', 'pp_disciplines', 'pp_goals', 'pp_category', 'pp_course_level', 'pp_partner', 'pp_benefit_active', 'pp_valid_until', 'pp_member_number', 'pp_status', 'pp_expires_on', 'pp_email_verified_at'];
    if (in_array($name, $half, true) && empty($field['wrapper']['width'])) { $field['wrapper']['width'] = '50'; }
    $help = [
        'pp_access' => 'Pubblico: chiunque può leggere la lezione. Membri: occorre un Pass attivo e un’email verificata.',
        'pp_kind' => 'Video: appare nel catalogo generale. Lezione: si usa nei corsi senza duplicare la scheda nel catalogo.',
        'pp_member_text' => 'Il testo segue la scelta Accesso. I file della libreria media sono pubblici: i filmati premium richiedono un servizio di riproduzione protetto.',
        'pp_course_lessons' => 'Cerca e seleziona i contenuti, poi trascinali nella colonna destra per ordinarli. Sul sito compaiono solo le lezioni pubblicate; l’accesso si imposta su ciascuna lezione.',
        'pp_expires_on' => 'Lascia vuoto per un Pass senza scadenza. La validità include il giorno selezionato.',
        'pp_status' => 'La sospensione blocca i contenuti riservati. Riattivare il Pass non sostituisce la verifica email e non rimuove un’eventuale scadenza.',
        'pp_benefit_active' => 'Per apparire sul sito, anche il vantaggio e il partner devono essere pubblicati e la scadenza non deve essere superata.',
        'pp_benefit_code' => 'Riservato ai membri attivi. Non inserirlo nella descrizione pubblica o nelle condizioni.',
        'pp_redemption_url' => 'Link riservato ai membri attivi. Usa il sito del partner per i collegamenti pubblici.',
        'pp_valid_until' => 'Lascia vuoto se non c’è scadenza. Il vantaggio resta disponibile fino a questo giorno incluso.',
    ];
    if (isset($help[$name])) { $field['instructions'] = $help[$name]; }
    if ($name === 'pp_member_text') { $field['label'] = 'Testo della lezione'; $field['rows'] = 12; }
    return $field;
});
add_filter('acf/fields/relationship/result/key=field_pp_course_lessons', function ($title, $post) {
    return $title . ' — ' . (pp_meta($post->ID, 'pp_kind', 'video') === 'lesson' ? 'Lezione' : 'Video') . ' · ' . (pp_meta($post->ID, 'pp_access') === 'preview' ? 'Pubblico' : 'Membri');
}, 10, 2);
