<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_role('admin');
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token.";
        header("Location: ../../views/admin/admin_dashboard.php");
        exit();
    }

    $db = (new Database())->getConnection();
    
    $id = $_POST['id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $status = $_POST['status'] ?? 'active';
    $returnTo = $_POST['return_to'] ?? ("../../views/admin/edit_user.php?id=" . urlencode($id));
    if (!str_starts_with($returnTo, '../../views/admin/')) {
        $returnTo = "../../views/admin/edit_user.php?id=" . urlencode($id);
    }

    if (!in_array($role, ['student', 'admin'], true) || !in_array($status, ['active', 'inactive'], true)) {
        $_SESSION['error'] = "Invalid role or status.";
        header("Location: " . $returnTo);
        exit();
    }

    if ((int)$id === (int)$_SESSION['user_id'] && $status === 'inactive') {
        $_SESSION['error'] = "You cannot disable your own account.";
        header("Location: " . $returnTo);
        exit();
    }

    if ($role !== 'admin' || $status === 'inactive') {
        $current = $db->prepare("SELECT role FROM users WHERE id = ?");
        $current->execute([$id]);
        if ($current->fetchColumn() === 'admin') {
            $count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') = 'active'")->fetchColumn();
            if ((int)$count <= 1) {
                $_SESSION['error'] = "Cannot remove or disable the last active admin.";
                header("Location: " . $returnTo);
                exit();
            }
        }
    }

    $query = "UPDATE users SET name = ?, email = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$name, $email, $role, $status, $id])) {
        audit_log($db, $_SESSION['user_id'], 'edit_user', 'Updated user ID ' . $id);
        notification_create(
            $db,
            (int)$id,
            $role,
            'account_updated',
            'Account updated',
            'Your account details were updated by an administrator.',
            $role === 'admin' ? '../../views/admin/edit_user.php?id=' . urlencode($id) : '../../views/user/account_settings.php'
        );
        notification_create_for_admins(
            $db,
            'account_updated',
            'User account updated',
            $name . ' account details were updated.',
            '../../views/admin/user_management.php'
        );
        $_SESSION['success'] = "User account updated successfully.";
    }
    
    header("Location: " . $returnTo);
    exit();
}
