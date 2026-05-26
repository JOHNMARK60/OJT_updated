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
    
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'student';
    $status = $_POST['status'] ?? 'approved';
    $returnTo = $_POST['return_to'] ?? ("../../views/admin/edit_user.php?id=" . urlencode($id));
    if (!preg_match('#^\.\./\.\./views/admin/(edit_user\.php\?id=\d+|user_management\.php)$#', $returnTo)) {
        $returnTo = "../../views/admin/edit_user.php?id=" . urlencode($id);
    }

    if ($id <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please provide a valid name and email.";
        header("Location: " . $returnTo);
        exit();
    }

    if (!in_array($role, ['student', 'admin'], true) || !in_array($status, ['approved', 'pending', 'rejected', 'active', 'inactive'], true)) {
        $_SESSION['error'] = "Invalid role or status.";
        header("Location: " . $returnTo);
        exit();
    }

    if ((int)$id === (int)$_SESSION['user_id'] && !account_status_allows_login($status)) {
        $_SESSION['error'] = "You cannot disable your own account.";
        header("Location: " . $returnTo);
        exit();
    }

    $dupe = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :email AND id != :id");
    $dupe->execute([':email' => $email, ':id' => $id]);
    if ((int)$dupe->fetchColumn() > 0) {
        $_SESSION['error'] = "Email address is already registered.";
        header("Location: " . $returnTo);
        exit();
    }

    if ($role !== 'admin' || !account_status_allows_login($status)) {
        $current = $db->prepare("SELECT role FROM users WHERE id = ?");
        $current->execute([$id]);
        if ($current->fetchColumn() === 'admin') {
            $count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved')")->fetchColumn();
            if ((int)$count <= 1) {
                $_SESSION['error'] = "Cannot remove or disable the last active admin.";
                header("Location: " . $returnTo);
                exit();
            }
        }
    }

    $query = "UPDATE users
        SET name = ?,
            email = ?,
            role = ?,
            status = ?,
            approved_at = CASE WHEN ? IN ('approved', 'active') AND approved_at IS NULL THEN NOW() ELSE approved_at END,
            approved_by = CASE WHEN ? IN ('approved', 'active') AND approved_by IS NULL THEN ? ELSE approved_by END,
            updated_at = NOW()
        WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$name, $email, $role, $status, $status, $status, (int)$_SESSION['user_id'], $id])) {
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
