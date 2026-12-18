<?php
/** Сторінка блогу (/blog/) — список статей */
if (!defined('ABSPATH')) exit;
get_header();
$blog = get_post((int)get_option('page_for_posts'));
$d = $blog ? bti_data($blog) : ['h1' => 'Блог', 'lead' => '', 'price' => '', 'term' => ''];
echo $blog ? bti_hero($d, $blog) : '';

if (have_posts()) {
    $cards = '';
    while (have_posts()) { the_post();
        $x = bti_data(get_post());
        $cards .= sprintf('<a class="card card-link card-art" href="%s"><div class="sheet">%s</div><h3>%s</h3><p>%s</p></a>',
            esc_url(get_permalink()), bti_art('blog/' . get_post_field('post_name')), esc_html($x['h1']), esc_html($x['desc']));
    }
    echo bti_section('Статті', '<div class="price-grid">' . $cards . '</div>' . get_the_posts_pagination(['mid_size' => 1, 'screen_reader_text' => 'Сторінки']));
} else {
    echo bti_section('Статті', '<p class="empty-note">Статті готуються. Поки що відповімо на будь-яке питання по телефону ' . esc_html(bti_opt('phone')) . '.</p>');
}
get_footer();
