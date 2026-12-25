<?php
/**
 * Графіка сайту: креслення для шапок сторінок і значки для карток.
 * Усе намальовано у SVG в одному стилі — як аркуш технічної інвентаризації.
 */
if (!defined('ABSPATH')) exit;

/** Тип об'єкта за адресою сторінки */
function bti_art_type(string $path): string {
    $p = trim($path, '/');
    $map = [
        'car'    => ['ocinka/avto'],
        'clock'  => ['termin'],
        'garage' => ['harazh'],
        'land'   => ['zemel', 'zemli', 'skhema-namiriv', 'vidsutnist-zabudov', 'adres'],
        'office' => ['komerts', 'nezhytlov', 'bahatokvartyr'],
        'build'  => ['nezaversh', 'pochatok-robit', 'hotovn', 'znyshch'],
        'house'  => ['amnist', 'prybudov', 'rekonstr', 'sadovoho', 'rozluchenn', 'budynok', 'budynku', 'dach', 'vvedennya', 'uzakonennya', 'podil', 'obiednan', 'kyivska-oblast'],
        'flat'   => ['kvartyr', 'kimnaty', 'tehpasport'],
    ];
    foreach ($map as $type => $keys) foreach ($keys as $k) if (strpos($p, $k) !== false) return $type;
    return 'doc';
}

/** Значок 24×24 для карток і посилань */
function bti_icon(string $path): string {
    $d = [
        'flat'   => '<rect x="3.5" y="3.5" width="17" height="17" rx="1"/><path d="M3.5 12H10M14 12h6.5M12 3.5V8M12 20.5V15"/>',
        'house'  => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-5.5h4V20"/>',
        'garage' => '<path d="M3.5 20.5V9.5L12 4.5l8.5 5v11"/><path d="M7 20.5V13h10v7.5M7 15.5h10M7 18h10"/>',
        'land'   => '<path d="M4 8 13.5 4.5 20 10l-3 9.5L6 18z"/><path d="M4 8v0M13.5 4.5v0M20 10v0M17 19.5v0M6 18v0" stroke-width="3.4"/>',
        'office' => '<path d="M4.5 20.5v-17h10v17M14.5 9.5h5v11M3 20.5h18"/><path d="M8 7.5h3M8 11h3M8 14.5h3"/>',
        'car'    => '<path d="M5 16H3.5v-3.5l2-5h10.5l3 5h1.500v3.5H19"/><circle cx="7" cy="16.500" r="2"/><circle cx="17" cy="16.500" r="2"/><path d="M9 16.500h6M5.500 12.500h13"/>',
        'build'  => '<path d="M3 20.500h18M5.500 20.500V11L12 6l6.500 5v9.500"/><path d="M9.500 20.500V15h5v5.500" stroke-dasharray="1.800 1.800"/>',
        'clock'  => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
        'doc'    => '<path d="M14 3.500H6v17h12v-13z"/><path d="M14 3.500v4h4M9 12h6M9 15.500h6"/>',
    ];
    return '<span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.700" stroke-linecap="round" stroke-linejoin="round">' . $d[bti_art_type($path)] . '</svg></span>';
}

/** Розмірна лінія: горизонтальна (y — висота лінії) або вертикальна */
function bti_dim(float $a, float $b, float $at, string $txt, bool $vert = false): string {
    if ($vert) {
        $m = ($a + $b) / 2;
        return sprintf('<path d="M%1$s %2$sV%3$sM%4$s %2$sh8M%4$s %3$sh8"/><text x="%5$s" y="%6$s" transform="rotate(-90 %5$s %6$s)" text-anchor="middle">%7$s</text>',
            $at, $a, $b, $at - 4, $at - 7, $m, $txt);
    }
    $m = ($a + $b) / 2;
    return sprintf('<path d="M%1$s %2$sH%3$sM%1$s %4$sv8M%3$s %4$sv8"/><text x="%5$s" y="%6$s" text-anchor="middle">%7$s</text>',
        $a, $at, $b, $at - 4, $m, $at - 7, $txt);
}

