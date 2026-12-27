<?php
// Shared helpers: content storage, escaping and small utilities. Works on PHP 7.4+.
require_once __DIR__ . '/config.php';

const DATA_GUARD = "<?php http_response_code(404); exit; ?>\n";

function site_root(): string { return dirname(__DIR__); }

/**
 * Private folder for saved content and the admin account. It sits next to the
 * website folder, so the GitHub auto-update never touches it.
 */
function data_dir(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $root = site_root();
    foreach ([dirname($root) . '/printec-data-' . basename($root), $root . '/uploads/.data'] as $d) {
        if ((is_dir($d) || @mkdir($d, 0700, true)) && is_writable($d)) return $dir = $d;
    }
    throw new RuntimeException('The data folder cannot be created. Check folder permissions in cPanel.');
}

// Data files start with a PHP guard so they never show their content if opened in a browser.
function read_store(string $file): ?array {
    if (!is_file($file)) return null;
    $raw = (string) file_get_contents($file);
    $pos = strpos($raw, "\n");
    $data = json_decode($pos === false ? '' : substr($raw, $pos + 1), true);
    return is_array($data) ? $data : null;
}

function write_store(string $file, array $data): void {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) throw new RuntimeException('The content could not be encoded.');
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp.php';
    if (file_put_contents($tmp, DATA_GUARD . $json) === false || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('The content could not be saved. Check disk space and folder permissions.');
    }
}

function default_services(): array {
    return read_store(__DIR__ . '/services.php') ?? [];
}

function load_services(): array {
    try { $saved = read_store(data_dir() . '/services.php'); } catch (RuntimeException $e) { $saved = null; }
    return $saved ?? default_services();
}

/** Runs $change on the current content under a lock, keeps a backup and saves the result. */
function update_services(callable $change): void {
    $dir = data_dir();
    $lock = fopen($dir . '/.lock', 'c');
    flock($lock, LOCK_EX);
    try {
        $file = $dir . '/services.php';
        $services = $change(load_services());
        if (is_file($file)) {
            if (!is_dir("$dir/backups")) mkdir("$dir/backups", 0700);
            copy($file, "$dir/backups/services-" . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.php');
            $old = glob("$dir/backups/services-*.php") ?: [];
            sort($old);
            foreach (array_slice($old, 0, max(0, count($old) - 30)) as $f) unlink($f);
        }
        write_store($file, array_values($services));
        // From the first save on, .htaccess sends page requests to page.php.
        touch(site_root() . '/uploads/.live');
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function slugify(string $s): string {
    $s = str_replace(['&', '+'], ' and ', $s);
    if (function_exists('iconv')) $s = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    return trim(substr($s, 0, 60), '-');
}

function find_index(array $list, string $slug): ?int {
    foreach ($list as $i => $x) if ($x['slug'] === $slug) return $i;
    return null;
}

function visible(array $list): array {
    return array_values(array_filter($list, function ($x) { return empty($x['hidden']); }));
}
