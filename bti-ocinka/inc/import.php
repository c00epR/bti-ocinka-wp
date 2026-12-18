<?php
/**
 * Автоімпорт: при активації теми створює всі сторінки з data/pages.json,
 * ставить головну, сторінку блогу, ЧПУ та базові налаштування.
 * Повторний запуск безпечний: існуючі сторінки не перезаписуються.
 * Вручну: «Інструменти → Імпорт сторінок БТІ».
 */
if (!defined('ABSPATH')) exit;

add_action('after_switch_theme', function () {
    if (!get_option('bti_imported')) bti_run_import();
});

add_action('admin_menu', function () {
    add_management_page('Імпорт сторінок БТІ', 'Імпорт сторінок БТІ', 'manage_options', 'bti-import', function () {
        echo '<div class="wrap"><h1>Імпорт сторінок БТІ</h1>';
        if (isset($_POST['bti_import']) && check_admin_referer('bti_import')) {
            $r = bti_run_import(!empty($_POST['update_meta']));
            printf('<div class="notice notice-success"><p>Готово. Створено: %d, оновлено полів: %d, пропущено (вже були): %d.</p></div>', $r['created'], $r['updated'], $r['skipped']);
        }
        echo '<p>Створює відсутні сторінки послуг із вбудованого набору. Існуючі сторінки та їхні тексти не змінюються.</p><form method="post">';
        wp_nonce_field('bti_import');
        echo '<p><label><input type="checkbox" name="update_meta" value="1"> Також заповнити <b>порожні</b> поля (ціна, FAQ тощо) в існуючих сторінках</label></p>';
        echo '<p><button class="button button-primary" name="bti_import" value="1">Запустити імпорт</button></p></form></div>';
    });
});

function bti_run_import(bool $fill_empty = false): array {
    $file = BTI_DIR . '/data/pages.json';
    $res = ['created' => 0, 'updated' => 0, 'skipped' => 0];
    if (!is_readable($file)) return $res;
    $data = json_decode(file_get_contents($file), true);
    if (!$data) return $res;

    $ids = [];   // url → ID
    $blog_url = '/blog/';

    foreach ($data['pages'] as $p) {
        $is_post = $p['kind'] === 'article';
        $slug    = basename(rtrim($p['url'], '/'));
        $meta = bti_page_meta($p);

        if ($is_post) {
            $existing = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1]);
            if ($existing) { $res['skipped']++; $id = $existing[0]->ID; }
            else {
                // Статті без тексту — чернетки з планом, щоб не публікувати порожні сторінки
                $content = "<!-- wp:paragraph --><p><strong>Чернетка.</strong> " . esc_html($p['lead'] ?? '') . "</p><!-- /wp:paragraph -->\n"
                         . "<!-- wp:list {\"ordered\":true} --><ol><li>Коротка відповідь (2–3 речення, під featured snippet)</li><li>Деталі й нюанси</li><li>Приклад із цифрами</li><li>Що робити далі + посилання на послугу</li></ol><!-- /wp:list -->";
                $id = wp_insert_post(['post_type' => 'post', 'post_status' => 'draft', 'post_title' => $p['h1'], 'post_name' => $slug, 'post_content' => $content, 'menu_order' => $p['order']]);
                $res['created']++;
            }
        } else {
            $parent = $p['parent'] ? ($ids[$p['parent']] ?? 0) : 0;
            $existing = get_page_by_path(trim($p['url'], '/'), OBJECT, 'page');
            if ($existing) { $res['skipped']++; $id = $existing->ID; }
            else {
                $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['h1'], 'post_name' => $slug,
                    'post_parent' => $parent, 'menu_order' => $p['order'], 'post_content' => '', 'comment_status' => 'closed']);
                $res['created']++;
            }
            $ids[$p['url']] = $id;
        }
        if (!$id || is_wp_error($id)) continue;
        foreach ($meta as $k => $v) {
            $cur = get_post_meta($id, '_bti_' . $k, true);
            if ($cur === '' || $cur === false) {
                if ($v !== '' && ($fill_empty || !metadata_exists('post', $id, '_bti_' . $k))) { update_post_meta($id, '_bti_' . $k, $v); $res['updated']++; }
            }
        }
    }

    // Головна
    $front = (int)get_option('page_on_front');
    if (!$front || !get_post($front)) {
        $front = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Головна', 'post_name' => 'golovna', 'post_content' => '']);
        update_post_meta($front, '_bti_kind', 'home');
    }
    update_option('show_on_front', 'page');
    update_option('page_on_front', $front);
    if (!empty($ids[$blog_url])) update_option('page_for_posts', $ids[$blog_url]);

    // Прибрати демо-контент свіжого WordPress
    foreach ([['sample-page', 'page'], ['hello-world', 'post']] as [$s, $t]) {
        $demo = get_page_by_path($s, OBJECT, $t);
        if ($demo && in_array($demo->post_status, ['publish', 'draft'], true)) wp_trash_post($demo->ID);
    }
    // Наша сторінка конфіденційності замість стандартної чернетки
    if (!empty($ids['/privacy/'])) {
        $wp_priv = (int)get_option('wp_page_for_privacy_policy');
        if ($wp_priv && $wp_priv !== $ids['/privacy/'] && get_post_status($wp_priv) === 'draft') wp_trash_post($wp_priv);
        update_option('wp_page_for_privacy_policy', $ids['/privacy/']);
    }

    // Базові налаштування
    update_option('permalink_structure', '/blog/%postname%/');
    update_option('default_comment_status', 'closed');
    update_option('default_ping_status', 'closed');
    update_option('blogname', bti_opt('brand'));
    update_option('blogdescription', 'Оцінка нерухомості та послуги БТІ в Києві');
    update_option('timezone_string', 'Europe/Kyiv');
    update_option('date_format', 'd.m.Y');
    update_option('posts_per_page', 12);
    if ($cat = get_category(1)) wp_update_term(1, 'category', ['name' => 'Статті', 'slug' => 'statti']);

    bti_apply_content();
    bti_hide_pages($data['hide'] ?? []);
    flush_rewrite_rules();
    update_option('bti_imported', time());
    update_option('bti_data_version', (int)($data['version'] ?? 1));
    update_option('bti_redirects', $data['redirects'] ?? []);
    return $res;
}


