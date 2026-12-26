<?php
/**
 * Receives the enquiry form on contact.html and emails it to GIOFAY.
 * Replies with JSON: {"sent": true} or {"sent": false, "error": "..."}.
 *
 * Before going live, set MAIL_FROM to a mailbox that exists on your own
 * domain. Most hosts refuse, or mark as spam, mail sent from any other address.
 */

declare(strict_types=1);

const MAIL_TO   = 'giofayenergy@gmail.com';
const MAIL_FROM = 'website@your-domain.com';
const SERVICES  = [
    'Pipeline construction and installation',
    'Mechanical fabrication and installation',
    'Facility maintenance',
    'General contracting',
    'Something else',
];

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(int $status, bool $sent, string $error = ''): void
{
    http_response_code($status);
    echo json_encode($sent ? ['sent' => true] : ['sent' => false, 'error' => $error]);
    exit;
}

/** Reads a one-line field and strips line breaks, which blocks email header injection. */
function line(string $key, int $limit): string
{
    $value = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $value = trim(preg_replace('/[\r\n\t\0]+/', ' ', $value) ?? '');
    return mb_substr($value, 0, $limit);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(405, false, 'Use the form on the contact page.');
}

// People never see the "website" field, so anything typed there came from a bot.
if (line('website', 200) !== '') {
    reply(422, false, 'The message was not accepted.');
}

// One message every 30 seconds from each browser.
session_start();
if (time() - (int) ($_SESSION['last_enquiry'] ?? 0) < 30) {
    reply(429, false, 'Wait a moment before sending again.');
}

$name    = line('name', 100);
$company = line('company', 120);
$email   = line('email', 160);
$phone   = line('phone', 30);
$service = line('service', 80);
$message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
$message = mb_substr(str_replace("\0", '', $message), 0, 4000);

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 10) {
    reply(422, false, 'Enter your name, a valid email and a short message.');
}
if (!in_array($service, SERVICES, true)) {
    $service = 'Something else';
}

$subject = mb_encode_mimeheader('Website enquiry: ' . $service, 'UTF-8');
$body = implode("\r\n", [
    'Name: ' . $name,
    'Company: ' . ($company ?: 'Not given'),
    'Email: ' . $email,
    'Phone: ' . ($phone ?: 'Not given'),
    'Service: ' . $service,
    '',
    str_replace(["\r\n", "\r", "\n"], "\r\n", $message),
]);
$headers = [
    'From'         => 'GIOFAY website <' . MAIL_FROM . '>',
    'Reply-To'     => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
];

if (!mail(MAIL_TO, $subject, $body, $headers, '-f' . MAIL_FROM)) {
    error_log('GIOFAY contact form: mail() refused the message.');
    reply(502, false, 'The message could not be sent.');
}

$_SESSION['last_enquiry'] = time();
reply(200, true);
