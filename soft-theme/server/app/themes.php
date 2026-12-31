<?php
// The website themes. "soft" is drawn by render.php. The others share the page frame and
// home page below; each has its own opening, service layout and stylesheet.

// 'photos' are used in the opening when a slide has no image of its own (files in images/services).
const THEMES = [
    'soft' => ['name' => 'Soft', 'about' => 'Light grey with soft raised shapes. Has a dark mode button.'],
    'clean-white' => ['name' => 'Clean White', 'about' => 'White background, large photos, simple and premium.', 'font' => 'manrope', 'color' => '#ffffff', 'photos' => ['printing-solutions', 'printing-solutions--toners-ink-cartridges', 'managed-print-services']],
    'shop-style' => ['name' => 'Shop Style', 'about' => 'Like an online store: search, categories and products first.', 'font' => 'dm-sans', 'color' => '#1e47a0', 'light' => true, 'photos' => ['printing-solutions--printers-mfps-scanners', 'printing-solutions--toners-ink-cartridges', 'managed-print-services']],
    'dark-tech' => ['name' => 'Dark Tech', 'about' => 'Black with bright blue, for an IT company look.', 'font' => 'sora', 'color' => '#05070b', 'light' => true, 'photos' => ['it-solutions', 'printing-solutions--installation-maintenance-support', 'managed-print-services--monitoring-reporting']],
    'warm-orange' => ['name' => 'Warm Orange', 'about' => 'The orange of the logo as the main colour. Friendly and round.', 'font' => 'nunito', 'color' => '#ffffff', 'photos' => ['it-solutions--it-support-amc', 'printing-solutions--toners-ink-cartridges', 'managed-print-services--leasing-rental']],
    'bento-grid' => ['name' => 'Bento Grid', 'about' => 'Rounded tiles in different sizes, Apple style.', 'font' => 'figtree', 'color' => '#f5f5f7', 'photos' => ['printing-solutions', 'printing-solutions--toners-ink-cartridges']],
    'swiss-modern' => ['name' => 'Swiss Modern', 'about' => 'Very large text, straight lines and printing ink colours.', 'font' => 'inter', 'color' => '#ffffff', 'photos' => ['printing-solutions--business-printing-solutions', 'printing-solutions--toners-ink-cartridges', 'managed-print-services']],
];

/** The theme chosen in the admin panel. */
function theme_key(array $site): string {
    $key = $site['content']['theme']['name'] ?? 'soft';
    return is_string($key) && isset(THEMES[$key]) ? $key : 'soft';
}

