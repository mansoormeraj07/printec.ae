<?php
// Renders the public pages from the services content. Used by page.php on the
// server and by build.php when the static pages are built.
require_once __DIR__ . '/lib.php';

const SITE_URL = 'https://printec.ae';

function icon_svg(string $title): string {
    static $icons = null;
    if ($icons === null) $icons = json_decode((string) file_get_contents(__DIR__ . '/icons.json'), true);
    $t = strtolower($title);
    $key = 'doc';
    foreach ($icons['keywords'] as $pair) {
        if (strpos($t, $pair[0]) !== false) { $key = $pair[1]; break; }
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons['paths'][$key] . '</svg>';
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

/** Content for each <!--R:name--> region in the page shells. */
function region(string $name, array $services, string $path, string $selected): ?string {
    $li = function (string $u, string $label, string $attrs = '') use ($path) {
        return '<a href="' . e($u) . '"' . ($u === $path ? $attrs . ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    };
    switch ($name) {
        case 'nav':
            $h = $li('/', 'Home', ' class="on"');
            foreach ($services as $s) if (($s['menuLabel'] ?? '') !== '') $h .= $li('/' . $s['slug'], $s['menuLabel'], ' class="on"');
            return $h . $li('/about', 'About', ' class="on"') . $li('/contact', 'Contact', ' class="on"');
        case 'mnav':
            $h = $li('/', 'Home');
            foreach ($services as $s) $h .= $li('/' . $s['slug'], short_title($s));
            return $h . $li('/about', 'About Us') . $li('/contact', 'Contact Us');
        case 'footer':
            $h = '';
            foreach ($services as $s) $h .= '<li>' . $li('/' . $s['slug'], $s['title']) . '</li>';
            return $h;
        case 'options':
            $h = '';
            foreach ($services as $s) $h .= '<option' . ($s['slug'] === $selected ? ' selected' : '') . '>' . e($s['title']) . '</option>';
            return $h . '<option>Other / not sure</option>';
        case 'services':
            return service_cards($services);
        case 'data':
            $d = [];
            foreach ($services as $s) {
                $items = [];
                foreach (visible($s['items'] ?? []) as $i) $items[] = [$i['title'], '/' . $s['slug'] . '/' . $i['slug']];
                $d[] = ['t' => short_title($s), 'g' => $s['tagline'], 'd' => $s['intro'], 'm' => $s['image'] ?? '', 'u' => '/' . $s['slug'], 'i' => $items];
            }
            return '<script type="application/json" id="svc-data">' . json_encode($d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    }
    return null;
}

function fill_regions(string $html, array $services, string $path, string $selected = ''): string {
    return (string) preg_replace_callback('~<!--R:(\w+)-->.*?<!--/R-->~s', function ($m) use ($services, $path, $selected) {
        $h = region($m[1], $services, $path, $selected);
        return $h === null ? $m[0] : "<!--R:$m[1]-->$h<!--/R-->";
    }, $html);
}

function paragraphs(string $text): string {
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim($text)) ?: [] as $p) if (trim($p) !== '') $out .= '<p class="lead">' . nl2br(e(trim($p)), false) . '</p>';
    return $out;
}

const ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

function shell(array $services, string $path, string $selected, string $title, string $desc, string $image, string $body, string $quoteTitle, array $crumbs): string {
    $html = (string) file_get_contents(__DIR__ . '/shell.html');
    $list = [];
    foreach ($crumbs as $n => $c) $list[] = ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $c[1], 'item' => SITE_URL . $c[0]];
    $ld = json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $html = strtr($html, [
        '__PATH__' => e($path), '__TITLE__' => e($title), '__DESC__' => e($desc), '__QUOTE_TITLE__' => e($quoteTitle),
        SITE_URL . '/og-image.png' => $image !== '' ? SITE_URL . e($image) : SITE_URL . '/og-image.png',
        '<!--LD-->' => '<script type="application/ld+json">' . $ld . '</script>',
        '<!--BODY-->' => $body,
    ]);
    return fill_regions($html, $services, $path, $selected);
}

function render_service(array $services, array $s): string {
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
    if ($s['slug'] === 'managed-print-services') $body .= (string) file_get_contents(__DIR__ . '/mps-steps.html');
    $others = service_cards($services, $s['slug']);
    if ($others !== '') $body .= '<section style="padding-top:0"><div class="w"><p class="eyebrow">Other services</p><h2 class="h2" style="margin-bottom:36px">More from Printec</h2><div class="cards">' . $others . '</div></div></section>';
    return shell($services, $path, $s['slug'], $s['title'], trim($s['summary'] . ' ' . $s['tagline']), $s['image'] ?? '', $body,
        'Get a quote for ' . $s['title'] . '.', [['/', 'Home'], [$path, $s['title']]]);
}

function render_sub(array $services, array $s, array $i): string {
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
    return shell($services, $path, $s['slug'], $i['title'], $i['text'], $i['image'] ?? '', $body,
        'Get a quote for ' . $i['title'] . '.', [['/', 'Home'], ['/' . $s['slug'], $s['title']], [$path, $i['title']]]);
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

/** Returns the page for a request path, or null when there is none. */
function render_path(array $all, string $path): ?string {
    $services = visible($all);
    $static = ['' => 'index.html', 'about' => 'about.html', 'contact' => 'contact.html'];
    if (isset($static[$path])) return fill_regions((string) file_get_contents(site_root() . '/' . $static[$path]), $services, '/' . $path);
    $parts = explode('/', $path);
    $k = find_index($services, $parts[0]);
    if ($k === null || count($parts) > 2) return null;
    if (count($parts) === 1) return render_service($services, $services[$k]);
    $items = visible($services[$k]['items'] ?? []);
    $j = find_index($items, $parts[1]);
    return $j === null ? null : render_sub($services, $services[$k], $items[$j]);
}
