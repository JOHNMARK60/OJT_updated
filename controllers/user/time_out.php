<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error'] = "Invalid form token. Please try again.";
    header("Location: ../../views/user/dashboard.php");
    exit();
}

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId > 0) {
    sync_activity_session_timer($db, $userId);
    close_activity_session($db, 'completed');
    audit_log($db, $userId, 'time_out', 'Student clicked OJT Logout / Time-Out.');
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}

session_destroy();
session_start();
$_SESSION['success'] = "You have timed out successfully. Your current OJT time has been saved.";
header("Location: ../../views/user/login.php");
exit();
