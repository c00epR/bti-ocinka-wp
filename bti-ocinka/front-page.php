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
$html = str_replace(['{{ART_FLAT}}', '{{ICO_FLAT}}', '{{ICO_DOC}}', '{{ICO_HOUSE}}', '{{ICO_LAND}}'], [bti_art('bti/tehpasport'), bti_icon('kvartyr'), bti_icon('doc'), bti_icon('budynok'), bti_icon('adres')], $html);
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
    $col = function (string $title, string $ico_path, array $ps, string $more_url, string $more) {
        $rows = '';
        foreach ($ps as $p) {
            $x = bti_data($p);
            if (!$x['price']) continue;
            $rows .= sprintf('<li><a href="%s"><span>%s</span><b>%s</b></a></li>', esc_url(get_permalink($p)), esc_html($x['h1']), esc_html($x['price']));
        }
        return '<div class="svc-col"><div class="svc-head">' . bti_icon($ico_path) . '<h3>' . esc_html($title) . '</h3></div><ul class="svc-list">' . $rows . '</ul>'
             . '<a class="svc-more" href="' . esc_url($more_url) . '">' . esc_html($more) . '</a></div>';
    };
    $bti = '<div class="panel" id="p-bti"><div class="svc-cols">'
         . $col('Технічний паспорт', 'bti/tehpasport', bti_children(bti_page('bti/tehpasport')), bti_url('bti/tehpasport'), 'Усе про техпаспорти')
         . $col('Довідки та висновки', 'bti/dovidka', $grp['dovidky'], bti_url('bti'), 'Усі послуги БТІ')
         . $col('Будівництво та реєстрація', 'bti/vvedennya', $grp['budivnytstvo'], bti_url('bti/vvedennya-v-ekspluatatsiyu'), 'Введення в експлуатацію під ключ')
         . '</div></div>';
    $oc = array_filter(bti_children(bti_page('ocinka')), fn($p) => !bti_is_intent($p));
    $ocinka = '<div class="panel" id="p-ocinka" hidden>' . bti_cards($oc) . file_get_contents(BTI_DIR . '/parts/home-ocinka-note.html') . '</div>';
    return $bti . $ocinka;
}