/** Поля сторінки у вигляді, в якому вони лежать у post meta */
function bti_page_meta(array $p): array {
    return [
        'kind' => $p['kind'], 'h1' => $p['h1'], 'title' => $p['title'], 'desc' => $p['desc'], 'lead' => $p['lead'] ?? '',
        'price' => $p['price'] ?? '', 'term' => $p['term'] ?? '',
        'when' => implode("\n", $p['when'] ?? []), 'docs' => implode("\n", $p['docs'] ?? []),
        'faq' => implode("\n\n", array_map(fn($f) => $f[0] . "\n" . $f[1], $p['faq'] ?? [])),
        'kw' => implode(', ', $p['kw'] ?? []),
    ];
}

/* =====================================================================
 * Оновлення даних на вже працюючому сайті (нова версія data/pages.json).
 * Запускається один раз після деплою, коли version у pages.json більша
 * за збережену. Поле оновлюється, лише якщо в адмінці воно не змінювалось
 * (дорівнює значенню з попередньої версії, data/pages-v1.json) — правки
 * клієнта не затираються. Прибрані сторінки йдуть у кошик з 301-редиректом.
 * ===================================================================== */
add_action('init', function () {
    if (!get_option('bti_imported')) return;
    $file = BTI_DIR . '/data/pages.json';
    if (!is_readable($file)) return;
    $head = json_decode(file_get_contents($file), true);
    $ver = (int)($head['version'] ?? 1);
    if ($ver <= (int)get_option('bti_data_version', 1)) return;
    if (get_transient('bti_migrating')) return;
    set_transient('bti_migrating', 1, 120);
    $log = bti_migrate_data($head);
    update_option('bti_migration_log', ['time' => time(), 'version' => $ver] + $log, false);
    update_option('bti_data_version', $ver);
    delete_transient('bti_migrating');
}, 20);

function bti_norm(string $v): string { return trim(str_replace("\r\n", "\n", $v)); }

