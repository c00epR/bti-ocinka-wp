<?php
/**
 * Головна. Розмітка — у parts/home-body.html (той самий дизайн, що й статична версія).
 * Відгуки й посилання підставляються з налаштувань і сторінок.
 * Якщо в редакторі сторінки «Головна» додати текст — він виведеться окремим блоком перед заявкою.
 */
if (!defined('ABSPATH')) exit;
get_header();

$html = file_get_contents(BTI_DIR . '/parts/home-body.html');
$html = preg_replace_callback('/\{\{H\}\}(\/[^"#]*)/', function ($m) {
    $path = trim($m[1], '/');
    return $path === '' ? home_url('/') : bti_url($path);
}, $html);
$html = str_replace('{{T}}', BTI_URI . '/assets', $html);
// швидкий розрахунок техпаспорта і прайс — з тих самих полів, що й сторінки послуг
$html = str_replace(['{{HERO_CALC}}', '{{SERVICES_PANELS}}'], [bti_home_hero_calc(), bti_home_services()], $html);
// відгуки — з налаштувань
$html = preg_replace('#(<section id="reviews"[^>]*>\s*<div class="wrap">).*?(</div>\s*</section>)#s',
    '$1' . bti_reviews_block(3, 'Що кажуть клієнти', 'rev-h') . '<p style="margin-top:22px"><a href="' . esc_url(bti_url('vidhuky')) . '">Усі відгуки →</a></p>$2', $html, 1);
// телефон — з налаштувань
$html = str_replace(['+380675034612', '+38 (067) 503-46-12'], [bti_opt('phone_raw'), bti_opt('phone')], $html);
echo $html;

while (have_posts()) { the_post();
    if (trim(get_the_content()) !== '') {
        echo '<section class="sec"><div class="wrap content">'; the_content(); echo '</div></section>';
    }
}
get_footer();

function bti_home_hero_calc(): string {
    $map = ['na-kvartyru' => ['Квартира', 'на квартиру'], 'na-budynok' => ['Будинок', 'на будинок'], 'na-harazh' => ['Гараж', 'на гараж'],
            'na-nezhytlove-prymishchennya' => ['Нежитлове', 'на нежитлове'], 'na-dachu' => ['Дача', 'на дачу'], 'terminovo' => ['Терміново', 'терміново']];
    $by = [];
    foreach (bti_children(bti_page('bti/tehpasport')) as $p) $by[$p->post_name] = bti_data($p);
    $chips = ''; $first = null;
    foreach ($map as $slug => [$label, $name]) {
        if (empty($by[$slug]['price'])) continue;
        $d = $by[$slug];
        $term = str_replace([' робочих', ' робочого', ' робочий'], '', $d['term']);
        $first = $first ?? ['price' => $d['price'], 'term' => $term];
        $chips .= sprintf('          <button class="chip" aria-pressed="%s" data-price="%s" data-term="%s" data-name="%s">%s</button>' . "\n",
            $chips === '' ? 'true' : 'false', esc_attr($d['price']), esc_attr($term), esc_attr($name), esc_html($label));
    }
    if (!$first) return '';
    return '        <div class="chips" role="group" aria-label="Тип об\'єкта">' . "\n" . $chips . '        </div>
        <div class="result">
          <div><small>Вартість</small><strong class="price" id="r-price">' . esc_html($first['price']) . '</strong></div>
          <div><small>Готовність</small><strong id="r-term">' . esc_html($first['term']) . '</strong></div>
        </div>' . "\n";
}

function bti_home_services(): string {
    $grp = bti_bti_groups();
    $block = fn(string $title, array $ps, string $cap) => '<h3 class="svc-sub">' . esc_html($title) . '</h3>' . bti_price_table($ps, $cap);
    $bti = '<div class="panel" id="p-bti">'
         . $block('Технічний паспорт', bti_children(bti_page('bti/tehpasport')), 'Ціни на технічний паспорт')
         . $block('Довідки та висновки', $grp['dovidky'], 'Ціни на довідки та висновки')
         . $block('Будівництво, введення в експлуатацію, реєстрація', $grp['budivnytstvo'], 'Ціни на супровід будівництва')
         . '<div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;align-items:center"><a class="btn btn-primary" href="' . esc_url(bti_url('bti/tehpasport')) . '">Усі види техпаспортів</a>'
         . '<span style="color:var(--ink-2);font-size:15px">Виїзд інженера на замір — по Києву та області</span></div></div>';
    $oc = array_filter(bti_children(bti_page('ocinka')), fn($p) => !bti_is_intent($p));
    $ocinka = '<div class="panel" id="p-ocinka" hidden>' . bti_cards($oc) . file_get_contents(BTI_DIR . '/parts/home-ocinka-note.html') . '</div>';
    return $bti . $ocinka;
}
