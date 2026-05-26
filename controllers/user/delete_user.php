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

        $target = $db->prepare("SELECT role, name FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1");
        $target->execute([':id' => $id]);
        $targetUser = $target->fetch(PDO::FETCH_ASSOC);
        $targetRole = $targetUser['role'] ?? null;

        if ($targetRole === 'admin') {
            $count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved')")->fetchColumn();
            if ((int)$count <= 1) {
                $_SESSION['error_msg'] = "Cannot delete the last active admin.";
                header("Location: ../../views/admin/user_management.php");
                exit();
            }
        }

        $user = new User($db);
        $user->id = $id;
        $user->archived_by = (int)$_SESSION['user_id'];
        $user->archive_reason = trim($_POST['archive_reason'] ?? '');

        $db->beginTransaction();
        $result = $user->delete();

        if ($result['status']) {
            $db->prepare("UPDATE activity_sessions
                SET logout_time = NOW(),
                    duration_seconds = GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, login_time, NOW()), 0)),
                    status = 'archived',
                    updated_at = NOW()
                WHERE user_id = :uid AND logout_time IS NULL")->execute([':uid' => $id]);
            $db->commit();
            audit_log($db, $_SESSION['user_id'], 'soft_delete_user', 'Soft-deleted user ID ' . $id);
            $_SESSION['success_msg'] = "User deleted successfully. The account was moved to Archive Users and can be restored.";
        } else {
            $db->rollBack();
            $_SESSION['error_msg'] = $result['message'] ?? "Failed to delete user.";
        }
    } catch (Throwable $e) {
        if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
            $db->rollBack();
        }
        $_SESSION['error_msg'] = "Error: " . $e->getMessage();
    }
}

// 3. I-redirect balik sa Admin Dashboard
header("Location: ../../views/admin/user_management.php");
exit();
