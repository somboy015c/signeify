<?php
// Sends the contact form by email. Create both addresses in cPanel > Email Accounts, or change them here.
$to   = 'hello@signeify.com';
$from = 'website@signeify.com';

header('Content-Type: application/json; charset=utf-8');
function out($ok, $error = '', $code = 200) { http_response_code($code); echo json_encode(['ok' => $ok, 'error' => $error]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Please use the form.', 405);
$f = function ($k, $n) { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $n) : ''; };
$one = function ($k, $n) use ($f) { return preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $f($k, $n)); };
if ($f('web', 50) !== '') out(true);                       // a robot filled the hidden field
$name = $one('name', 80); $email = $one('email', 120); $org = $one('org', 120); $want = $one('want', 60); $msg = $f('msg', 2000);
if ($name === '' || $msg === '') out(false, 'Please fill in your name and message.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) out(false, 'Please check your email address.', 422);
// at most 5 messages an hour from one address
$file = sys_get_temp_dir() . '/signeify-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''); $t = time();
$past = array_filter(array_map('intval', @file($file) ?: []), fn($x) => $x > $t - 3600); if (count($past) >= 5) out(false, 'Too many messages for now. Please try later.', 429);
@file_put_contents($file, implode("\n", array_merge($past, [$t])));
$body = "Name: $name\nEmail: $email\nOrganisation: $org\nInterested in: $want\n\n$msg\n";
$subject = '=?UTF-8?B?' . base64_encode("Signeify website: $want") . '?=';
$sent = mail($to, $subject, $body, implode("\r\n", ["From: Signeify website <$from>", "Reply-To: $email", 'Content-Type: text/plain; charset=UTF-8', 'MIME-Version: 1.0']), "-f$from");
$sent ? out(true) : out(false, 'Your message was not sent.', 500);
