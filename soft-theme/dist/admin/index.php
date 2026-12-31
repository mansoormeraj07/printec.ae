<?php
// Printec admin panel: services, website sections, images and quote requests.
require __DIR__ . '/../app/lib.php';
require __DIR__ . '/../app/schema.php';
require __DIR__ . '/../app/themes.php';

const RESERVED = ['about', 'contact', 'admin', 'app', 'pages', 'images', 'uploads', 'assets', 'thank-you', '404', 'index', 'page', 'cgi-bin', 'webmail', 'cpanel'];
const MAX_UPLOAD = 12 * 1024 * 1024;

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' blob:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
ini_set('session.use_strict_mode', '1');
session_name('printec_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

class UserError extends Exception {}

function post(string $k, int $max = 200): string {
    $v = $_POST[$k] ?? '';
    $v = is_string($v) ? str_replace("\r\n", "\n", trim($v)) : '';
    if (preg_match('//u', $v) !== 1) throw new UserError('The text contains characters that cannot be read. Please type it again.');
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : $v;
}
function required(string $k, string $label, int $max = 200): string {
    $v = post($k, $max);
    if ($v === '') throw new UserError("$label is required.");
    return $v;
}
function go(string $query = '', string $msg = ''): void {
    if ($msg !== '') $_SESSION['flash'] = $msg;
    header('Location: /admin/' . ($query !== '' ? '?' . $query : ''), true, 303);
    exit;
}

// ---------- account ----------
function account_file(): string { return data_dir() . '/account.php'; }
function account(): ?array { return read_store(account_file()); }
function fingerprint(array $a): string { return hash('sha256', $a['password']); }
function logged_in(): bool {
    $a = account();
    return $a !== null && isset($_SESSION['auth']) && hash_equals(fingerprint($a), $_SESSION['auth']);
}
function start_login(array $a): void {
    session_regenerate_id(true);
    $_SESSION['auth'] = fingerprint($a);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function new_password(): string {
    $p = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (strlen($p) < 10) throw new UserError('The password needs at least 10 characters.');
    if (strlen($p) > 72) throw new UserError('The password can have at most 72 characters.');
    if ($p !== ($_POST['password2'] ?? '')) throw new UserError('The two passwords do not match.');
    return $p;
}
/** Stops password guessing: 6 wrong tries lock an address for 15 minutes. */
function check_tries(): void {
    // Counted before the password is checked, so parallel tries cannot slip through.
    if (!allow_try('attempts', 6, 900)) throw new UserError('Too many wrong tries. Please wait 15 minutes and try again.');
}

// ---------- images ----------
/** Returns the new image path, or the current one when nothing was uploaded. */
function handle_image(string $current): string {
    $f = $_FILES['image'] ?? null;
    if (!$f || !is_int($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return isset($_POST['remove_image']) ? '' : $current;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_UPLOAD) throw new UserError('This image is too large. Please choose a smaller one.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new UserError('The image did not upload. Please try again.');
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) throw new UserError('Please choose a JPG, PNG or WebP image.');
    if ($info[0] * $info[1] > 40000000) throw new UserError('This image has too many pixels. Please choose one under 40 megapixels.');
    $dir = site_root() . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755);
    $name = gmdate('Ymd') . '-' . bin2hex(random_bytes(8));
    $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($f['tmp_name'])) : false;
    if ($src) {
        $scale = min(1, 1600 / max($info[0], $info[1]));
        $w = max(1, (int) round($info[0] * $scale));
        $h = max(1, (int) round($info[1] * $scale));
        $dst = imagecreatetruecolor($w, $h);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
        $ok = imagejpeg($dst, "$dir/$name.jpg", 85);
        $name .= '.jpg';
    } elseif (!function_exists('imagecreatefromstring')) {
        $name .= '.' . $types[$info[2]];
        $ok = move_uploaded_file($f['tmp_name'], "$dir/$name");
    } else {
        throw new UserError('This image file is damaged. Please choose another one.');
    }
    if (!$ok) throw new UserError('The image could not be saved. Check disk space in cPanel.');
    chmod("$dir/$name", 0644);
    return "/uploads/$name";
}

// ---------- content actions ----------
function unique_slug(string $title, array $list, array $reserved = []): string {
    $base = slugify($title);
    if ($base === '') $base = 'service';
    $slug = $base;
    for ($n = 2; find_index($list, $slug) !== null || in_array($slug, $reserved, true); $n++) $slug = "$base-$n";
    return $slug;
}
function index_or_fail(array $list, string $slug): int {
    $k = find_index($list, $slug);
    if ($k === null) throw new UserError('This item no longer exists. It may have been deleted.');
    return $k;
}
function save_service(string $slug): string {
    $in = [
        'title' => required('title', 'Name', 90), 'navTitle' => post('navTitle', 60), 'menuLabel' => post('menuLabel', 24),
        'tagline' => post('tagline', 160), 'summary' => required('summary', 'Short summary', 220), 'intro' => required('intro', 'Description', 1500),
        'hidden' => !isset($_POST['visible']),
    ];
    if ($slug !== '') index_or_fail(load_services(), $slug);
    $image = handle_image(post('current_image', 300));
    update_store('services', function (array $all) use (&$slug, $in, $image) {
        if ($slug === '') {
            $slug = unique_slug($in['title'], $all, RESERVED);
            $all[] = ['slug' => $slug, 'items' => []];
        }
        $k = index_or_fail($all, $slug);
        $all[$k] = array_merge($all[$k], $in, ['image' => checked_image($image)]);
        return $all;
    });
    return $slug;
}
/** Reads the submitted fields of a website section or one of its items. */
function read_fields(array $fields): array {
    $out = [];
    foreach ($fields as $name => [$type, $label, $o]) {
        $max = $o['max'] ?? 200;
        if ($type === 'image') continue;
        if ($type === 'lines') {
            $out[$name] = array_slice(array_values(array_filter(array_map('trim', explode("\n", post($name, 2000))), 'strlen')), 0, $o['count'] ?? 12);
            continue;
        }
        $v = !empty($o['req']) ? required($name, $label, $max) : post($name, $max);
        if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new UserError("$label: please enter a valid email address.");
        if ($type === 'link' && $v !== '' && !preg_match('~^(/(?!/)|#|https?://|mailto:|tel:)[^\s"<>]*$~i', $v)) throw new UserError("$label: please start with /, # or https://");
        $out[$name] = $v;
    }
    // Last, so that nothing is uploaded when another field has a mistake.
    if (isset($fields['image'])) $out['image'] = checked_image(handle_image(post('current_image', 300)));
    return $out;
}
function section_or_fail(string $section, bool $items = false): array {
    $def = schema()[$section] ?? null;
    if ($def === null || ($items && !isset($def['items']))) throw new UserError('This section does not exist.');
    return $def;
}
function save_section(string $section): void {
    $in = read_fields(section_or_fail($section)['fields']);
    update_store('content', function (array $all) use ($section, $in) {
        $all[$section] = array_merge($all[$section], $in);
        return $all;
    });
}
function save_item(string $section, string $slug): string {
    $def = section_or_fail($section, true);
    if ($slug !== '') index_or_fail(load_content()[$section]['items'], $slug);
    $in = read_fields($def['items']) + ['hidden' => !isset($_POST['visible'])];
    update_store('content', function (array $all) use ($section, &$slug, $in) {
        if ($slug === '') {
            $slug = unique_slug($in['title'], $all[$section]['items']);
            $all[$section]['items'][] = ['slug' => $slug];
        }
        $k = index_or_fail($all[$section]['items'], $slug);
        $all[$section]['items'][$k] = array_merge($all[$section]['items'][$k], $in);
        return $all;
    });
    return $slug;
}
function save_sub(string $parent, string $slug): string {
    $in = [
        'title' => required('title', 'Name', 90), 'text' => required('text', 'Short text', 220), 'details' => post('details', 4000),
        'points' => array_slice(array_values(array_filter(array_map('trim', explode("\n", post('points', 1500))), 'strlen')), 0, 12),
        'hidden' => !isset($_POST['visible']),
    ];
    $services = load_services();
    $s = $services[index_or_fail($services, $parent)];
    if ($slug !== '') index_or_fail($s['items'], $slug);
    $image = handle_image(post('current_image', 300));
    update_store('services', function (array $all) use ($parent, &$slug, $in, $image) {
        $k = index_or_fail($all, $parent);
        if ($slug === '') {
            $slug = unique_slug($in['title'], $all[$k]['items']);
            $all[$k]['items'][] = ['slug' => $slug];
        }
        $j = index_or_fail($all[$k]['items'], $slug);
        $all[$k]['items'][$j] = array_merge($all[$k]['items'][$j], $in, ['image' => checked_image($image)]);
        return $all;
    });
    return $slug;
}
/** Only images that belong to this website are accepted. */
function checked_image(string $p): string {
    return preg_match('~^/(uploads|images/services|images/home)/[A-Za-z0-9_-]+\.(jpg|png|webp)$~', $p) && is_file(site_root() . $p) ? $p : '';
}
function change_list(array $list, string $slug, string $do): array {
    $k = index_or_fail($list, $slug);
    if ($do === 'delete') { array_splice($list, $k, 1); return $list; }
    if ($do === 'toggle') { $list[$k]['hidden'] = empty($list[$k]['hidden']); return $list; }
    $to = $do === 'up' ? $k - 1 : $k + 1;
    if (isset($list[$to])) { $x = $list[$k]; $list[$k] = $list[$to]; $list[$to] = $x; }
    return $list;
}

// ---------- requests ----------
$error = '';
$get = function (string $k): string { return is_string($_GET[$k] ?? null) ? $_GET[$k] : ''; };
$view = $get('view');
try {
    $has_account = account() !== null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new UserError('This image is too large for the server. Please choose a smaller one.');
        if (!hash_equals($_SESSION['csrf'], is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) throw new UserError('This page was open for too long. Please try again.');
        $do = post('do');
        if ($do === 'setup' && !$has_account) {
            check_tries();
            $code = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', post('code')));
            if (!hash_equals(SETUP_CODE_SHA256, hash('sha256', $code))) throw new UserError('The setup code is not correct.');
            $a = ['user' => required('user', 'Username', 60), 'password' => password_hash(new_password(), PASSWORD_BCRYPT)];
            write_store(account_file(), $a);
            clear_tries('attempts');
            start_login($a);
            go('', 'Welcome. Your admin account is ready.');
        }
        if ($do === 'login' && $has_account) {
            check_tries();
            $a = account();
            $ok = password_verify(is_string($_POST['password'] ?? null) ? $_POST['password'] : '', $a['password']);
            if (!$ok || !hash_equals(strtolower($a['user']), strtolower(post('user', 60)))) throw new UserError('The username or password is not correct.');
            clear_tries('attempts');
            start_login($a);
            go();
        }
        if (!logged_in()) go();
        switch ($do) {
            case 'logout':
                $_SESSION = [];
                session_regenerate_id(true);
                go();
            case 'password':
                $a = account();
                check_tries();
                if (!password_verify(is_string($_POST['old'] ?? null) ? $_POST['old'] : '', $a['password'])) throw new UserError('The current password is not correct.');
                clear_tries('attempts');
                $a['password'] = password_hash(new_password(), PASSWORD_BCRYPT);
                write_store(account_file(), $a);
                start_login($a);
                go('', 'Password changed.');
            case 'save_service':
                $slug = save_service($get('service'));
                go('view=service&service=' . rawurlencode($slug), 'Saved. The website is updated.');
            case 'save_sub':
                $slug = save_sub($get('service'), $get('sub'));
                go('view=sub&service=' . rawurlencode($get('service')) . '&sub=' . rawurlencode($slug), 'Saved. The website is updated.');
            case 'up': case 'down': case 'toggle': case 'delete':
                $service = post('service');
                $sub = post('sub');
                $section = post('section');
                $done = ['delete' => 'Deleted.', 'toggle' => 'Updated.', 'up' => 'Order updated.', 'down' => 'Order updated.'][$do];
                if ($section !== '') {
                    section_or_fail($section, true);
                    update_store('content', function (array $all) use ($section, $sub, $do) {
                        $all[$section]['items'] = change_list($all[$section]['items'], $sub, $do);
                        return $all;
                    });
                    go('view=section&section=' . rawurlencode($section) . '#items', $done);
                }
                update_store('services', function (array $all) use ($service, $sub, $do) {
                    if ($sub === '') return change_list($all, $service, $do);
                    $k = index_or_fail($all, $service);
                    $all[$k]['items'] = change_list($all[$k]['items'], $sub, $do);
                    return $all;
                });
                go($sub === '' ? 'view=services' : 'view=service&service=' . rawurlencode($service) . '#subs', $done);
            case 'save_section':
                save_section($get('section'));
                go('view=section&section=' . rawurlencode($get('section')), 'Saved. The website is updated.');
            case 'save_item':
                $slug = save_item($get('section'), $get('item'));
                go('view=item&section=' . rawurlencode($get('section')) . '&item=' . rawurlencode($slug), 'Saved. The website is updated.');
            case 'save_theme':
                $key = post('theme');
                if (!isset(THEMES[$key])) throw new UserError('This theme does not exist.');
                update_store('content', function (array $all) use ($key) {
                    $all['theme'] = ['name' => $key];
                    return $all;
                });
                go('view=themes', 'The website now uses ' . THEMES[$key]['name'] . '.');
            case 'request_done': case 'request_delete':
                with_lock('requests.lock', function () use ($do) {
                    $file = data_dir() . '/requests.php';
                    $all = read_store($file) ?? [];
                    $k = index_or_fail($all, post('request'));
                    if ($do === 'request_delete') array_splice($all, $k, 1);
                    else $all[$k]['done'] = empty($all[$k]['done']);
                    write_store($file, $all);
                });
                go('view=requests', $do === 'request_delete' ? 'Deleted.' : 'Updated.');
        }
        go();
    }
} catch (UserError $x) {
    $error = $x->getMessage();
} catch (RuntimeException $x) {
    $error = $x->getMessage();
    $has_account = $has_account ?? true;
}

// ---------- pages ----------
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
$in = false;
try { $in = logged_in(); } catch (RuntimeException $x) { $error = $x->getMessage(); }

function field(string $name, string $label, string $value, string $hint = '', int $max = 200, int $rows = 0, bool $req = false): string {
    $a = 'id="f-' . $name . '" name="' . $name . '" maxlength="' . $max . '"' . ($req ? ' required' : '') . ($hint !== '' ? ' aria-describedby="h-' . $name . '"' : '');
    return '<div class="field"><label for="f-' . $name . '">' . e($label) . ($req ? '' : ' <i>optional</i>') . '</label>'
        . ($rows ? "<textarea $a rows=\"$rows\">" . "\n" . e($value) . '</textarea>' : "<input type=\"text\" $a value=\"" . e($value) . '">')
        . ($hint !== '' ? '<small id="h-' . $name . '">' . e($hint) . '</small>' : '') . '</div>';
}
function image_field(string $image, string $hint = ''): string {
    return '<div class="field image-field"><span class="label">Image</span><div class="preview' . ($image === '' ? ' empty' : '') . '"><img id="preview" alt="" ' . ($image !== '' ? 'src="' . e($image) . '"' : 'hidden') . '><span>No image yet</span></div>'
        . '<input type="hidden" name="current_image" value="' . e($image) . '">'
        . '<label class="btn" for="image">Choose image</label><input class="file" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">'
        . '<small id="image-note">JPG, PNG or WebP. A wide photo looks best (for example 1200 × 800).' . ($hint !== '' ? ' ' . e($hint) : '') . '</small>'
        . ($image !== '' ? '<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>' : '') . '</div>';
}
/** One line in a list. $ids are the hidden form values that identify the item. */
function row(array $x, string $edit, array $ids, bool $first, bool $last, string $meta, string $csrf, bool $pic = true): string {
    $hidden = '';
    foreach ($ids as $k => $id) $hidden .= '<input type="hidden" name="' . $k . '" value="' . e($id) . '">';
    $b = function (string $do, string $label, string $text, bool $off = false, string $attr = '') {
        return '<button class="btn small" name="do" value="' . $do . '" aria-label="' . e($label) . '"' . ($off ? ' disabled' : '') . $attr . '>' . $text . '</button>';
    };
    $t = $x['title'];
    return '<li class="row' . (!empty($x['hidden']) ? ' off' : '') . ($pic ? '' : ' nopic') . '">' . (!$pic ? '' : '<a class="pic" href="' . e($edit) . '" tabindex="-1" aria-hidden="true">' . (!empty($x['image']) ? '<img src="' . e($x['image']) . '" alt="" loading="lazy">' : '<span>No image</span>') . '</a>')
        . '<div class="info"><a href="' . e($edit) . '"><strong>' . e($t) . '</strong></a><span>' . e($meta) . (!empty($x['hidden']) ? ' <em>Hidden</em>' : '') . '</span></div>'
        . '<form method="post" action="/admin/" class="tools">' . $csrf . $hidden
        . '<a class="btn small main" href="' . e($edit) . '">Edit</a>' . $b('up', "Move $t up", '↑', $first) . $b('down', "Move $t down", '↓', $last)
        . $b('toggle', (!empty($x['hidden']) ? 'Show ' : 'Hide ') . $t, !empty($x['hidden']) ? 'Show' : 'Hide')
        . $b('delete', "Delete $t", 'Delete', false, ' data-confirm="Delete “' . e($t) . '”? This cannot be undone here."') . '</form></li>';
}

/** Form fields for a section or item. The image goes in the right column. */
function form_columns(array $fields, callable $val, string $image, array $content, string $extra = ''): string {
    $left = '';
    $right = '';
    foreach ($fields as $name => [$type, $label, $o]) {
        $hint = $o['hint'] ?? '';
        if ($type === 'image') {
            $right .= image_field($image, $hint);
        } elseif ($type === 'icon' || $type === 'category') {
            $options = $type === 'icon'
                ? ['shield' => 'Shield', 'tool' => 'Tools', 'coin' => 'Money', 'user' => 'Person', 'link' => 'Link', 'print' => 'Printer', 'scan' => 'Scanner', 'drop' => 'Ink drop', 'box' => 'Box', 'doc' => 'Document', 'net' => 'Network', 'cloud' => 'Cloud', 'chart' => 'Chart', 'search' => 'Search', 'flow' => 'Workflow', 'eye' => 'Eye', 'phone' => 'Phone', 'mail' => 'Mail', 'chat' => 'Chat', 'clock' => 'Clock', 'pin' => 'Map pin']
                : array_column(array_filter($content['categories']['items'], function ($c) { return $c['link'] === ''; }), 'title', 'slug') + ['' => 'None'];
            $h = '';
            foreach ($options as $k => $t) $h .= '<option value="' . e((string) $k) . '"' . ((string) $k === $val($name) ? ' selected' : '') . '>' . e($t) . '</option>';
            $left .= '<div class="field"><label for="f-' . $name . '">' . e($label) . '</label><select id="f-' . $name . '" name="' . $name . '">' . $h . '</select>' . ($hint !== '' ? '<small>' . e($hint) . '</small>' : '') . '</div>';
        } else {
            $left .= field($name, $label, $val($name), $hint, $type === 'lines' ? 2000 : ($o['max'] ?? 200), $type === 'area' || $type === 'lines' ? ($o['rows'] ?? 4) : 0, !empty($o['req']));
        }
    }
    $right .= $extra;
    return $right === '' ? '<div class="single">' . $left . '</div>' : '<div class="cols"><div>' . $left . '</div><div>' . $right . '</div></div>';
}

$title = 'Dashboard';
$body = '';
if (!$in) {
    if (empty($has_account)) {
        $title = 'Set up the admin panel';
        $body = '<form method="post" action="/admin/" class="card narrow"><h1>Set up the admin panel</h1><p>Enter your setup code, then choose your own username and password.</p>' . $csrf . '<input type="hidden" name="do" value="setup">'
            . '<div class="field"><label for="code">Setup code</label><input id="code" name="code" autocomplete="off" required></div>'
            . '<div class="field"><label for="user">Username</label><input id="user" name="user" autocomplete="username" maxlength="60" required></div>'
            . '<div class="field"><label for="password">New password</label><input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>At least 10 characters.</small></div>'
            . '<div class="field"><label for="password2">Repeat password</label><input type="password" id="password2" name="password2" autocomplete="new-password" required></div><button class="btn main">Create account</button></form>';
    } else {
        $title = 'Log in';
        $body = '<form method="post" action="/admin/" class="card narrow"><h1>Log in</h1>' . $csrf . '<input type="hidden" name="do" value="login">'
            . '<div class="field"><label for="user">Username</label><input id="user" name="user" autocomplete="username" required></div>'
            . '<div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div><button class="btn main">Log in</button></form>';
    }
} else {
    $services = load_services();
    $k = find_index($services, $get('service'));
    $s = $k === null ? null : $services[$k];
    // After an error, show what was typed instead of the saved text.
    $typed = $error !== '' && in_array($_POST['do'] ?? '', ['save_service', 'save_sub', 'save_section', 'save_item'], true);
    $val = function (array $x, string $key) use ($typed) {
        if ($typed) return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        return is_array($x[$key] ?? '') ? implode("\n", $x[$key]) : (string) ($x[$key] ?? '');
    };
    $shown = function (array $x) use ($typed) { return $typed ? isset($_POST['visible']) : empty($x['hidden']); };
    $check = function (array $x) use ($shown) { return '<label class="check"><input type="checkbox" name="visible" value="1"' . ($shown($x) ? ' checked' : '') . '> Show on the website</label>'; };
    $image = function (array $x) use ($typed) { return checked_image($typed && is_string($_POST['current_image'] ?? null) ? $_POST['current_image'] : (string) ($x['image'] ?? '')); };

    if ($view === 'password') {
        $title = 'Change password';
        $body = '<form method="post" action="/admin/?view=password" class="card narrow"><h1>Change password</h1>' . $csrf . '<input type="hidden" name="do" value="password">'
            . '<div class="field"><label for="old">Current password</label><input type="password" id="old" name="old" autocomplete="current-password" required></div>'
            . '<div class="field"><label for="password">New password</label><input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>At least 10 characters.</small></div>'
            . '<div class="field"><label for="password2">Repeat new password</label><input type="password" id="password2" name="password2" autocomplete="new-password" required></div><button class="btn main">Save password</button></form>';
    } elseif ($view === 'service' && ($s || $get('service') === '')) {
        $x = $s ?? [];
        $title = $s ? $s['title'] : 'Add a service';
        $body = '<p class="back"><a href="/admin/?view=services">← Services</a></p><div class="head"><h1>' . e($title) . '</h1>' . ($s && empty($s['hidden']) ? '<a class="btn" href="/' . e($s['slug']) . '" target="_blank" rel="noopener">View page</a>' : '') . '</div>'
            . '<form method="post" enctype="multipart/form-data" action="/admin/?view=service&amp;service=' . e($s['slug'] ?? '') . '" class="card edit">' . $csrf . '<input type="hidden" name="do" value="save_service">'
            . '<div class="cols"><div>' . field('title', 'Name', $val($x, 'title'), '', 90, 0, true) . field('tagline', 'Tagline', $val($x, 'tagline'), 'One line under the name.', 160)
            . field('summary', 'Short summary', $val($x, 'summary'), 'Shown on cards and in Google results.', 220, 2, true) . field('intro', 'Description', $val($x, 'intro'), 'Leave an empty line to start a new paragraph.', 1500, 6, true)
            . '<div class="two">' . field('navTitle', 'Short name', $val($x, 'navTitle'), 'Used in the phone menu and tabs.', 60) . field('menuLabel', 'Top menu label', $val($x, 'menuLabel'), 'Leave empty to keep it out of the top menu. Space is limited there.', 24) . '</div></div>'
            . '<div>' . image_field($image($x)) . $check($x) . '</div></div><div class="save"><button class="btn main">Save</button></div></form>';
        if ($s) {
            $n = count($s['items']);
            $body .= '<div class="head" id="subs"><h2>Sub-services <span class="count">' . $n . '</span></h2><a class="btn main" href="/admin/?view=sub&amp;service=' . e($s['slug']) . '">+ Add sub-service</a></div>';
            $rows = '';
            foreach ($s['items'] as $j => $i) $rows .= row($i, '/admin/?view=sub&service=' . $s['slug'] . '&sub=' . $i['slug'], ['service' => $s['slug'], 'sub' => $i['slug']], $j === 0, $j === $n - 1, $i['text'], $csrf);
            $body .= $rows !== '' ? '<ul class="rows">' . $rows . '</ul>' : '<p class="card">No sub-services yet. Add the first one.</p>';
        }
    } elseif ($view === 'sub' && $s) {
        $j = find_index($s['items'], $get('sub'));
        if ($j === null && $get('sub') !== '') go('view=service&service=' . rawurlencode($s['slug']));
        $x = $j === null ? [] : $s['items'][$j];
        $title = $x['title'] ?? 'Add a sub-service';
        $live = $x && empty($x['hidden']) && empty($s['hidden']);
        $body = '<p class="back"><a href="/admin/?view=service&amp;service=' . e($s['slug']) . '#subs">← ' . e($s['title']) . '</a></p><div class="head"><h1>' . e($title) . '</h1>' . ($live ? '<a class="btn" href="/' . e($s['slug'] . '/' . $x['slug']) . '" target="_blank" rel="noopener">View page</a>' : '') . '</div>'
            . '<form method="post" enctype="multipart/form-data" action="/admin/?view=sub&amp;service=' . e($s['slug']) . '&amp;sub=' . e($x['slug'] ?? '') . '" class="card edit">' . $csrf . '<input type="hidden" name="do" value="save_sub">'
            . '<div class="cols"><div>' . field('title', 'Name', $val($x, 'title'), '', 90, 0, true) . field('text', 'Short text', $val($x, 'text'), 'Shown on the card and in Google results.', 220, 2, true)
            . field('details', 'Description', $val($x, 'details'), 'Leave an empty line to start a new paragraph.', 4000, 7) . field('points', 'Key points', $val($x, 'points'), 'One point per line, up to 12.', 1500, 5)
            . '</div><div>' . image_field($image($x)) . $check($x) . '</div></div><div class="save"><button class="btn main">Save</button></div></form>';
    } elseif (($view === 'section' || $view === 'item') && isset(schema()[$get('section')])) {
        $section = $get('section');
        $def = schema()[$section];
        $content = load_content();
        $data = $content[$section];
        $url = '/admin/?view=section&section=' . $section;
        $back = function (string $u, string $t) { return '<p class="back"><a href="' . e($u) . '">← ' . e($t) . '</a></p>'; };
        $form = function (string $action, string $do, string $inner) use ($csrf) {
            return '<form method="post" enctype="multipart/form-data" action="' . e($action) . '" class="card edit">' . $csrf . '<input type="hidden" name="do" value="' . $do . '">' . $inner . '<div class="save"><button class="btn main">Save</button></div></form>';
        };
        $k = $view === 'item' && isset($def['items']) ? find_index($data['items'], $get('item')) : null;
        if ($view === 'item' && isset($def['items']) && ($k !== null || $get('item') === '')) {
            $x = $k === null ? [] : $data['items'][$k];
            $title = $x['title'] ?? 'Add ' . $def['item'];
            $body = $back($url . '#items', $def['name']) . '<div class="head"><h1>' . e($title) . '</h1></div>'
                . $form('/admin/?view=item&section=' . $section . '&item=' . ($x['slug'] ?? ''), 'save_item', form_columns($def['items'], function ($n) use ($val, $x) { return $val($x, $n); }, $image($x), $content, $check($x)));
        } else {
            $title = $def['name'];
            $body = $back('/admin/', 'Dashboard') . '<div class="head"><h1>' . e($title) . '</h1></div>';
            if ($def['fields']) $body .= $form($url, 'save_section', form_columns($def['fields'], function ($n) use ($val, $data) { return $val($data, $n); }, $image($data), $content));
            if (isset($def['items'])) {
                $n = count($data['items']);
                $body .= '<div class="head" id="items"><h2>List <span class="count">' . $n . '</span></h2><a class="btn main" href="/admin/?view=item&amp;section=' . $section . '">+ Add ' . e($def['item']) . '</a></div>';
                $names = array_column($content['categories']['items'], 'title', 'slug');
                $rows = '';
                foreach ($data['items'] as $j => $x) {
                    $meta = $section === 'products' ? ($names[$x['category']] ?? 'No category') : ($x['text'] ?? '');
                    $rows .= row($x, '/admin/?view=item&section=' . $section . '&item=' . $x['slug'], ['section' => $section, 'sub' => $x['slug']], $j === 0, $j === $n - 1, $meta, $csrf, isset($def['items']['image']));
                }
                $body .= $rows !== '' ? '<ul class="rows">' . $rows . '</ul>' : '<p class="card">Nothing here yet. Add the first one.</p>';
            }
        }
    } elseif ($view === 'themes') {
        $title = 'Theme';
        $now = theme_key(['content' => load_content()]);
        $body = '<p class="back"><a href="/admin/">← Dashboard</a></p><div class="head"><h1>Theme</h1></div><p class="lead">A theme changes how the website looks. Your text, images, products and quote requests stay the same, and you can switch back at any time.</p><ul class="themes">';
        foreach (THEMES as $key => $t) {
            $body .= '<li class="card' . ($key === $now ? ' now' : '') . '"><img src="/assets/themes/shots/' . $key . '.jpg?v=' . substr((string) md5_file(site_root() . "/assets/themes/shots/$key.jpg"), 0, 8) . '" alt="Home page in ' . e($t['name']) . '" width="800" height="500" loading="lazy"><div class="about"><h2>' . e($t['name']) . '</h2><p>' . e($t['about']) . '</p>'
                . '<form method="post" action="/admin/?view=themes" class="tools">' . $csrf . '<input type="hidden" name="theme" value="' . $key . '">'
                . ($key === $now ? '<strong class="current">In use now</strong>' : '<button class="btn small main" name="do" value="save_theme" aria-label="Use ' . e($t['name']) . '">Use this theme</button>')
                . '<a class="btn small" href="/?theme=' . $key . '" target="_blank" rel="noopener" aria-label="Preview ' . e($t['name']) . '">Preview</a></form></div></li>';
        }
        $body .= '</ul>';
    } elseif ($view === 'requests') {
        $title = 'Quote requests';
        $requests = read_store(data_dir() . '/requests.php') ?? [];
        $body = '<p class="back"><a href="/admin/">← Dashboard</a></p><div class="head"><h1>Quote requests</h1></div>';
        if (load_content()['contact']['quoteEmail'] === '') $body .= '<p class="msg">To get these by email too, add an address under <a href="/admin/?view=section&amp;section=contact">Contact details</a>.</p>';
        foreach ($requests as $q) {
            $t = (new DateTime('@' . $q['time']))->setTimezone(new DateTimeZone('Asia/Dubai'))->format('j M Y, g:i A');
            $body .= '<article class="card request' . (!empty($q['done']) ? ' done' : '') . '"><div class="head"><div><h2>' . e($q['name']) . ($q['company'] !== '' ? ' <span class="count">' . e($q['company']) . '</span>' : '') . '</h2><span class="meta">' . e($t . ' (UAE) · ' . $q['service']) . (!empty($q['done']) ? ' · Done' : '') . '</span></div>'
                . '<form method="post" action="/admin/?view=requests" class="tools">' . $csrf . '<input type="hidden" name="request" value="' . e($q['slug']) . '"><button class="btn small" name="do" value="request_done">' . (!empty($q['done']) ? 'Mark as new' : 'Mark as done') . '</button><button class="btn small" name="do" value="request_delete" data-confirm="Delete the request from ' . e($q['name']) . '? This cannot be undone.">Delete</button></form></div>'
                . '<p><a href="mailto:' . e($q['email']) . '">' . e($q['email']) . '</a> · <a href="tel:' . e(preg_replace('/[^+0-9]/', '', $q['phone'])) . '">' . e($q['phone']) . '</a></p>'
                . ($q['list'] !== '' ? '<h3>Quote list</h3><p>' . nl2br(e($q['list'])) . '</p>' : '') . ($q['message'] !== '' ? '<h3>Message</h3><p>' . nl2br(e($q['message'])) . '</p>' : '') . '</article>';
        }
        if (!$requests) $body .= '<p class="card">No requests yet. They appear here when someone sends the form on the website.</p>';
    } elseif ($view !== 'services') {
        $body = '<div class="head"><h1>Dashboard</h1></div>';
        $new = count(array_filter(read_store(data_dir() . '/requests.php') ?? [], function ($q) { return empty($q['done']); }));
        $tile = function (string $u, string $t, string $d) { return '<li><a href="' . e($u) . '"><strong>' . e($t) . '</strong><span>' . e($d) . '</span></a></li>'; };
        $body .= '<ul class="menu">' . $tile('/admin/?view=requests', 'Quote requests', $new === 0 ? 'No new requests.' : ($new === 1 ? '1 new request.' : "$new new requests."))
            . $tile('/admin/?view=services', 'Services', 'Services, sub-services and their images.')
            . $tile('/admin/?view=themes', 'Theme', 'Change how the website looks. Now: ' . THEMES[theme_key(['content' => load_content()])]['name'] . '.') . '</ul>';
        $groups = [];
        foreach (schema() as $key => $def) $groups[$def['group']] = ($groups[$def['group']] ?? '') . $tile('/admin/?view=section&section=' . $key, $def['name'], $def['about']);
        foreach ($groups as $g => $tiles) $body .= '<h2 class="group">' . e($g) . '</h2><ul class="menu">' . $tiles . '</ul>';
    } else {
        $title = 'Services';
        $n = count($services);
        $body = '<p class="back"><a href="/admin/">← Dashboard</a></p><div class="head"><h1>Services</h1><a class="btn main" href="/admin/?view=service">+ Add service</a></div><ul class="rows">';
        foreach ($services as $j => $x) {
            $c = count($x['items']);
            $body .= row($x, '/admin/?view=service&service=' . $x['slug'], ['service' => $x['slug']], $j === 0, $j === $n - 1, $c . ($c === 1 ? ' sub-service' : ' sub-services'), $csrf);
        }
        $body .= '</ul>';
    }
}
$v = function (string $f) { return '/admin/' . $f . '?v=' . substr((string) md5_file(__DIR__ . '/' . $f), 0, 8); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> | Printec admin</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="stylesheet" href="<?= e($v('admin.css')) ?>">
</head>
<body>
<header><div class="w"><a class="brand" href="/admin/"><img src="/mark.svg" alt="" width="34" height="34"><b>PRINTEC</b><span>Admin</span></a>
<?php if ($in): ?><nav><a href="/" target="_blank" rel="noopener">Website</a><a href="/admin/?view=password">Password</a><form method="post" action="/admin/"><?= $csrf ?><button name="do" value="logout">Log out</button></form></nav><?php endif ?></div></header>
<main class="w">
<?php if ($error !== ''): ?><p class="msg bad" role="alert"><?= e($error) ?></p><?php elseif ($flash !== ''): ?><p class="msg" role="status"><?= e($flash) ?></p><?php endif ?>
<?= $body ?>
</main>
<script src="<?= e($v('admin.js')) ?>"></script>
</body>
</html>
