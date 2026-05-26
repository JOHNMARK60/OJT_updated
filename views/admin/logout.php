<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

$db = (new Database())->getConnection();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header("Location: admin_dashboard.php");
    exit();
}

if (!empty($_SESSION['user_id'])) {
    audit_log($db, $_SESSION['user_id'], 'logout');
}
session_unset();
session_destroy();

// I-redirect sa login page sa user folder
header("Location: ../user/login.php");
exit();
?>
