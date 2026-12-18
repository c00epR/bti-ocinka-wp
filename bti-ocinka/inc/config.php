<?php
/**
 * Налаштування за замовчуванням. Усе це редагується в адмінці:
 * «Налаштування → Сайт БТІ». Тут — лише стартові значення.
 */
if (!defined('ABSPATH')) exit;

function bti_defaults(): array {
    return [
        'brand'        => 'БТІ та оцінка майна',
        'phone'        => '+38 (067) 503-46-12',
        'phone_raw'    => '+380675034612',
        'email'        => '5034612@gmail.com',
        'address'      => 'м. Київ, вул. Велика Васильківська, 13/1, оф. 405',
        'street'       => 'вул. Велика Васильківська, 13/1, оф. 405',
        'postal'       => '01004',
        'hours'        => 'Пн–Пт 9:00–18:00',
        'tg_link'      => 'https://t.me/+380675034612',
        'viber_link'   => 'viber://chat?number=%2B380675034612',
        'maps_url'     => 'https://maps.app.goo.gl/bQv53M59LtN1Pe6EA',
        'map_embed'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d5082.081524251905!2d30.519602300000003!3d50.4403414!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x40d4cefefd32113f%3A0x52c9ff8e5347c426!2z0LLRg9C70LjRhtGPINCS0LXQu9C40LrQsCDQktCw0YHQuNC70YzQutGW0LLRgdGM0LrQsCwgMTMvMSwg0JrQuNGX0LIsINCj0LrRgNCw0ZfQvdCwLCAwMjAwMA!5e0!3m2!1suk!2sua!4v1736259787099!5m2!1suk!2sua',
        'lat'          => '50.4402342',
        'lng'          => '30.5195587',
        'rating_value' => '4.6',
        'rating_count' => '11',
        'mail_to'      => '5034612@gmail.com',
        'tg_token'     => '',
        'tg_chat'      => '',
        'home_title'   => 'Техпаспорт БТІ в Києві за 3 дні — виїзд інженера, ЄДЕССБ | Оцінка майна',
        'home_desc'    => 'Технічний паспорт на квартиру, гараж — 2500 грн, на будинок — від 10 000 грн, з виїздом інженера та внесенням в ЄДЕССБ. Довідки БТІ, введення в експлуатацію, узаконення. Оцінка майна. Київ і область.',
    ];
}

function bti_opt(string $key): string {
    static $opts = null;
    if ($opts === null) {
        $saved = get_option('bti_settings', []);
        $opts  = array_merge(bti_defaults(), is_array($saved) ? array_filter($saved, fn($v) => $v !== '' && $v !== null) : []);
        // секрети можуть бути порожніми навмисно
        foreach (['tg_token', 'tg_chat'] as $k) $opts[$k] = $saved[$k] ?? '';
    }
    return (string)($opts[$key] ?? '');
}

/** Відгуки з Google. Редагуються тут або в «Налаштування → Сайт БТІ». */
function bti_reviews(): array {
    $raw = get_option('bti_reviews_text', '');
    if (trim($raw) !== '') {
        $out = [];
        foreach (preg_split('/\R{2,}/u', trim($raw)) as $block) {
            $lines = preg_split('/\R/u', trim($block), 2);
            if (count($lines) === 2) $out[] = [trim($lines[0]), '5', trim($lines[1])];
        }
        if ($out) return $out;
    }
    return [
        ['Дмитро Соло', '5', 'Годині о 16-ій скинув фото документів, оплатив через картку, о 18-ій забрав документи. Ціни ринкові. Ще буду звертатись у разі необхідності.'],
        ['Анна Тесминецкая', '5', 'Дуже якісна і професійна команда, знавці своєї справи. Робили в них оцінку нерухомості, усім залишились задоволені.'],
        ['Ju Lia', '5', 'Дуже задоволена співпрацею. Зробили усе швидко та професійно, дослухаючись до моїх побажань. Раджу!'],
        ['Nadya Timoschenkova', '5', 'Дякую за швидку та оперативну роботу, чемне ставлення та швидку комунікацію. Успіхів Вам!'],
        ['Дмитро Фєфєлов', '5', 'Можу радити цю компанію! Професіонально все виконали.'],
    ];
}

function bti_certs(): array {
    return [
        ['cert1.jpg', "Сертифікат суб'єкта оціночної діяльності ФДМУ", "Напрям: оцінка об'єктів у матеріальній формі — нерухоме майно, земельні ділянки"],
        ['cert2.jpg', 'Кваліфікаційний сертифікат експерта', 'Експертиза у сфері архітектурно-будівельної діяльності (технічна інвентаризація)'],
        ['cert3.jpg', 'Кваліфікаційне свідоцтво оцінювача ФДМУ', "Оцінка об'єктів у матеріальній формі: нерухомість, земля, транспорт, обладнання"],
        ['cert4.jpg', 'Посвідчення про підвищення кваліфікації оцінювача', 'Оцінка нерухомих речей, машин і обладнання, транспортних засобів'],
        ['cert5.jpg', 'Посвідчення про підвищення кваліфікації оцінювача', 'Оцінка колісних транспортних засобів, рухомого майна'],
        ['cert6.jpg', 'Кваліфікаційне свідоцтво оцінювача ФДМУ', 'Оцінка колісних транспортних засобів'],
    ];
}

function bti_docs_base(): array {
    return [
        'Правовстановлюючий документ (договір купівлі-продажу, дарування, свідоцтво про право власності або про спадщину)',
        'Технічний паспорт (якщо є, навіть старий)',
        'Паспорт та ІПН власника',
    ];
}

/** Групи послуг БТІ (діти сторінки /bti/, крім техпаспортів) — для меню, розділу й цін */
function bti_bti_groups(): array {
    $build = ['skhema-namiriv-zabudovy', 'povidomlennya-pro-pochatok-robit', 'povidomlennya-pro-hotovnist', 'vvedennya-v-ekspluatatsiyu', 'uzakonennya-samobudu', 'otrymannya-adresy', 'reiestratsiia-prava-vlasnosti'];
    $g = ['dovidky' => [], 'budivnytstvo' => []];
    foreach (bti_children(bti_page('bti')) as $p) {
        if ($p->post_name === 'tehpasport') continue;
        $g[in_array($p->post_name, $build, true) ? 'budivnytstvo' : 'dovidky'][] = $p;
    }
    return $g;
}
