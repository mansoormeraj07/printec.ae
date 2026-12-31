<?php
// Renders the public pages from the services and website content. Used by page.php
// on the server and by build.php when the ready-made pages are built.
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/themes.php';

const SITE_URL = 'https://printec.ae';

const ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
const ARROW_BACK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>';

function icons(): array {
    static $icons = null;
    return $icons ?? $icons = json_decode((string) file_get_contents(__DIR__ . '/icons.json'), true);
}

/** An icon by key, or one that fits the words in $title. */
function icon_svg(string $title, string $key = ''): string {
    $icons = icons();
    if (!isset($icons['paths'][$key])) {
        $key = 'doc';
        foreach ($icons['keywords'] as $pair) {
            if (strpos(strtolower($title), $pair[0]) !== false) { $key = $pair[1]; break; }
        }
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons['paths'][$key] . '</svg>';
}

/** Round badge with the item's own image, or its icon. */
function badge(array $x): string {
    return !empty($x['image']) ? '<span class="ico in pic"><img src="' . e($x['image']) . '" alt="" loading="lazy"></span>' : '<span class="ico in">' . icon_svg($x['title'], $x['icon'] ?? '') . '</span>';
}

function picture(array $x, string $class, bool $lazy = true): string {
    if (!empty($x['image'])) {
        return '<div class="' . $class . ' in"><img src="' . e($x['image']) . '" alt="' . e($x['title']) . '" width="1200" height="800"' . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . '></div>';
    }
    return '<div class="' . $class . ' in noimg">' . icon_svg($x['title']) . '</div>';
}

function number_of(array $services, string $slug): string {
    return str_pad((string) ((int) find_index($services, $slug) + 1), 2, '0', STR_PAD_LEFT);
}

function short_title(array $s): string { return ($s['navTitle'] ?? '') !== '' ? $s['navTitle'] : $s['title']; }

function service_cards(array $services, string $except = ''): string {
    $out = '';
    foreach ($services as $s) {
        if ($s['slug'] === $except) continue;
        $out .= '<a href="/' . e($s['slug']) . '" class="card up svc-card">' . picture($s, 'thumb')
            . '<span class="n">' . number_of($services, $s['slug']) . '</span><h3>' . e($s['title']) . '</h3><p>' . e($s['summary']) . '</p><span class="more">View service →</span></a>';
    }
    return $out;
}

function sub_cards(array $service, string $except = ''): string {
    $out = '';
    foreach (visible($service['items'] ?? []) as $i) {
        if ($i['slug'] === $except) continue;
        $out .= '<a href="/' . e($service['slug'] . '/' . $i['slug']) . '" class="sub-card up">' . picture($i, 'thumb')
            . '<span class="tx"><h3>' . e($i['title']) . '</h3><p>' . e($i['text']) . '</p><span class="more">Learn more →</span></span></a>';
    }
    return $out;
}

/** Categories that list products. The others link to a page. */
function product_categories(array $site): array {
    return array_values(array_filter(visible($site['content']['categories']['items']), function ($c) { return ($c['link'] ?? '') === ''; }));
}

function contact_items(array $c): string {
    $li = function (string $icon, string $html) { return '<li><span class="ico in">' . icon_svg('', $icon) . '</span>' . $html . '</li>'; };
    $h = '';
    if ($c['phone'] !== '') $h .= $li('phone', '<a href="tel:' . e(preg_replace('/[^+0-9]/', '', $c['phone'])) . '">' . e($c['phone']) . '</a>');
    if ($c['whatsapp'] !== '') $h .= $li('chat', '<a href="https://wa.me/' . e(ltrim(preg_replace('/[^0-9]/', '', $c['whatsapp']), '0')) . '" target="_blank" rel="noopener">WhatsApp ' . e($c['whatsapp']) . '</a>');
    if ($c['email'] !== '') $h .= $li('mail', '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>');
    if ($c['hours'] !== '') $h .= $li('clock', '<span>' . nl2br(e($c['hours']), false) . '</span>');
    if ($c['address'] !== '') $h .= $li('pin', '<span>' . nl2br(e($c['address']), false) . '</span>');
    return $h;
}

function json_ld(array $data): string {
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

/** Content for each <!--R:name--> marker in shell.html and quote-form.html. */
function region(string $name, array $site, array $page): string {
    $services = $site['services'];
    $content = $site['content'];
    $path = $page['path'];
    $a = function (string $u, string $label, string $attrs = '') use ($path) {
        return '<a href="' . e($u) . '"' . ($u === $path ? $attrs . ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    };
    $shop = function (string $slug) use ($path) { return $path === '/' ? '#shop' : '/?cat=' . $slug . '#shop'; };
    $h = '';
    switch ($name) {
        case 'nav':
            $h = $a('/', 'Home', ' class="on"');
            foreach ($services as $s) if (($s['menuLabel'] ?? '') !== '') $h .= $a('/' . $s['slug'], $s['menuLabel'], ' class="on"');
            return $h . $a('/about', 'About', ' class="on"') . $a('/contact', 'Contact', ' class="on"');
        case 'mnav':
            $h = $a('/', 'Home');
            foreach ($services as $s) $h .= $a('/' . $s['slug'], short_title($s));
            return $h . $a('/about', 'About Us') . $a('/contact', 'Contact Us');
        case 'cats':
            foreach (visible($content['categories']['items']) as $c) {
                $h .= '<a class="up" href="' . e($c['link'] !== '' ? $c['link'] : $shop($c['slug'])) . '"' . ($c['link'] === '' ? ' data-f="' . e($c['slug']) . '"' : '') . '>' . e($c['title']) . '</a>';
            }
            return $h . '<a class="up" href="' . ($path === '/' ? '' : '/') . '#finder">Toner Finder</a>';
        case 'strip':
            $s = $content['strip'];
            return $s['text'] . $s['bold'] === '' ? '' : '<div class="strip"><span class="xm">' . e($s['text']) . ' </span><b>' . e($s['bold']) . '</b></div>';
        case 'footerProducts':
            foreach (product_categories($site) as $c) $h .= '<li><a href="' . e($shop($c['slug'])) . '">' . e($c['title']) . '</a></li>';
            return $h;
        case 'footerServices':
            foreach ($services as $s) $h .= '<li>' . $a('/' . $s['slug'], $s['title']) . '</li>';
            return $h;
        case 'footerText': return e($content['footer']['text']);
        case 'footerNote': return e($content['footer']['note']);
        case 'contacts': return contact_items($content['contact']);
        case 'options':
            foreach ($services as $s) $h .= '<option' . ($s['slug'] === $page['service'] ? ' selected' : '') . '>' . e($s['title']) . '</option>';
            return $h . '<option>Other / not sure</option>';
        case 'quoteEyebrow': return e($content['quote']['eyebrow']);
        case 'quoteTitle': return e($page['quoteTitle']);
        case 'quoteText': return e($content['quote']['text']);
        case 'robots': return $page['noindex'] ? '<meta name="robots" content="noindex">' : '';
        case 'ld':
            $c = $content['contact'];
            $h = json_ld(array_filter(['@type' => 'LocalBusiness', 'name' => 'Printec Technologies LLC', 'url' => SITE_URL, 'logo' => SITE_URL . '/logo.svg', 'description' => $content['google']['text'],
                'areaServed' => 'AE', 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'AE', 'streetAddress' => $c['address']], 'telephone' => $c['phone'], 'email' => $c['email']]));
            if ($page['crumbs']) {
                $list = [];
                foreach ($page['crumbs'] as $n => $b) $list[] = ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $b[1], 'item' => SITE_URL . $b[0]];
                $h .= json_ld(['@type' => 'BreadcrumbList', 'itemListElement' => $list]);
            }
            return $h;
        case 'body': return $page['body'] . ($page['quoteTitle'] !== '' ? fill('quote-form.html', $site, $page) : '');
    }
    throw new RuntimeException("Unknown page region $name");
}

function fill(string $file, array $site, array $page): string {
    return (string) preg_replace_callback('~<!--R:(\w+)-->~', function ($m) use ($site, $page) { return region($m[1], $site, $page); }, (string) file_get_contents(__DIR__ . '/' . $file));
}

/** Address of a file in /assets that changes when the file does, so browsers load the new one. */
function asset(string $file): string { return "/assets/$file?v=" . substr((string) md5_file(site_root() . "/assets/$file"), 0, 8); }

/**
 * Builds a full page. Keys of $page: path, title, desc, body, and optionally
 * image, service (slug chosen in the form), quoteTitle ('' hides the form), crumbs, noindex.
 */
function page(array $site, array $page): string {
    $page += page_defaults($site);
    if (theme_key($site) !== 'soft') return theme_page($site, $page);
    return str_replace(['"/assets/soft.css"', '"/assets/site.js"'], ['"' . asset('soft.css') . '"', '"' . asset('site.js') . '"'], page_head(fill('shell.html', $site, $page), $page));
}

function page_defaults(array $site): array {
    return ['image' => '', 'service' => '', 'quoteTitle' => $site['content']['quote']['title'], 'crumbs' => [], 'noindex' => false];
}

/** Fills in the address, title, description and sharing image. */
function page_head(string $html, array $page): string {
    return strtr($html, [
        '"' . SITE_URL . '__PATH__"' => '"' . SITE_URL . ($page['path'] === '/' ? '/' : e($page['path'])) . '"',
        '__TITLE__' => e($page['title']), '__DESC__' => e($page['desc']),
        '"' . SITE_URL . '/og-image.png"' => '"' . SITE_URL . e($page['image'] ?: '/og-image.png') . '"',
    ]);
}

function paragraphs(string $text): string {
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim($text)) ?: [] as $p) if (trim($p) !== '') $out .= '<p class="lead">' . nl2br(e(trim($p)), false) . '</p>';
    return $out;
}

