<?php
// Sugdan ang session para ma-access ang data nga gusto i-delete
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

$db = (new Database())->getConnection();
if (!empty($_SESSION['user_id'])) {
    close_activity_session($db, 'logout');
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
