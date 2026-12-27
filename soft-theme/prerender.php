<?php
// Build step, run by build.py: writes the ready-made pages into dist/.
$dist = $argv[1];
require $dist . '/app/render.php';
$services = default_services();
if (!$services) { fwrite(STDERR, "No services content\n"); exit(1); }
@mkdir("$dist/pages");
$put = function (string $file, string $path) use ($dist, $services) {
    $html = render_path($services, $path);
    if ($html === null) { fwrite(STDERR, "Cannot render /$path\n"); exit(1); }
    file_put_contents("$dist/$file", $html);
};
foreach (['index.html' => '', 'about.html' => 'about', 'contact.html' => 'contact'] as $f => $p) $put($f, $p);
foreach (['thank-you.html', '404.html'] as $f) file_put_contents("$dist/$f", fill_regions(file_get_contents("$dist/$f"), visible($services), ''));
foreach (visible($services) as $s) {
    $put($s['slug'] . '.html', $s['slug']);
    foreach (visible($s['items']) as $i) $put("pages/{$s['slug']}--{$i['slug']}.html", $s['slug'] . '/' . $i['slug']);
}
file_put_contents("$dist/sitemap.xml", render_sitemap(visible($services)));
