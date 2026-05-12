<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/notification_helper.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error'] = "Invalid notification request.";
    header("Location: ../../index.php");
    exit();
}

$db = (new Database())->getConnection();
$action = $_POST['action'] ?? 'mark_all';
$role = $_SESSION['role'] ?? 'student';
$userId = (int)$_SESSION['user_id'];

if ($action === 'mark_one') {
    $notificationId = (int)($_POST['notification_id'] ?? 0);
    if ($notificationId > 0) {
        notification_mark_one_read($db, $notificationId, $userId, $role);
    }
} else {
    notification_mark_all_read($db, $userId, $role);
}

$redirect = $_POST['redirect'] ?? '../../index.php';
if (!str_starts_with($redirect, '../../views/') && $redirect !== '../../index.php') {
    $redirect = '../../index.php';
}

header("Location: " . $redirect);
exit();
