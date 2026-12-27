<?php
// Builds dist/ from server/, images/, ../public and the content in ../src/data.
// Run: php soft-theme/build.php
$here = __DIR__;
$dist = "$here/dist";
$public = dirname($here) . '/public';
$data = dirname($here) . '/src/data';

function copy_tree(string $from, string $to): void {
    if (is_file($from)) { copy($from, $to); return; }
    if (!is_dir($to)) mkdir($to, 0755, true);
    foreach (array_diff(scandir($from), ['.', '..', 'SOURCES.md']) as $f) copy_tree("$from/$f", "$to/$f");
}
function remove_tree(string $p): void {
    if (is_dir($p)) { foreach (array_diff(scandir($p), ['.', '..']) as $f) remove_tree("$p/$f"); rmdir($p); } elseif (is_file($p)) unlink($p);
}
function fail(string $m): void { fwrite(STDERR, "$m\n"); exit(1); }

remove_tree($dist);
copy_tree("$here/server", $dist);
rename("$dist/htaccess", "$dist/.htaccess");
copy_tree("$here/images", "$dist/images");
foreach (['favicon.svg', 'logo.svg', 'logo-white.svg', 'mark.svg', 'mark-white.svg', 'og-image.png'] as $f) copy("$public/$f", "$dist/$f");
file_put_contents("$dist/robots.txt", "User-agent: *\nAllow: /\nDisallow: /thank-you\nDisallow: /admin\n\nSitemap: https://printec.ae/sitemap.xml\n");

require "$dist/app/render.php";
$services = json_decode((string) file_get_contents("$data/services.json"), true) ?: fail('services.json is not valid');
$content = json_decode((string) file_get_contents("$data/content.json"), true) ?: fail('content.json is not valid');
$keep = array_flip(['slug', 'title', 'menuLabel', 'navTitle', 'tagline', 'summary', 'intro', 'image', 'items']);
foreach ($services as &$s) $s = array_intersect_key($s, $keep);
unset($s);
write_store("$dist/app/services.php", $services);
write_store("$dist/app/content.php", $content);
array_walk_recursive($content, function ($v, $k) use ($dist) { if ($k === 'image' && $v !== '' && !is_file($dist . $v)) fail("Missing image $v"); });
array_walk_recursive($services, function ($v, $k) use ($dist) { if ($k === 'image' && $v !== '' && !is_file($dist . $v)) fail("Missing image $v"); });

$site = site($services, $content);
$pages = ['index' => '', 'about' => 'about', 'contact' => 'contact', 'thank-you' => 'thank-you', '404' => '404'];
foreach ($site['services'] as $s) {
    $pages[$s['slug']] = $s['slug'];
    foreach (visible($s['items']) as $i) $pages["pages/{$s['slug']}--{$i['slug']}"] = "{$s['slug']}/{$i['slug']}";
}
mkdir("$dist/pages");
foreach ($pages as $file => $path) file_put_contents("$dist/$file.html", render_path($site, (string) $path) ?? fail("Cannot render /$path"));
file_put_contents("$dist/sitemap.xml", render_sitemap($site['services']));
echo count($pages), " pages built\n";
