<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../views/user/forgot_password.php");
    exit();
}

$db = (new Database())->getConnection();
$email = trim($_POST['email'] ?? '');

if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmt = $db->prepare("SELECT id FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([':email' => $email]);
    $userId = $stmt->fetchColumn();

    if ($userId) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $insert = $db->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
        $insert->execute([':uid' => $userId, ':hash' => $hash]);
        $link = "../../views/user/reset_password.php?token=" . urlencode($token);
        $_SESSION['reset_link'] = $link;
        audit_log($db, $userId, 'password_reset_request');
        notification_create_for_admins(
            $db,
            'password_reset_request',
            'Password reset requested',
            'A password reset was requested for ' . $email . '.',
            '../../views/admin/audit_logs.php'
        );
    }
}

$_SESSION['success'] = "If the email exists, a reset link was generated. Local reset link is shown below.";
header("Location: ../../views/user/forgot_password.php");
exit();