/** Small heading and title of a section. */
function heading(array $x, int $gap = 36): string {
    return (($x['eyebrow'] ?? '') !== '' ? '<p class="eyebrow">' . e($x['eyebrow']) . '</p>' : '') . '<h2 class="h2" style="margin-bottom:' . $gap . 'px">' . e($x['title']) . '</h2>';
}

function button(string $text, string $link, string $class): string {
    return $text === '' || $link === '' ? '' : '<a href="' . e($link) . '" class="btn' . $class . '">' . e($text) . ($class !== '' ? ' ' . ARROW : '') . '</a>';
}

function info_cards(array $items): string {
    $h = '';
    foreach (visible($items) as $x) $h .= '<div class="card up">' . badge($x) . '<h3>' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p></div>';
    return '<div class="cards">' . $h . '</div>';
}

function steps(array $steps): string {
    $items = visible($steps['items']);
    $h = '';
    foreach ($items as $n => $x) {
        $h .= '<div class="step up"><b>Step ' . ($n + 1) . '</b><strong>' . e($x['title']) . '</strong><p class="muted" style="font-size:14px">' . e($x['text']) . '</p><div class="prog in"><span style="width:' . round(($n + 1) / count($items) * 100) . '%"></span></div></div>';
    }
    return '<div class="steps">' . $h . '</div>';
}

