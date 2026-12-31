<?php
// Serves the public pages from the content saved in the admin panel.
require __DIR__ . '/app/render.php';

$path = trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$content = load_content();
$live = theme_key(['content' => $content]);
// "View" in the admin panel opens /?theme=name: only that visit shows the other theme.
$try = is_string($_GET['theme'] ?? null) && isset(THEMES[$_GET['theme']]) ? $_GET['theme'] : '';
if ($try !== '') {
    $content['theme']['name'] = $try;
    header('X-Robots-Tag: noindex, nofollow');
}
$site = site(load_services(), $content);
header('Cache-Control: ' . ($try !== '' ? 'no-store' : 'no-cache'));
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo render_sitemap($site['services']);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
$html = render_path($site, $path);
if ($html === null) {
    http_response_code(404);
    $html = render_path($site, '404');
}
echo $try !== '' ? theme_preview($html, $try, $live) : $html;
