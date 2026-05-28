<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error'] = "Invalid form token. Please try again.";
    header("Location: ../../views/user/dashboard.php");
    exit();
}

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId > 0) {
    $result = dtr_attendance_time_out($db, $userId);
    audit_log($db, $userId, $result['ok'] ? 'attendance_time_out' : 'attendance_time_out_blocked', $result['message']);
    if ($result['ok']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
}

header("Location: ../../views/user/dashboard.php");
exit();