/** Креслення для шапки сторінки */
function bti_art(string $path): string {
    // окремий малюнок для кожної сторінки: assets/art/<адреса>.svg; якщо його немає — малюнок за типом об'єкта
    $key = str_replace('/', '__', trim($path, '/'));
    if ($key !== '' && preg_match('/^[a-z0-9_\-]+$/', $key)) {
        $f = BTI_DIR . '/assets/art/' . $key . '.svg';
        if (is_file($f)) return (string)file_get_contents($f);
    }
    $type = bti_art_type($path);
    if (in_array($type, ['garage', 'office'], true)) $type = 'flat';
    if (in_array($type, ['build'], true)) $type = 'house';
    if ($type === 'clock') $type = 'doc';
    $w = 'class="a-wall"'; $t = 'class="a-thin"'; $dm = 'class="a-dim"';
    switch ($type) {
        case 'flat':
            $in = '<g ' . $w . '><path d="M70 60H430V250H70Z"/><path d="M250 60V118M250 148V170M70 170H150M184 170H318M352 170H430M318 170V250"/></g>'
                . '<g ' . $t . '><path d="M250 148a30 30 0 0 1-30-30M150 170a34 34 0 0 1 34 34M318 170a34 34 0 0 0 34 34"/>'
                . '<path d="M120 56v8M200 56v8M120 60h80M300 56v8M390 56v8M300 60h90M426 95v50M434 95v50M150 246v8M230 246v8"/></g>'
                . '<g class="a-lbl"><text x="160" y="112">1</text><text x="160" y="130" class="a-sm">18,4 м²</text><text x="340" y="112">2</text><text x="340" y="130" class="a-sm">14,9 м²</text>'
                . '<text x="194" y="214">3</text><text x="194" y="232" class="a-sm">9,6 м²</text><text x="374" y="214">4</text><text x="374" y="232" class="a-sm">4,1 м²</text></g>'
                . '<g ' . $dm . '>' . bti_dim(70, 250, 36, '5,20') . bti_dim(250, 430, 36, '5,10') . bti_dim(60, 170, 46, '3,40', true) . bti_dim(170, 250, 46, '2,60', true) . '</g>';
            break;
        case 'house':
            $in = '<g ' . $t . '><path d="M40 252H460"/><path d="M52 252l-10 10M82 252l-10 10M112 252l-10 10M142 252l-10 10M172 252l-10 10M202 252l-10 10M232 252l-10 10M262 252l-10 10M292 252l-10 10M322 252l-10 10M352 252l-10 10M382 252l-10 10M412 252l-10 10M442 252l-10 10"/></g>'
                . '<g ' . $w . '><path d="M120 252V140H360V252"/><path d="M98 148 240 58l142 90"/><path d="M300 96V70h24v41"/><path d="M216 252v-66h48v66"/></g>'
                . '<g ' . $t . '><rect x="146" y="166" width="46" height="46"/><path d="M169 166v46M146 189h46"/><rect x="288" y="166" width="46" height="46"/><path d="M311 166v46M288 189h46"/><circle cx="240" cy="110" r="13"/><path d="M256 220h-5"/></g>'
                . '<g ' . $dm . '>' . bti_dim(120, 360, 284, '10,20') . bti_dim(140, 252, 404, '3,00', true) . bti_dim(58, 140, 404, '2,90', true) . '</g>';
            break;
        case 'land':
            $in = '<g ' . $w . '><path d="M96 92 318 58 420 150 372 250 120 232Z"/></g>'
                . '<g class="a-hatch"><path d="M180 128h96v62h-96z"/></g><g ' . $t . '><path d="M180 128h96v62h-96z"/><path d="M396 262V222M396 222l-7 13M396 222l7 13"/></g>'
                . '<g class="a-pt"><circle cx="96" cy="92" r="5"/><circle cx="318" cy="58" r="5"/><circle cx="420" cy="150" r="5"/><circle cx="372" cy="250" r="5"/><circle cx="120" cy="232" r="5"/></g>'
                . '<g ' . $dm . '><text x="200" y="64" text-anchor="middle">22,46</text><text x="386" y="96">13,74</text><text x="412" y="208">11,09</text><text x="244" y="262" text-anchor="middle">25,26</text><text x="82" y="168" text-anchor="end">14,21</text>'
                . '<text x="84" y="84" text-anchor="end">1</text><text x="322" y="46">2</text><text x="432" y="146">3</text><text x="366" y="272">4</text><text x="108" y="250" text-anchor="end">5</text><text x="396" y="282" text-anchor="middle">Пн</text></g>'
                . '<g class="a-lbl"><text x="228" y="164" class="a-sm">Ж</text><text x="318" y="216" class="a-sm">0,10 га</text></g>';
            break;
        case 'car':
            $in = '<g ' . $w . '><path d="M62 200H46v-36l26-12 44-48h150l66 50 88 14 14 32h-30"/><circle cx="130" cy="204" r="30"/><circle cx="360" cy="204" r="30"/><path d="M160 204h170"/></g>'
                . '<g ' . $t . '><path d="M132 152h196l-64-40h-96zM214 112v40"/><circle cx="130" cy="204" r="12"/><circle cx="360" cy="204" r="12"/><path d="M40 236H460"/></g>'
                . '<g ' . $dm . '>' . bti_dim(130, 360, 268, '2 700') . bti_dim(46, 454, 60, '4 620') . '</g>';
            break;
        default:
            $in = '<g ' . $w . '><path d="M140 34H306l44 44V272H140Z"/></g><g ' . $t . '><path d="M306 34v44h44"/>'
                . '<path d="M168 84h96M168 112h154M168 132h154M168 152h120M168 196h70"/><circle cx="296" cy="222" r="26"/><circle cx="296" cy="222" r="19"/><path d="M284 222l8 8 16-17"/></g>'
                . '<rect class="a-mark" x="166" y="168" width="112" height="16" rx="3"/>'
                . '<g class="a-qr"><path d="M168 216h14v14h-14zM192 216h8v8h-8zM208 216h14v14h-14zM168 240h8v8h-8zM184 236h10v10h-10zM204 240h8v8h-8zM216 238h6v14h-6zM168 254h14v6h-14zM192 252h8v8h-8z"/></g>';
    }
    return '<svg class="art" viewBox="0 0 500 300" role="img" aria-hidden="true" focusable="false">' . $in . '</svg>';
}
