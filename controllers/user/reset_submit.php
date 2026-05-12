<?php
session_start();
require_once "../../config/database.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../views/user/forgot_password.php");
    exit();
}

$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($password !== $confirm || strlen($password) < 8) {
    $_SESSION['error'] = "Passwords must match and be at least 8 characters.";
    header("Location: ../../views/user/reset_password.php?token=" . urlencode($token));
    exit();
}

$db = (new Database())->getConnection();
$hash = hash('sha256', $token);
$stmt = $db->prepare("SELECT * FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
$stmt->execute([':hash' => $hash]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reset) {
    $_SESSION['error'] = "Reset link is invalid or expired.";
    header("Location: ../../views/user/forgot_password.php");
    exit();
}

$db->prepare("UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id")->execute([
    ':password' => password_hash($password, PASSWORD_DEFAULT),
    ':id' => $reset['user_id'],
]);
$db->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :id")->execute([':id' => $reset['id']]);

$_SESSION['success'] = "Password reset successfully. You can now sign in.";
header("Location: ../../views/user/login.php");
exit();