function theme_icon(string $key): string {
    $own = ['menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>', 'list' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>'];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . ($own[$key] ?? icons()['paths'][$key] ?? icons()['paths']['doc']) . '</svg>';
}

function theme_image(string $src, string $alt = '', bool $lazy = true): string {
    return '<img src="' . e($src) . '" alt="' . e($alt) . '" width="1200" height="800"' . ($lazy ? ' loading="lazy"' : '') . '>';
}

function theme_brand(bool $light): string {
    return '<a href="/" class="brand" aria-label="Printec Technologies LLC, home"><img src="/' . ($light ? 'mark-white.svg' : 'mark.svg') . '" alt="" width="40" height="40"><span><b>PRINTEC</b><small>Technologies LLC</small></span></a>';
}

/** Same input as page() in render.php. */
function theme_page(array $site, array $page): string {
    $key = theme_key($site);
    $t = THEMES[$key];
    $home = $page['path'] === '/';
    $r = function (string $name) use ($site, $page) { return region($name, $site, $page); };
    $list = '<a class="sq qbtn" href="/contact#quote" aria-label="Your quote list">' . theme_icon('list') . '<span class="badge"></span></a>';
    $quote = $page['quoteTitle'] !== '' ? '#quote' : '/contact#quote';
    $search = $key === 'shop-style' ? '<form id="sf" role="search" action="/" method="get">' . theme_icon('search') . '<input id="sq" name="q" type="search" aria-label="Search products" placeholder="Search printers, toners, scanners"></form>' : '';
    $lightFoot = in_array($key, ['shop-style', 'dark-tech', 'warm-orange', 'swiss-modern'], true);
    $form = '';
    if ($page['quoteTitle'] !== '') {
        $form = '<section id="quote"><div class="w qw"><div><h2>' . $r('quoteTitle') . '</h2><p class="muted">' . $r('quoteText') . '</p><ul class="contact">' . $r('contacts') . '</ul></div>'
            . '<form id="qf" method="POST" action="/quote.php"><input type="hidden" name="quote_list" id="q-items" value=""><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">'
            . '<div class="qlist full" id="qlist"><b>Your quote list</b><ul id="qitems"></ul></div>'
            . '<label>Full name<input id="q-name" name="name" autocomplete="name" required></label><label>Company<input id="q-company" name="company" autocomplete="organization"></label>'
            . '<label>Email<input id="q-email" name="email" type="email" autocomplete="email" required></label><label>Phone<input id="q-phone" name="phone" type="tel" autocomplete="tel" required></label>'
            . '<label class="full">Service<select id="q-service" name="service">' . $r('options') . '</select></label><label class="full">Message<textarea id="q-msg" name="message" rows="4"></textarea></label>'
            . '<button class="btn pri full" type="submit">Send request</button></form></div></section>';
    }
    // The page head (title, Google and sharing tags) is the same in every theme.
    $head = strstr((string) file_get_contents(__DIR__ . '/shell.html'), '<body>', true);
    $head = (string) preg_replace_callback('~<!--R:(\w+)-->~', function ($m) use ($r) { return $r($m[1]); }, $head);
    $head = (string) preg_replace('~<script>try\{.*?</script>\s*~s', '', $head);
    $head = str_replace(['/assets/plus-jakarta-sans.woff2', 'content="#e4e8ee"', '<link rel="stylesheet" href="/assets/soft.css">'],
        ["/assets/fonts/{$t['font']}.woff2", 'content="' . $t['color'] . '"', '<link rel="stylesheet" href="' . asset('themes/base.css') . '"><link rel="stylesheet" href="' . asset("themes/$key.css") . '">'], $head);

    return page_head($head, $page) . '<body class="' . $key . ($home ? ' home' : ' inner') . '">' . "\n" . '<a class="skip" href="#main">Skip to content</a>' . $r('strip')
        . '<header><div class="w bar">' . theme_brand(!empty($t['light'])) . $search . '<nav aria-label="Main">' . $r('nav') . '</nav>' . $list . '<a class="btn pri quote" href="' . $quote . '">Request a Quote</a>'
        . '<button class="sq menu" id="menu" type="button" aria-label="Open menu" aria-expanded="false">' . theme_icon('menu') . '</button></div><div class="mnav" id="mnav">' . $r('mnav') . '</div></header>'
        . "\n<main id=\"main\">\n" . str_replace(' →</span>', '</span>', $page['body']) . $form . "\n</main>\n"
        . '<footer><div class="w"><div class="fc"><div>' . theme_brand($lightFoot) . '<p>' . $r('footerText') . '</p><ul class="contact">' . $r('contacts') . '</ul></div>'
        . '<div><h4>Products</h4><ul>' . $r('footerProducts') . '<li><a href="/#finder">Toner Finder</a></li></ul></div><div><h4>Services</h4><ul>' . $r('footerServices') . '</ul></div>'
        . '<div><h4>Company</h4><ul><li><a href="/about">About Us</a></li><li><a href="/contact">Contact Us</a></li><li><a href="/contact#quote">Request a Quote</a></li><li><a href="/#faq">FAQs</a></li></ul></div></div>'
        . '<p class="cr">' . $r('footerNote') . '</p></div></footer>'
        . '<div class="mbar"><a href="' . $quote . '" class="btn pri">Request a Quote</a>' . $list . '</div>'
        . "\n" . '<script src="' . asset('site.js') . '"></script>' . ($home ? '<script src="' . asset('home.js') . '"></script><script src="' . asset('themes/theme.js') . '"></script>' : '') . "\n</body>\n</html>\n";
}

/** Marks a page as a preview of theme $key and keeps the theme in its links. */
function theme_preview(string $html, string $key, string $live): string {
    $html = (string) preg_replace_callback('~(<a\b[^>]*?\shref="/)([a-z0-9/-]*)(\?[^"#]*)?(#[^"]*)?"~', function ($m) use ($key) {
        return $m[1] . $m[2] . (($m[3] ?? '') !== '' ? $m[3] . '&amp;' : '?') . "theme=$key" . ($m[4] ?? '') . '"';
    }, $html);
    $html = str_replace('<form id="sf" role="search" action="/" method="get">', '<form id="sf" role="search" action="/" method="get"><input type="hidden" name="theme" value="' . $key . '">', $html);
    $bar = '<div style="background:#ffe08a;color:#1d1a10;font:600 15px/1.4 system-ui,sans-serif;padding:10px 16px;text-align:center">Preview of ' . e(THEMES[$key]['name']) . '. '
        . ($key === $live ? 'This is the theme your visitors see now.' : 'Your visitors still see ' . e(THEMES[$live]['name']) . '.') . ' <a href="/admin/?view=themes" style="color:inherit;text-decoration:underline">Back to themes</a></div>';
    return (string) preg_replace('~<body[^>]*>~', '$0' . $bar, $html, 1);
}

/** The home page in the order that suits most themes. Shop Style puts the products first. */
function theme_home(array $site): string {
    $c = $site['content'];
    $key = theme_key($site);
    $slides = visible($c['slides']['items']);
    $photo = function (int $n, string $own) use ($key) { $p = THEMES[$key]['photos']; return $own !== '' ? $own : '/images/services/' . $p[$n % count($p)] . '.jpg'; };
    $btn = function (string $text, string $link, string $class) { return $text === '' || $link === '' ? '' : '<a class="btn' . $class . '" href="' . e($link) . '">' . e($text) . '</a>'; };
    $sec = function (string $id, string $html) { return '<section' . ($id !== '' ? " id=\"$id\"" : '') . '><div class="w">' . $html . '</div></section>'; };
    $h2 = function (string $t, string $more = '') { return '<div class="hd"><h2>' . e($t) . '</h2>' . ($more !== '' ? '<p>' . e($more) . '</p>' : '') . '</div>'; };

    // Opening
    $ctrl = count($slides) > 1 ? '<div class="slide-ctrl"><button id="prev" type="button" aria-label="Previous slide">' . ARROW_BACK . '</button><button id="next" type="button" aria-label="Next slide">' . ARROW . '</button></div>' : '';
    if ($key === 'bento-grid') {
        $h = '';
        foreach ($slides as $n => $s) {
            if ($n === 0) {
                $h .= '<div class="t t1"><h1>' . e(trim($s['title'] . ' ' . $s['highlight'])) . '</h1><p>' . e($s['text']) . '</p><div class="cta">' . $btn($s['button'], $s['link'], ' pri') . $btn($s['button2'], $s['link2'], '') . '</div></div><div class="t t2">' . theme_image($photo(0, $s['image']), '', false) . '</div>';
            } else {
                $h .= '<div class="t tn' . ($s['image'] !== '' ? ' pic' : '') . '">' . ($s['image'] !== '' ? theme_image($s['image']) : '') . '<h2>' . e(trim($s['title'] . ' ' . $s['highlight'])) . '</h2><p>' . e($s['text']) . '</p>' . $btn($s['button'], $s['link'], '') . '</div>';
            }
        }
        $top = '<div class="w bg">' . $h . (count($slides) % 2 ? '<div class="t t5">' . theme_image($photo(1, ''), '', false) . '</div>' : '') . '</div>';
    } else {
        $h = '';
        foreach ($slides as $n => $s) {
            $text = '<p>' . e($s['text']) . '</p><div class="cta">' . $btn($s['button'], $s['link'], ' pri') . $btn($s['button2'], $s['link2'], '') . '</div>';
            $title = '<h1>' . e(trim($s['title'] . ' ' . $s['highlight'])) . '</h1>';
            $pic = '<div class="ph">' . theme_image($photo($n, $s['image']), '', $n > 0) . '</div>';
            $chip = $key === 'warm-orange' && $c['slides']['chip2'] !== '' ? '<div class="chip">' . theme_icon('tool') . '<p><b>' . e($c['slides']['chip2']) . '</b>' . e($c['slides']['chip2Text']) . '</p></div>' : '';
            if ($key === 'clean-white') $x = '<div class="w ht">' . $title . '<div>' . $text . '</div></div>' . $pic;
            elseif ($key === 'swiss-modern') $x = '<div class="w">' . $title . '<div class="sg">' . $pic . '<div><div class="ink" aria-hidden="true"><i></i><i></i><i></i></div>' . $text . '</div></div></div>';
            elseif ($key === 'shop-style') $x = $pic . '<div class="bt">' . $title . $text . '</div>';
            else $x = '<div class="w hh"><div class="hc">' . $title . $text . '</div>' . $pic . $chip . '</div>';
            $h .= '<div class="slide"' . ($n ? ' hidden' : '') . '>' . $x . '</div>';
        }
        $h = '<div id="slide" aria-live="polite">' . $h . '</div>';
        if ($key === 'shop-style') {
            $side = '';
            foreach (visible($c['categories']['items']) as $x) $side .= '<li><a href="' . e($x['link'] !== '' ? $x['link'] : '#shop') . '"' . ($x['link'] === '' ? ' data-f="' . e($x['slug']) . '"' : '') . '>' . e($x['title']) . theme_icon('arrow') . '</a></li>';
            $top = '<div class="w hg"><ul class="side cats">' . $side . '<li><a href="#finder">Toner Finder' . theme_icon('arrow') . '</a></li></ul><div class="ban">' . $h . $ctrl . '</div></div>';
        } else {
            $top = $h . ($ctrl !== '' ? '<div class="w cw">' . $ctrl . '</div>' : '');
        }
    }
    $part = ['top' => $slides ? '<section class="top">' . $top . '</section>' : ''];

    $h = '';
    foreach (visible($c['benefits']['items']) as $x) $h .= '<div>' . theme_badge($x) . '<p><b>' . e($x['title']) . '</b>' . e($x['text']) . '</p></div>';
    $part['benefits'] = $h !== '' ? '<div class="w"><div class="ben">' . $h . '</div></div>' : '';

    $brands = '';
    foreach (array_merge($c['finder']['brands'], ['Other']) as $b) $brands .= '<option>' . e($b) . '</option>';
    $part['finder'] = $sec('finder', '<div class="fin"><div><h2>' . e($c['finder']['title']) . '</h2><p>' . e($c['finder']['text']) . '</p></div><form id="ff"><label>Printer brand<select id="f-brand">' . $brands
        . '</select></label><label>Printer model<input id="f-model" placeholder="e.g. LaserJet M404dn" required></label><button class="btn pri full" type="submit">Add to quote list</button><p class="full" id="fnote" role="status"></p></form></div>');

    $h = '';
    foreach (visible($c['categories']['items']) as $x) {
        $h .= '<a href="' . e($x['link'] !== '' ? $x['link'] : '#shop') . '"' . ($x['link'] === '' ? ' data-f="' . e($x['slug']) . '"' : '') . '>' . ($x['image'] !== '' ? theme_image($x['image']) : '<span class="noimg">' . icon_svg($x['title']) . '</span>') . '<b>' . e($x['title']) . '</b></a>';
    }
    $part['categories'] = $h !== '' ? $sec('cat', $h2($c['categories']['title']) . '<div class="tiles" id="tiles">' . $h . '</div>') : '';

    $names = [];
    $filters = '<button type="button" data-f="" aria-pressed="true">All</button>';
    foreach (product_categories($site) as $x) {
        $names[$x['slug']] = $x['title'];
        $filters .= '<button type="button" data-f="' . e($x['slug']) . '" aria-pressed="false">' . e($x['title']) . '</button>';
    }
    $h = '';
    foreach (visible($c['products']['items']) as $x) {
        $points = '';
        foreach ($x['points'] as $p) $points .= '<li>' . e($p) . '</li>';
        $h .= '<article class="prod" data-c="' . e($x['category']) . '" data-s="' . e($x['title'] . ' ' . ($names[$x['category']] ?? '') . ' ' . implode(' ', $x['points'])) . '">' . ($x['image'] !== '' ? theme_image($x['image'], $x['title']) : '<span class="noimg">' . icon_svg($x['title']) . '</span>')
            . '<div class="pb"><h3>' . e($x['title']) . '</h3><ul>' . $points . '</ul><div class="pf"><span>' . e($x['price'] !== '' ? $x['price'] : 'Price on request') . '</span><button type="button" class="add" data-n="' . e($x['title']) . '">Add to quote</button></div></div></article>';
    }
    $part['products'] = $h !== '' ? $sec('shop', '<div class="hrow">' . $h2($c['products']['title']) . '<div class="filters" id="filters">' . $filters . '</div></div><div class="prods" id="prods">' . $h . '</div><p class="muted" id="noprods" hidden>No products found. Send us a request and we will help you.</p>') : '';

    $h = '';
    foreach ($site['services'] as $s) {
        $url = '/' . e($s['slug']);
        $pic = ($s['image'] ?? '') !== '' ? theme_image($s['image'], $key === 'clean-white' ? $s['title'] : '') : '<span class="noimg">' . icon_svg($s['title']) . '</span>';
        $title = '<h3>' . e($s['title']) . '</h3>';
        $names = array_column(visible($s['items'] ?? []), 'title');
        if ($key === 'clean-white') {
            $li = '';
            foreach (array_slice(visible($s['items'] ?? []), 0, 6) as $i) $li .= '<li><a href="' . $url . '/' . e($i['slug']) . '">' . e($i['title']) . '</a></li>';
            $h .= '<div class="sv">' . $pic . '<div>' . $title . '<p class="tg">' . e($s['tagline']) . '</p><p>' . e($s['summary']) . '</p><ul>' . $li . '</ul><a class="more" href="' . $url . '">See all ' . e(short_title($s)) . '</a></div></div>';
        } elseif ($key === 'swiss-modern') {
            $h .= '<a href="' . $url . '">' . $title . '<div><p>' . e($s['tagline']) . '</p><p class="muted">' . e($s['summary']) . '</p></div>' . $pic . theme_icon('arrow') . '</a>';
        } elseif ($key === 'dark-tech') {
            $h .= '<a href="' . $url . '">' . $pic . '<div>' . $title . '<p>' . e($s['summary']) . '</p><small>' . e(implode(', ', array_slice($names, 0, 4))) . '</small></div></a>';
        } else {
            $h .= '<a class="t" href="' . $url . '"><div>' . $title . '<p>' . e($s['summary']) . '</p><span class="more">View service</span></div>' . $pic . '</a>';
        }
    }
    $part['services'] = $h !== '' ? $sec('services', $h2($c['services']['title']) . '<div class="svs">' . $h . '</div>') : '';

    $h = '';
    foreach (visible($c['steps']['items']) as $x) $h .= '<li><b>' . e($x['title']) . '</b><span>' . e($x['text']) . '</span></li>';
    $part['steps'] = $sec('steps', $h2($c['steps']['title'], $c['steps']['text']) . '<ol>' . $h . '</ol>');

    $h = '';
    foreach (visible($c['why']['items']) as $x) $h .= '<div>' . theme_badge($x) . '<h3>' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p></div>';
    $part['why'] = $h !== '' ? $sec('why', $h2($c['why']['title']) . '<div class="why">' . $h . '</div>') : '';

    $h = '';
    foreach (visible($c['guides']['items']) as $x) {
        $tag = $x['link'] !== '' ? 'a href="' . e($x['link']) . '"' : 'div';
        $h .= "<$tag>" . ($x['image'] !== '' ? theme_image($x['image']) : '') . '<small>' . e($x['label']) . '</small><h3>' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p></' . strtok($tag, ' ') . '>';
    }
    $part['guides'] = $h !== '' ? $sec('guides', $h2($c['guides']['title']) . '<div class="guides">' . $h . '</div>') : '';

    $h = '';
    foreach (visible($c['industries']['items']) as $x) $h .= '<li>' . e($x['title']) . '</li>';
    $part['industries'] = $h !== '' ? $sec('ind', '<h2>' . e($c['industries']['title']) . '</h2><ul>' . $h . '</ul>') : '';

    $h = '';
    foreach (visible($c['faq']['items']) as $n => $x) $h .= '<details' . ($n ? '' : ' open') . '><summary>' . e($x['title']) . '</summary><p>' . nl2br(e($x['text']), false) . '</p></details>';
    $part['faq'] = $h !== '' ? $sec('faq', '<div class="faqw">' . $h2($c['faq']['title']) . '<div>' . $h . '</div></div>') : '';

    $order = $key === 'shop-style' || $key === 'warm-orange'
        ? ['top', 'benefits', 'categories', 'products', 'finder', 'services', 'steps', 'why', 'guides', 'industries', 'faq']
        : ['top', 'benefits', 'services', 'finder', 'categories', 'products', 'steps', 'why', 'guides', 'industries', 'faq'];
    $body = '';
    foreach ($order as $p) $body .= $part[$p] . "\n";
    return theme_page($site, ['path' => '/', 'title' => $c['google']['title'], 'desc' => $c['google']['text'], 'body' => $body] + page_defaults($site));
}

function theme_badge(array $x): string {
    return ($x['image'] ?? '') !== '' ? '<img class="bimg" src="' . e($x['image']) . '" alt="" width="56" height="56" loading="lazy">' : theme_icon($x['icon'] ?? '');
}
