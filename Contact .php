<?php
// contact.php
// Simple contact form handler for the portfolio.
// Place this file in the same folder as index.html.
// Returns JSON responses for AJAX form submission.

// CONFIG: change this to the email where you want to receive messages
$recipient = 'chandumadakari27@gmail.com';

// Security & headers
header('Content-Type: application/json; charset=utf-8');

// helper: send failure response and exit
function fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Invalid request method', 405);
}

// Read and sanitize input
$name    = isset($_POST['name'])    ? trim($_POST['name'])    : '';
$email   = isset($_POST['email'])   ? trim($_POST['email'])   : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// Basic validation
if ($name === '' || $email === '' || $message === '') {
    fail('Please fill out all required fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Please provide a valid email address.');
}

// Prevent header injection
if (preg_match("/[\r\n]/", $name) || preg_match("/[\r\n]/", $email)) {
    fail('Invalid input.');
}

// Prepare email
$subject = "Portfolio Contact: " . mb_substr($name, 0, 60);
$body  = "You have a new message from your portfolio contact form.\n\n";
$body .= "Name: $name\n";
$body .= "Email: $email\n\n";
$body .= "Message:\n$message\n\n";
$body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
$body .= "Time: " . date('Y-m-d H:i:s') . "\n";

$headers = [];
$headers[] = 'From: ' . htmlspecialchars($name, ENT_QUOTES) . " <{$email}>";
$headers[] = "Reply-To: {$email}";
$headers[] = 'X-Mailer: PHP/' . phpversion();
$headers_str = implode("\r\n", $headers);

// Try to send email
$sent = false;
@set_time_limit(30); // avoid timeouts on some hosts
if (function_exists('mail')) {
    $sent = @mail($recipient, $subject, $body, $headers_str);
}

// Fallback: log to local file if mail() is unavailable or fails
if (!$sent) {
    $logfile = __DIR__ . '/contact_log.txt';
    $entry = "-----\n" .
             "[" . date('Y-m-d H:i:s') . "]\n" .
             "Name: $name\nEmail: $email\nIP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n" .
             "Message:\n$message\n\n";
    $write_ok = @file_put_contents($logfile, $entry, FILE_APPEND | LOCK_EX);
    if ($write_ok === false) {
        fail('Could not deliver message. Please try again later.', 500);
    } else {
        $sent = true;
    }
}

// If everything succeeded
if ($sent) {
    echo json_encode(['success' => true, 'message' => 'Message sent. Thank you!']);
} else {
    fail('Unable to send message.', 500);
}