function industries(array $x): string {
    $h = '';
    foreach (visible($x['items']) as $i) $h .= '<span class="pill up">' . e($i['title']) . '</span>';
    return $h === '' ? '' : '<h2 class="h2" style="font-size:30px;margin-bottom:24px">' . e($x['title']) . '</h2><div class="pills">' . $h . '</div>';
}

function logo_stage(array $s): string {
    return '<div class="stage up"><div class="ring up"><svg class="arc" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96"/></svg><div class="core in"><img src="/mark.svg" alt="Printec mark" width="200" height="200"></div></div>'
        . ($s['chip1'] !== '' ? '<div class="chip up c1">' . e($s['chip1']) . '<i>' . e($s['chip1Text']) . '</i></div>' : '') . ($s['chip2'] !== '' ? '<div class="chip up c2">' . e($s['chip2']) . '<i>' . e($s['chip2Text']) . '</i></div>' : '') . '</div>';
}

function render_home(array $site): string {
    if (theme_key($site) !== 'soft') return theme_home($site);
    $c = $site['content'];
    $sec = function (string $html, string $id = '', string $style = '') { return '<section' . ($id !== '' ? " id=\"$id\"" : '') . ($style !== '' ? " style=\"$style\"" : '') . '><div class="w">' . $html . '</div></section>'; };

    // Slides
    $text = $photos = '';
    $slides = visible($c['slides']['items']);
    foreach ($slides as $n => $s) {
        $off = $n ? ' hidden' : '';
        $text .= '<div class="slide fade"' . $off . '><p class="eyebrow">' . e($s['eyebrow']) . '</p><h1>' . e($s['title']) . ' <span>' . e($s['highlight']) . '</span></h1><p class="lead">' . e($s['text']) . '</p><div class="ctas">'
            . button($s['button'], $s['link'], ' pri') . button($s['button2'], $s['link2'], '') . '</div></div>';
        if ($s['image'] !== '') $photos .= '<div class="photo up slide-photo" data-n="' . $n . '"' . $off . '><img src="' . e($s['image']) . '" alt="" width="1200" height="800"' . ($n ? ' loading="lazy"' : '') . '></div>';
    }
    $ctrl = count($slides) > 1 ? '<div class="slide-ctrl"><button class="btn arrow" id="prev" type="button" aria-label="Previous slide">' . ARROW_BACK . '</button><button class="btn arrow" id="next" type="button" aria-label="Next slide">' . ARROW . '</button></div>' : '';
    $body = '<div class="w hero"><div><div id="slide" aria-live="polite">' . $text . '</div>' . $ctrl . '</div><div class="visual">' . logo_stage($c['slides']) . $photos . '</div></div>';

    // Toner finder
    $brands = '';
    foreach (array_merge($c['finder']['brands'], ['Other']) as $b) $brands .= '<option>' . e($b) . '</option>';
    $body .= $sec('<div class="finder up"><div><p class="eyebrow">' . e($c['finder']['eyebrow']) . '</p><h2 class="h2" style="font-size:clamp(26px,3vw,36px)">' . e($c['finder']['title']) . '</h2><p class="muted" style="margin-top:12px">' . e($c['finder']['text']) . '</p></div>'
        . '<form id="ff"><div class="f in"><label>Printer brand<select id="f-brand">' . $brands . '</select></label></div><div class="f in"><label>Printer model<input id="f-model" placeholder="e.g. LaserJet M404dn" required></label></div><button class="btn pri full" type="submit">Add to quote list</button><p class="note full" id="fnote" role="status"></p></form></div>', 'finder', 'padding-bottom:0');

    // Categories
    $tiles = '';
    foreach (visible($c['categories']['items']) as $x) {
        $tiles .= '<a class="tile up" href="' . e($x['link'] !== '' ? $x['link'] : '#shop') . '"' . ($x['link'] === '' ? ' data-f="' . e($x['slug']) . '"' : '') . '>'
            . ($x['image'] !== '' ? '<span class="thumb"><img src="' . e($x['image']) . '" alt="" width="1200" height="800" loading="lazy"></span>' : '<span class="ico in">' . icon_svg($x['title']) . '</span>') . e($x['title']) . '</a>';
    }
    if ($tiles !== '') $body .= $sec(heading($c['categories']) . '<div class="tiles" id="tiles">' . $tiles . '</div>', '', 'padding-bottom:0');

    // Products and benefits
    $names = [];
    $filters = '<button type="button" data-f="" aria-pressed="true">All</button>';
    foreach (product_categories($site) as $x) {
        $names[$x['slug']] = $x['title'];
        $filters .= '<button type="button" data-f="' . e($x['slug']) . '" aria-pressed="false">' . e($x['title']) . '</button>';
    }
    $prods = '';
    foreach (visible($c['products']['items']) as $x) {
        $points = '';
        foreach ($x['points'] as $p) $points .= '<li>' . e($p) . '</li>';
        $prods .= '<div class="prod up" data-c="' . e($x['category']) . '">' . ($x['image'] !== '' ? '<div class="pimg"><img src="' . e($x['image']) . '" alt="' . e($x['title']) . '" width="1200" height="800" loading="lazy"></div>' : '<div class="pimg in">' . icon_svg($x['title']) . '</div>')
            . '<span class="cat">' . e($names[$x['category']] ?? '') . '</span><h3>' . e($x['title']) . '</h3><ul>' . $points . '</ul><div class="row"><span class="price">' . e($x['price'] !== '' ? $x['price'] : 'Price on request') . '</span><button type="button" class="btn" data-n="' . e($x['title']) . '">Add to quote</button></div></div>';
    }
    $benefits = '';
    foreach (visible($c['benefits']['items']) as $x) $benefits .= '<div class="benefit">' . badge($x) . '<span><b>' . e($x['title']) . '</b><span>' . e($x['text']) . '</span></span></div>';
    $body .= $sec(($prods !== '' ? heading($c['products'], 0) . '<div class="filters" id="filters">' . $filters . '</div><div class="prods" id="prods">' . $prods . '</div><p class="muted" id="noprods" hidden>No products listed here yet. Send us a request and we will help you.</p>' : '')
        . ($benefits !== '' ? '<div class="benefits up" style="margin-top:56px">' . $benefits . '</div>' : ''), 'shop');

    // Services
    $tabs = $panels = '';
    foreach ($site['services'] as $n => $s) {
        $list = '';
        foreach (visible($s['items']) as $i) $list .= '<li class="in"><a href="/' . e($s['slug'] . '/' . $i['slug']) . '">' . e($i['title']) . '</a></li>';
        $tabs .= '<button type="button" role="tab" id="t' . $n . '" aria-controls="p' . $n . '" aria-selected="' . ($n ? 'false" tabindex="-1' : 'true') . '">' . e(short_title($s)) . '</button>';
        $panels .= '<div class="panel up" role="tabpanel" id="p' . $n . '" aria-labelledby="t' . $n . '"' . ($n ? ' hidden' : '') . '><div>' . (!empty($s['image']) ? '<div class="pic"><img src="' . e($s['image']) . '" alt="" width="1200" height="800" loading="lazy"></div>' : '')
            . '<h3>' . e(short_title($s)) . '</h3><p class="tag">' . e($s['tagline']) . '</p><p class="muted">' . e($s['intro']) . '</p><div class="acts"><a href="/' . e($s['slug']) . '" class="btn pri">View details</a><a href="#quote" class="btn">Get a quote</a></div></div><ul class="list">' . $list . '</ul></div>';
    }
    if ($tabs !== '') $body .= $sec(heading($c['services'], 0) . '<div class="tabs in" role="tablist" id="tabs">' . $tabs . '</div>' . $panels, 'services');

    // Managed print steps, reasons, guides, industries, questions
    $body .= $sec(heading($c['steps'], 0) . '<p class="muted" style="margin-top:16px;max-width:620px">' . e($c['steps']['text']) . '</p>' . steps($c['steps']));
    if (visible($c['why']['items'])) $body .= $sec(heading($c['why']) . info_cards($c['why']['items']), 'why');
    $guides = '';
    foreach (visible($c['guides']['items']) as $x) {
        $guides .= '<div class="guide up">' . ($x['image'] !== '' ? '<div class="thumb"><img src="' . e($x['image']) . '" alt="" width="1200" height="800" loading="lazy"></div>' : '') . '<span class="k">' . e($x['label']) . '</span><h3>' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p>' . ($x['link'] !== '' ? '<a href="' . e($x['link']) . '">Learn more →</a>' : '') . '</div>';
    }
    if ($guides !== '') $body .= $sec(heading($c['guides']) . '<div class="guides">' . $guides . '</div>', '', 'padding-top:0');
    if (visible($c['industries']['items'])) $body .= $sec(industries($c['industries']), '', 'padding-top:0');
    $faq = '';
    foreach (visible($c['faq']['items']) as $x) $faq .= '<details class="up"><summary>' . e($x['title']) . '</summary><p>' . nl2br(e($x['text']), false) . '</p></details>';
    if ($faq !== '') $body .= $sec(heading($c['faq'], 32) . '<div class="faq">' . $faq . '</div>', 'faq', 'padding-top:0');

    $html = page($site, ['path' => '/', 'title' => $c['google']['title'], 'desc' => $c['google']['text'], 'body' => $body]);
    return str_replace('</body>', '<script src="' . asset('home.js') . "\"></script>\n</body>", $html);
}

