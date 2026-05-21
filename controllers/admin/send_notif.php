<?php
require_once __DIR__ . '/../../config/network_guard.php';

// I-set ang header para mahibalo ang browser nga JSON ang data
header('Content-Type: application/json');

// Mao ni ang data nga i-display sa imong notification popup
$notification = [
    'title' => 'OJT System Alert',
    'body'  => 'Naay bag-ong update sa imong dashboard!',
    'icon'  => 'https://flaticon.com',
    'url'   => 'dashboard.php'
];

// I-convert ang array ngadto sa JSON format
echo json_encode($notification);
exit();
?>
