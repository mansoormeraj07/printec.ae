<?php
// Serves the public pages from the content saved in the admin panel.
require __DIR__ . '/app/render.php';

$path = trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
header('Cache-Control: no-cache');
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    echo render_sitemap(visible(load_services()));
    exit;
}
header('Content-Type: text/html; charset=utf-8');
$html = render_path(load_services(), $path);
if ($html === null) {
    http_response_code(404);
    $html = (string) file_get_contents(__DIR__ . '/404.html');
}
echo $html;