function render_about(array $site): string {
    $c = $site['content'];
    $a = $c['about'];
    $body = '<div class="w hero phero"><div><p class="eyebrow">' . e($a['eyebrow']) . '</p><h1 class="ph1">' . e($a['title']) . '</h1>' . paragraphs($a['text'])
        . '<div class="ctas"><a href="#quote" class="btn pri">Request a Quote ' . ARROW . '</a><a href="#what" class="btn">What we do</a></div></div>'
        . ($a['image'] !== '' ? '<div class="photo up"><img src="' . e($a['image']) . '" alt="" width="1200" height="800"></div>' : logo_stage($c['slides'])) . '</div>'
        . (visible($a['items']) ? '<section><div class="w">' . heading(['eyebrow' => $a['cardsEyebrow'], 'title' => $a['cardsTitle']]) . info_cards($a['items']) . '</div></section>' : '')
        . '<section id="what" style="padding-top:0"><div class="w">' . heading($c['services']) . '<div class="cards" style="margin-bottom:72px">' . service_cards($site['services']) . '</div>' . industries($c['industries']) . '</div></section>';
    return page($site, ['path' => '/about', 'title' => 'About Us | Printec UAE', 'desc' => $c['google']['text'], 'image' => $a['image'], 'body' => $body]);
}

