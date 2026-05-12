<?php
session_start();
require_once "../../config/database.php";
require_once "../../classes/user.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_check()) {
    $_SESSION['error_msg'] = "Invalid form token. Please try again.";
    header("Location: ../../views/admin/user_management.php");
    exit();
}

$id = $_POST['id'] ?? $_GET['id'] ?? null;

// 2. Kuhaon ang ID gikan sa request
if ($id !== null && $id !== '') {
    $database = new Database();
    $db = $database->getConnection();

    try {
        if ((int)$id === (int)$_SESSION['user_id']) {
            $_SESSION['error_msg'] = "You cannot delete your own account.";
            header("Location: ../../views/admin/user_management.php");
            exit();
        }

        $target = $db->prepare("SELECT role FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1");
        $target->execute([':id' => $id]);
        $targetRole = $target->fetchColumn();

        if ($targetRole === 'admin') {
            $count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') = 'active'")->fetchColumn();
            if ((int)$count <= 1) {
                $_SESSION['error_msg'] = "Cannot delete the last active admin.";
                header("Location: ../../views/admin/user_management.php");
                exit();
            }
        }

        $user = new User($db);
        $user->id = $id;
        $result = $user->delete();

        if ($result['status']) {
            audit_log($db, $_SESSION['user_id'], 'delete_user', 'Soft deleted user ID ' . $id);
            $_SESSION['success_msg'] = "User deleted successfully!";
        } else {
            $_SESSION['error_msg'] = $result['message'] ?? "Failed to delete user.";
        }
    } catch (PDOException $e) {
        $_SESSION['error_msg'] = "Error: " . $e->getMessage();
    }
}

// 3. I-redirect balik sa Admin Dashboard
header("Location: ../../views/admin/user_management.php");
exit();