function bti_migrate_data(array $new): array {
    $log = ['updated' => [], 'kept' => [], 'created' => [], 'trashed' => []];
    $prev_file = BTI_DIR . '/data/pages-v1.json';
    $prev = is_readable($prev_file) ? json_decode(file_get_contents($prev_file), true) : ['pages' => []];
    $old = [];
    foreach ($prev['pages'] as $p) $old[$p['url']] = $p;

    foreach ($new['pages'] as $p) {
        if ($p['kind'] === 'article') continue;
        $o = $old[$p['url']] ?? null;
        $page = get_page_by_path(trim($p['url'], '/'), OBJECT, 'page');
        if (!$page) {
            if ($o) continue;   // сторінку видалили в адмінці навмисно — не відновлюємо
            $parent = $p['parent'] ? get_page_by_path(trim($p['parent'], '/'), OBJECT, 'page') : null;
            $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['h1'],
                'post_name' => basename(rtrim($p['url'], '/')), 'post_parent' => $parent ? $parent->ID : 0,
                'menu_order' => $p['order'], 'post_content' => '', 'comment_status' => 'closed']);
            if ($id && !is_wp_error($id)) {
                foreach (bti_page_meta($p) as $k => $v) if ($v !== '') update_post_meta($id, '_bti_' . $k, $v);
                $log['created'][] = $p['url'];
            }
            continue;
        }
        $nm = bti_page_meta($p);
        $om = $o ? bti_page_meta($o) : [];
        foreach ($nm as $k => $v) {
            $cur = bti_norm((string)get_post_meta($page->ID, '_bti_' . $k, true));
            if ($cur === bti_norm($v)) continue;
            if ($cur === '' || ($o && $cur === bti_norm($om[$k]))) {
                update_post_meta($page->ID, '_bti_' . $k, $v);
                $log['updated'][] = $p['url'] . ' ' . $k;
            } else {
                $log['kept'][] = $p['url'] . ' ' . $k;   // змінено в адмінці — лишаємо як є
            }
        }
        $upd = ['ID' => $page->ID];
        if ($o && $page->post_title === $o['h1'] && $p['h1'] !== $o['h1']) $upd['post_title'] = $p['h1'];
        if ((int)$page->menu_order !== (int)$p['order'] && (!$o || (int)$page->menu_order === (int)$o['order'])) $upd['menu_order'] = $p['order'];
        if (count($upd) > 1) wp_update_post($upd);
    }

    foreach ($new['redirects'] ?? [] as $from => $to) {
        $is_post = str_starts_with($from, '/blog/');
        $obj = $is_post
            ? (get_posts(['name' => basename(rtrim($from, '/')), 'post_type' => 'post', 'post_status' => ['draft', 'publish'], 'numberposts' => 1])[0] ?? null)
            : get_page_by_path(trim($from, '/'), OBJECT, 'page');
        if ($obj && in_array($obj->post_status, ['publish', 'draft'], true)) {
            wp_trash_post($obj->ID);
            $log['trashed'][] = $from;
        }
    }
    update_option('bti_redirects', $new['redirects'] ?? []);
    $log['content'] = bti_apply_content();
    $log['hidden'] = bti_hide_pages($new['hide'] ?? []);

    // Опис головної для Google — якщо не змінювали в «Сайт БТІ»
    $s = get_option('bti_settings', []);
    $old_desc = 'Технічний паспорт на квартиру, будинок, гараж, нежитлове приміщення від 1200 грн за 3 дні з виїздом інженера та внесенням в ЄДЕССБ. Оцінка майна для нотаріуса за 1 день. Київ і область.';
    if (is_array($s) && ($s['home_desc'] ?? '') === $old_desc) { $s['home_desc'] = bti_defaults()['home_desc']; update_option('bti_settings', $s); }
    // Рейтинг Google — оновлюємо, якщо в налаштуваннях ще старі цифри
    $s = get_option('bti_settings', []);
    if (is_array($s) && ($s['rating_value'] ?? '') === '4.6' && ($s['rating_count'] ?? '') === '11') {
        $s['rating_value'] = bti_defaults()['rating_value']; $s['rating_count'] = bti_defaults()['rating_count']; update_option('bti_settings', $s);
    }

    flush_rewrite_rules(false);
    if (function_exists('bti_purge_cache')) bti_purge_cache();
    return $log;
}

