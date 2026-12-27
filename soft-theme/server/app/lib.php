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

function default_store(string $name): array { return read_store(__DIR__ . "/$name.php") ?? []; }

function saved_store(string $name): ?array {
    try { return read_store(data_dir() . "/$name.php"); } catch (RuntimeException $e) { return null; }
}

function load_services(): array { return saved_store('services') ?? default_store('services'); }

/** Website content. Sections and fields added in later versions fall back to their defaults. */
function load_content(): array {
    $content = default_store('content');
    foreach (saved_store('content') ?? [] as $section => $saved) $content[$section] = array_merge($content[$section] ?? [], $saved);
    return $content;
}

/** Runs $work while no other request can change files that use the same lock. */
function with_lock(string $name, callable $work) {
    $lock = fopen(data_dir() . "/.$name", 'c');
    flock($lock, LOCK_EX);
    try { return $work(); } finally { flock($lock, LOCK_UN); fclose($lock); }
}

/** Changes the 'services' or 'content' store, keeps a backup and saves the result. */
function update_store(string $name, callable $change): void {
    with_lock('lock', function () use ($name, $change) {
        $dir = data_dir();
        $file = "$dir/$name.php";
        $data = $change($name === 'services' ? load_services() : load_content());
        if (is_file($file)) {
            if (!is_dir("$dir/backups")) mkdir("$dir/backups", 0700);
            copy($file, "$dir/backups/$name-" . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.php');
            $old = glob("$dir/backups/$name-*.php") ?: [];
            sort($old);
            foreach (array_slice($old, 0, max(0, count($old) - 30)) as $f) unlink($f);
        }
        write_store($file, $data);
        // From the first save on, .htaccess sends page requests to page.php.
        touch(site_root() . '/uploads/.live');
    });
}

/** Counts a try from this visitor. Returns false when there were already $max in the last $seconds. */
function allow_try(string $kind, int $max, int $seconds): bool {
    return with_lock($kind . '.lock', function () use ($kind, $max, $seconds) {
        $file = data_dir() . "/$kind.php";
        $all = array_filter(read_store($file) ?? [], function ($a) { return $a['until'] > time(); });
        $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
        $ok = ($all[$ip]['n'] ?? 0) < $max;
        if ($ok) $all[$ip] = ['n' => ($all[$ip]['n'] ?? 0) + 1, 'until' => time() + $seconds];
        write_store($file, $all);
        return $ok;
    });
}

function clear_tries(string $kind): void {
    with_lock($kind . '.lock', function () use ($kind) {
        $all = read_store(data_dir() . "/$kind.php") ?? [];
        unset($all[hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '')]);
        write_store(data_dir() . "/$kind.php", $all);
    });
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
