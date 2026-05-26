<?php

function app_mail_settings() {
    $config = require __DIR__ . '/../config/app.php';

    return [
        'from' => $config['mail_from'] ?? 'no-reply@ojt.local',
        'from_name' => $config['mail_from_name'] ?? 'OJT Management System',
        'host' => $config['mail_host'] ?? '',
        'port' => (int)($config['mail_port'] ?? 587),
        'username' => $config['mail_username'] ?? '',
        'password' => $config['mail_password'] ?? '',
        'encryption' => strtolower((string)($config['mail_encryption'] ?? 'tls')),
    ];
}

function smtp_read_response($socket) {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }

    return $response;
}

function smtp_expect($socket, array $codes, $command = null) {
    if ($command !== null) {
        fwrite($socket, $command . "\r\n");
    }

    $response = smtp_read_response($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException(trim($response) ?: 'SMTP server returned an unexpected response.');
    }

    return $response;
}

function smtp_encode_address($email, $name = '') {
    $email = trim((string)$email);
    $name = preg_replace('/[\r\n]+/', ' ', trim((string)$name));
    if ($name === '') {
        return '<' . $email . '>';
    }

    $encodedName = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($name, 'UTF-8')
        : $name;

    return $encodedName . ' <' . $email . '>';
}

function send_smtp_email(array $settings, $to, $subject, $body, $from, $fromName) {
    $host = trim((string)$settings['host']);
    $port = (int)$settings['port'];
    $username = trim((string)$settings['username']);
    $password = (string)$settings['password'];
    $encryption = strtolower((string)$settings['encryption']);

    if ($host === '' || $username === '' || $password === '') {
        return ['sent' => false, 'message' => 'SMTP is not configured. Set MAIL_HOST, MAIL_USERNAME, and MAIL_PASSWORD.'];
    }

    $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        return ['sent' => false, 'message' => 'Could not connect to SMTP server: ' . ($errstr ?: 'connection failed') . '.'];
    }

    stream_set_timeout($socket, 15);

    try {
        smtp_expect($socket, [220]);
        smtp_expect($socket, [250], 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));

        if ($encryption === 'tls') {
            smtp_expect($socket, [220], 'STARTTLS');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP TLS negotiation failed.');
            }
            smtp_expect($socket, [250], 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
        }

        smtp_expect($socket, [334], 'AUTH LOGIN');
        smtp_expect($socket, [334], base64_encode($username));
        smtp_expect($socket, [235], base64_encode($password));
        smtp_expect($socket, [250], 'MAIL FROM:<' . $from . '>');
        smtp_expect($socket, [250, 251], 'RCPT TO:<' . $to . '>');
        smtp_expect($socket, [354], 'DATA');

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $message = [
            'From: ' . smtp_encode_address($from, $fromName),
            'To: ' . smtp_encode_address($to),
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            str_replace(["\r\n", "\r"], "\n", (string)$body),
        ];

        $data = str_replace("\n.", "\n..", implode("\r\n", $message));
        fwrite($socket, $data . "\r\n.\r\n");
        smtp_expect($socket, [250]);
        smtp_expect($socket, [221], 'QUIT');
        fclose($socket);

        return ['sent' => true, 'message' => 'Email notification sent.'];
    } catch (Throwable $e) {
        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return ['sent' => false, 'message' => $e->getMessage()];
    }
}

function send_app_email($to, $subject, $body) {
    $to = trim((string)$to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'message' => 'The recipient email address is invalid.'];
    }

    $settings = app_mail_settings();
    $from = trim((string)$settings['from']);
    $fromName = preg_replace('/[\r\n]+/', ' ', trim((string)$settings['from_name']));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = 'no-reply@ojt.local';
    }

    if (trim((string)$settings['host']) !== '') {
        return send_smtp_email($settings, $to, $subject, $body, $from, $fromName);
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion(),
    ];

    if ($fromName !== '') {
        $safeFromName = function_exists('mb_encode_mimeheader')
            ? mb_encode_mimeheader($fromName, 'UTF-8')
            : preg_replace('/[\r\n]+/', ' ', $fromName);
        $headers[] = 'From: ' . $safeFromName . ' <' . $from . '>';
    } else {
        $headers[] = 'From: ' . $from;
    }

    $sent = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));

    return [
        'sent' => (bool)$sent,
        'message' => $sent ? 'Email notification sent.' : 'Email could not be sent. Please check the server mail configuration.',
    ];
}

function send_account_approved_email($email, $name) {
    $name = trim((string)$name) ?: 'Student';
    $body = "Hello {$name},\n\n"
        . "Your OJT Management System account has been approved by the administrator.\n\n"
        . "You can now sign in and start using your OJT dashboard.\n\n"
        . "Thank you.";

    return send_app_email($email, 'OJT Account Approved', $body);
}

function send_account_rejected_email($email, $name) {
    $name = trim((string)$name) ?: 'Student';
    $body = "Hello {$name},\n\n"
        . "Your OJT Management System registration was not approved.\n\n"
        . "Please contact the administrator for more information.\n\n"
        . "Thank you.";

    return send_app_email($email, 'OJT Account Registration Not Approved', $body);
}
