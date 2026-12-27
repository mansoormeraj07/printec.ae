<?php
// Serves the public pages from the content saved in the admin panel.
require __DIR__ . '/app/render.php';

$path = trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$site = site(load_services(), load_content());
header('Cache-Control: no-cache');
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
echo $html;