function render_contact(array $site): string {
    $c = $site['content']['contactPage'];
    $body = '<section style="padding-bottom:56px"><div class="w"><p class="eyebrow">' . e($c['eyebrow']) . '</p><h1 class="ph1" style="max-width:900px">' . e($c['title']) . '</h1>'
        . ($c['image'] !== '' ? '<div class="photo up wide"><img src="' . e($c['image']) . '" alt="" width="1200" height="800"></div>' : '') . '</div></section>';
    return page($site, ['path' => '/contact', 'title' => 'Contact Us | Printec UAE', 'desc' => 'Contact Printec Technologies LLC for printers, toners, managed print, document management and IT solutions in the UAE. Request a quote online.', 'body' => $body, 'quoteTitle' => $c['quoteTitle']]);
}

/** Short pages without the quote form: thank you, not found, form errors. */
function render_message(array $site, string $path, string $eyebrow, string $title, string $buttons): string {
    return page($site, ['path' => $path, 'title' => "$eyebrow | Printec UAE", 'desc' => $title, 'quoteTitle' => '', 'noindex' => true,
        'body' => '<section class="simple"><div class="w"><p class="eyebrow">' . e($eyebrow) . '</p><h1>' . e($title) . '</h1><div class="ctas">' . $buttons . '</div></div></section>']);
}

