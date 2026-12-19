<?php
// Written to run on PHP 5.2 and newer: no closures, no short array syntax, no top-level const,
// no http_response_code() and no JSON_UNESCAPED_UNICODE (the live host runs PHP 5.2.17).
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

define('MAX_PER_HOUR', 5); // messages allowed per visitor IP per hour

function respond($status, $message) {
    $reasons = array(
        200 => 'OK', 400 => 'Bad Request', 403 => 'Forbidden', 405 => 'Method Not Allowed',
        429 => 'Too Many Requests', 500 => 'Internal Server Error',
    );
    header('HTTP/1.1 ' . $status . ' ' . $reasons[$status], true, $status);
    // Hand-built JSON keeps the Greek text readable on old PHP versions.
    $escaped = str_replace(
        array('\\', '"', "\n", "\r"),
        array('\\\\', '\\"', '\\n', '\\r'),
        $message
    );
    echo '{"message":"' . $escaped . '"}';
    exit;
}

// Encode a UTF-8 subject as RFC 2047 base64 words (each line stays under 76 characters).
// Built by hand so it does not depend on the server's mbstring internal encoding.
function mime_subject($text) {
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        $chars = array($text);
    }
    $words = array();
    $chunk = '';
    foreach ($chars as $ch) {
        if (strlen($chunk) + strlen($ch) > 42) { // 42 bytes -> 56 base64 chars + 12 = 68
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
            $chunk = '';
        }
        $chunk .= $ch;
    }
    if ($chunk !== '') {
        $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
    }
    return implode("\r\n ", $words);
}

// Length helper that still works if the mbstring extension is missing.
function text_length($s) {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, 'Η μέθοδος δεν επιτρέπεται.');
}

// The form sends JSON; refuse anything else.
$contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
if (stripos($contentType, 'application/json') !== 0) {
    respond(400, 'Μη έγκυρο αίτημα.');
}

// If the browser sends an Origin header, it must be this site.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $originHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $thisHost   = parse_url('http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''), PHP_URL_HOST);
    if (!$originHost || !$thisHost || strcasecmp($originHost, $thisHost) !== 0) {
        respond(403, 'Μη επιτρεπτή προέλευση αιτήματος.');
    }
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    respond(400, 'Μη έγκυρο αίτημα.');
}

// Honeypot: real users never fill this hidden field.
if (!empty($data['website'])) {
    respond(200, 'OK');
}

$name  = isset($data['name'])  && is_string($data['name'])  ? trim($data['name'])  : '';
$email = isset($data['email']) && is_string($data['email']) ? trim($data['email']) : '';
$body  = isset($data['body'])  && is_string($data['body'])  ? trim($data['body'])  : '';

// Reject CR/LF in header-bound fields (header injection) and enforce length limits.
if (
    $name === '' || $body === '' ||
    preg_match('/[\r\n]/', $name . $email) ||
    text_length($name) > 100 || text_length($email) > 254 || text_length($body) > 5000 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    respond(400, 'Παρακαλούμε ελέγξτε τα στοιχεία της φόρμας και δοκιμάστε ξανά.');
}

// Simple per-IP rate limit, kept in a small file in the system temp folder.
$ip       = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
$rateFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vasdaris_rate_' . hash('sha256', $ip) . '.json';
$now      = time();
$hits     = array();
if (is_readable($rateFile)) {
    $stored = json_decode((string) file_get_contents($rateFile), true);
    if (is_array($stored)) {
        foreach ($stored as $t) {
            if (is_int($t) && $t > $now - 3600) {
                $hits[] = $t;
            }
        }
    }
}
if (count($hits) >= MAX_PER_HOUR) {
    header('Retry-After: 3600');
    respond(429, 'Έχετε στείλει πολλά μηνύματα. Παρακαλούμε δοκιμάστε ξανά αργότερα ή τηλεφωνήστε μας.');
}

$recipient = 'info@vasdaris.gr';
$subject   = mime_subject("Νέο μήνυμα από τον/την $name");

$email_content  = "Όνομα: $name\n";
$email_content .= "Email: $email\n\n";
$email_content .= "Κείμενο:\n$body\n";

// Fixed From on the site's own domain; the visitor's address goes in Reply-To only.
$email_headers = implode("\r\n", array(
    'From: Vasdaris.gr <noreply@vasdaris.gr>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
));

if (!mail($recipient, $subject, $email_content, $email_headers)) {
    respond(500, 'Το μήνυμα δεν μπόρεσε να σταλεί. Παρακαλούμε δοκιμάστε ξανά ή τηλεφωνήστε μας.');
}

// Count only messages that were actually sent.
$hits[] = $now;
@file_put_contents($rateFile, json_encode($hits), LOCK_EX);

respond(200, 'OK');
