<?php
// Receives the quote form: saves the request for the admin panel and emails it.
require __DIR__ . '/app/render.php';

function text_field(string $k, int $max): string {
    $v = is_string($_POST[$k] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$k])) : '';
    if (preg_match('//u', $v) !== 1) $v = '';
    if ($k !== 'message' && $k !== 'quote_list') $v = (string) preg_replace('/\s+/', ' ', $v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}
function stop(int $code, string $title): void {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo render_message(site(load_services(), load_content()), '/contact', 'Request not sent', $title, '<a href="/contact#quote" class="btn pri">Back to the form</a>');
    exit;
}

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /contact#quote', true, 303); exit; }
// People never see the "website" field, so only spam robots fill it in.
if (text_field('website', 10) !== '') { header('Location: /thank-you', true, 303); exit; }

$r = ['name' => text_field('name', 100), 'company' => text_field('company', 120), 'email' => text_field('email', 150), 'phone' => text_field('phone', 40),
    'service' => text_field('service', 100), 'message' => text_field('message', 4000), 'list' => text_field('quote_list', 3000)];
if ($r['name'] === '' || $r['phone'] === '' || !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) stop(422, 'Please enter your name, phone number and a valid email address.');

try {
    if (!allow_try('quotes', 8, 3600)) stop(429, 'You have sent several requests already. Please try again in an hour.');
    $r = ['slug' => bin2hex(random_bytes(6)), 'time' => time()] + $r;
    with_lock('requests.lock', function () use ($r) {
        $all = read_store(data_dir() . '/requests.php') ?? [];
        array_unshift($all, $r);
        write_store(data_dir() . '/requests.php', array_slice($all, 0, 2000));
    });
} catch (RuntimeException $x) {
    error_log('Printec quote form: ' . $x->getMessage());
    stop(500, 'Something went wrong on our side. Please try again later.');
}

$to = load_content()['contact']['quoteEmail'];
if ($to !== '' && function_exists('mail')) {
    $body = '';
    foreach (['name' => 'Name', 'company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'service' => 'Service', 'list' => 'Quote list', 'message' => 'Message'] as $k => $label) {
        if ($r[$k] !== '') $body .= $label . ': ' . (strpos($r[$k], "\n") === false ? '' : "\n") . $r[$k] . "\n";
    }
    $sent = @mail($to, 'New quote request from printec.ae', $body, "From: Printec website <website@printec.ae>\r\nReply-To: {$r['email']}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit");
    if (!$sent) error_log('Printec quote form: the email could not be sent. The request is saved in the admin panel.');
}
header('Location: /thank-you', true, 303);
