<?php
session_start();
require_once "../../config/database.php";
require_once "../../classes/user.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error_msg'] = "Invalid form token. Please try again.";
    header("Location: ../../views/admin/archive_users.php");
    exit();
}

$id = $_POST['id'] ?? null;
if (!$id) {
    $_SESSION['error_msg'] = "Archived user not found.";
    header("Location: ../../views/admin/archive_users.php");
    exit();
}

$db = (new Database())->getConnection();

try {
    $user = new User($db);
    $user->id = $id;
    $result = $user->restore();

    if ($result['status']) {
        audit_log($db, $_SESSION['user_id'], 'restore_user', 'Restored user ID ' . $id);
        $_SESSION['success_msg'] = "User restored successfully.";
    } else {
        $_SESSION['error_msg'] = $result['message'] ?? "Failed to restore user.";
    }
} catch (Throwable $e) {
    $_SESSION['error_msg'] = "Error: " . $e->getMessage();
}

header("Location: ../../views/admin/archive_users.php");
exit();
?>
