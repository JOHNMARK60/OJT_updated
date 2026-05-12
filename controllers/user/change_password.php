<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token.";
        header("Location: ../../views/user/account_settings.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = $_POST['id'] ?? $_SESSION['user_id'];
    $new_password = $_POST['new_password'] ?? $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? $new_password;

    if (($_SESSION['role'] ?? '') !== 'admin') {
        $user_id = $_SESSION['user_id'];
    }

    // 1. I-check kung nagkaparehas ba ang duha ka password
    if ($new_password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match!";
        header("Location: ../../views/user/account_settings.php");
        exit();
    }

    if (strlen($new_password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header("Location: " . (($_SESSION['role'] ?? '') === 'admin' ? "../../views/admin/edit_user.php?id=" . urlencode($user_id) : "../../views/user/account_settings.php"));
        exit();
    }

    try {
        // 2. I-hash ang bag-ong password para safe
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // 3. I-update sa database
        $query = "UPDATE users SET password = :pass WHERE id = :uid";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':pass', $hashed_password);
        $stmt->bindParam(':uid', $user_id);

        if ($stmt->execute()) {
            audit_log($db, $_SESSION['user_id'], 'change_password', 'Changed password for user ID ' . $user_id);
            notification_create(
                $db,
                $user_id,
                ($_SESSION['role'] ?? '') === 'admin' && (int)$user_id !== (int)$_SESSION['user_id'] ? null : ($_SESSION['role'] ?? 'student'),
                'password_updated',
                'Password updated',
                'Your account password was updated successfully.',
                ($_SESSION['role'] ?? '') === 'admin' && (int)$user_id !== (int)$_SESSION['user_id'] ? null : '../../views/user/account_settings.php'
            );
            $_SESSION['success'] = "Password updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update password.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }

    header("Location: " . (($_SESSION['role'] ?? '') === 'admin' && (int)$user_id !== (int)$_SESSION['user_id'] ? "../../views/admin/edit_user.php?id=" . urlencode($user_id) : "../../views/user/account_settings.php"));
    exit();
}