/* 301 з прибраних сторінок на найближчі актуальні */
add_action('template_redirect', function () {
    if (!is_404()) return;
    $map = get_option('bti_redirects', []);
    if (!$map) return;
    $path = trailingslashit(wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (isset($map[$path])) { wp_safe_redirect(home_url($map[$path]), 301); exit; }
}, 1);

/**
 * Тимчасово приховані сторінки (ключ "hide" у pages.json): стають чернетками,
 * а їхні адреси тимчасово (302) ведуть на вказану сторінку. Щоб повернути —
 * достатньо опублікувати сторінку в адмінці.
 */
function bti_hide_pages(array $hide): array {
    $done = [];
    foreach ($hide as $from => $to) {
        $pg = get_page_by_path(trim($from, '/'), OBJECT, 'page');
        if ($pg && $pg->post_status === 'publish') { wp_update_post(['ID' => $pg->ID, 'post_status' => 'draft']); $done[] = $from; }
    }
    update_option('bti_hidden', $hide);
    return $done;
}
add_action('template_redirect', function () {
    if (!is_404()) return;
    $map = get_option('bti_hidden', []);
    $path = trailingslashit(wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (is_array($map) && isset($map[$path])) { wp_safe_redirect(home_url($map[$path]), 302); exit; }
}, 2);


/**
 * SEO-тексти з data/content/*.html.
 * Сторінка: текст ставиться, якщо в редакторі порожньо або там наш попередній текст
 * без змін (хеші в data/content-prev.json). Правки клієнта не чіпаємо.
 * Стаття блогу (blog__slug): чернетка-заглушка отримує текст і публікується.
 */
function bti_apply_content(): array {
    $done = [];
    $prev = json_decode((string)@file_get_contents(BTI_DIR . '/data/content-prev.json'), true) ?: [];
    foreach (glob(BTI_DIR . '/data/content/*.html') ?: [] as $f) {
        $path = str_replace('__', '/', basename($f, '.html'));
        $html = trim((string)file_get_contents($f));
        if (strpos($path, 'blog/') === 0) {
            $post = get_posts(['name' => substr($path, 5), 'post_type' => 'post', 'post_status' => ['draft', 'publish', 'pending'], 'numberposts' => 1])[0] ?? null;
            if (!$post) continue;
            $cur = trim($post->post_content);
            $stub = $cur === '' || mb_strpos($cur, 'Чернетка') !== false || in_array(md5($cur), (array)($prev[$path] ?? []), true);
            if (!$stub || $cur === $html) continue;
            $upd = ['ID' => $post->ID, 'post_content' => $html];
            if ($post->post_status === 'draft') { $upd['post_status'] = 'publish'; $upd['post_date'] = current_time('mysql'); $upd['post_date_gmt'] = current_time('mysql', true); }
            wp_update_post($upd);
            bti_article_meta($post->ID, '/' . $path . '/');
        } else {
            $page = get_page_by_path($path, OBJECT, 'page');
            if (!$page) continue;
            $cur = trim($page->post_content);
            if ($cur === $html) continue;
            if ($cur !== '' && !in_array(md5($cur), (array)($prev[$path] ?? []), true)) continue;
            wp_update_post(['ID' => $page->ID, 'post_content' => $html]);
        }
        $done[] = '/' . $path . '/';
    }
    return $done;
}

/** lead/desc статті з pages.json, якщо в мета ще значення-заглушка з попередньої версії */
function bti_article_meta(int $id, string $url): void {
    static $new = null, $old = null;
    if ($new === null) {
        foreach ([['pages.json', &$new], ['pages-v1.json', &$old]] as [$file, &$dst]) {
            $dst = [];
            $j = json_decode((string)@file_get_contents(BTI_DIR . '/data/' . $file), true) ?: [];
            foreach ($j['pages'] ?? [] as $p) $dst[$p['url']] = $p;
        }
    }
    if (empty($new[$url])) return;
    foreach (['lead', 'desc'] as $k) {
        $cur = bti_norm((string)get_post_meta($id, '_bti_' . $k, true));
        $was = bti_norm((string)($old[$url][$k] ?? ''));
        if ($cur === '' || $cur === $was || mb_strpos($cur, 'Чернетка') !== false) update_post_meta($id, '_bti_' . $k, (string)$new[$url][$k]);
    }
}
