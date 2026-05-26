<?php
// Sugdan ang session para ma-access ang data nga gusto i-delete
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

$db = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header("Location: dashboard.php");
    exit();
}

if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'student') {
        sync_activity_session_timer($db, (int)$_SESSION['user_id']);
    }
    audit_log($db, $_SESSION['user_id'], 'logout');
}

// Tangtangon ang tanang session variables
$_SESSION = array();

// Kung gusto nimo i-delete pati ang session cookie (para mas safe)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// I-destroy na gyud ang tibuok session
session_destroy();

// I-redirect ang user balik sa login portal
header("Location: login.php");
exit();
?>
