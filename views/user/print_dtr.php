<?php
session_start();
require_once __DIR__ . '/../../config/network_guard.php';
$query = $_SERVER['QUERY_STRING'] ?? '';
header("Location: dtr.php" . ($query ? "?" . $query : ""));
exit();