function render_service(array $site, array $s): string {
    $services = $site['services'];
    $path = '/' . $s['slug'];
    $n = number_of($services, $s['slug']);
    $visual = !empty($s['image'])
        ? picture($s, 'photo up', false)
        : '<div class="stage up"><div class="ring up"><svg class="arc" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96"/></svg><div class="core in"><span class="num" aria-hidden="true">' . $n . '</span></div></div></div>';
    $subs = sub_cards($s);
    $body = '<div class="w hero phero"><div><p class="eyebrow">Service ' . $n . '</p><h1 class="ph1">' . e($s['title']) . '</h1>'
        . ($s['tagline'] !== '' ? '<p class="ptag">' . e($s['tagline']) . '</p>' : '') . paragraphs($s['intro'])
        . '<div class="ctas"><a href="#quote" class="btn pri">Request a Quote ' . ARROW . '</a>' . ($subs !== '' ? '<a href="#included" class="btn">What’s included</a>' : '') . '</div></div>' . $visual . '</div>';
    if ($subs !== '') {
        $body .= '<section id="included"><div class="w"><p class="eyebrow">What’s included</p><h2 class="h2" style="margin-bottom:36px">' . e($s['summary']) . '</h2><div class="subs">' . $subs . '</div></div></section>';
    }
    if ($s['slug'] === 'managed-print-services') $body .= '<section style="padding-top:0"><div class="w"><p class="eyebrow">How it works</p><h2 class="h2">From assessment to ongoing savings</h2>' . steps($site['content']['steps']) . '</div></section>';
    $others = service_cards($services, $s['slug']);
    if ($others !== '') $body .= '<section style="padding-top:0"><div class="w"><p class="eyebrow">Other services</p><h2 class="h2" style="margin-bottom:36px">More from Printec</h2><div class="cards">' . $others . '</div></div></section>';
    return page($site, ['path' => $path, 'title' => $s['title'] . ' | Printec UAE', 'desc' => trim($s['summary'] . ' ' . $s['tagline']), 'image' => $s['image'] ?? '', 'body' => $body,
        'service' => $s['slug'], 'quoteTitle' => 'Get a quote for ' . $s['title'] . '.', 'crumbs' => [['/', 'Home'], [$path, $s['title']]]]);
}

function render_sub(array $site, array $s, array $i): string {
    $path = '/' . $s['slug'] . '/' . $i['slug'];
    $points = '';
    foreach ($i['points'] ?? [] as $p) $points .= '<li class="in">' . e($p) . '</li>';
    $body = '<div class="w crumbs"><nav aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/' . e($s['slug']) . '">' . e(short_title($s)) . '</a></nav></div>'
        . '<div class="w hero phero subhero"><div><p class="eyebrow">' . e($s['title']) . '</p><h1 class="ph1">' . e($i['title']) . '</h1><p class="ptag">' . e($i['text']) . '</p>'
        . paragraphs($i['details'] ?? '') . '<div class="ctas"><a href="#quote" class="btn pri">Request a Quote ' . ARROW . '</a><a href="/' . e($s['slug']) . '" class="btn">All ' . e(short_title($s)) . '</a></div></div>'
        . picture($i, 'photo up', false) . '</div>';
    if ($points !== '') $body .= '<section><div class="w"><p class="eyebrow">What you get</p><h2 class="h2" style="margin-bottom:32px">How we help</h2><ul class="list points">' . $points . '</ul></div></section>';
    $more = sub_cards($s, $i['slug']);
    if ($more !== '') $body .= '<section style="padding-top:0"><div class="w"><p class="eyebrow">' . e($s['title']) . '</p><h2 class="h2" style="margin-bottom:36px">Related services</h2><div class="subs">' . $more . '</div></div></section>';
    return page($site, ['path' => $path, 'title' => $i['title'] . ' | Printec UAE', 'desc' => $i['text'], 'image' => $i['image'] ?? '', 'body' => $body,
        'service' => $s['slug'], 'quoteTitle' => 'Get a quote for ' . $i['title'] . '.', 'crumbs' => [['/', 'Home'], ['/' . $s['slug'], $s['title']], [$path, $i['title']]]]);
}

function render_sitemap(array $services): string {
    $urls = ['', '/about', '/contact'];
    foreach ($services as $s) {
        $urls[] = '/' . $s['slug'];
        foreach (visible($s['items'] ?? []) as $i) $urls[] = '/' . $s['slug'] . '/' . $i['slug'];
    }
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) $x .= '  <url><loc>' . e(SITE_URL . $u) . "</loc></url>\n";
    return $x . "</urlset>\n";
}

/** What the public pages show: visible services and the website content. */
function site(array $services, array $content): array { return ['services' => visible($services), 'content' => $content]; }

/** Returns the page for a request path, or null when there is none. */
function render_path(array $site, string $path): ?string {
    $home = '<a href="/" class="btn pri">Back to home ' . ARROW . '</a>';
    switch ($path) {
        case '': return render_home($site);
        case 'about': return render_about($site);
        case 'contact': return render_contact($site);
        case 'thank-you': return render_message($site, '/thank-you', 'Request received', 'Thank you. Our team will contact you shortly.', $home);
        case '404': return render_message($site, '/404', 'Page not found', 'This page could not be found.', $home . '<a href="/contact" class="btn">Contact us</a>');
    }
    $parts = explode('/', $path);
    $k = find_index($site['services'], $parts[0]);
    if ($k === null || count($parts) > 2) return null;
    $service = $site['services'][$k];
    if (count($parts) === 1) return render_service($site, $service);
    $items = visible($service['items'] ?? []);
    $j = find_index($items, $parts[1]);
    return $j === null ? null : render_sub($site, $service, $items[$j]);
}
