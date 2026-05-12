<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../views/user/account_settings.php");
    exit();
}

if (!csrf_check()) {
    $_SESSION['error'] = "Invalid form token.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$db = (new Database())->getConnection();
$userId = $_SESSION['user_id'];
$email = trim($_POST['email'] ?? '');
$name = trim($_POST['name'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Please provide a valid name and email.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$dupe = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :email AND id != :id AND deleted_at IS NULL");
$dupe->execute([':email' => $email, ':id' => $userId]);
if ((int)$dupe->fetchColumn() > 0) {
    $_SESSION['error'] = "Email is already in use.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$stmt = $db->prepare("UPDATE users SET name = :name, email = :email, student_id = :student_id, contact = :contact, gender = :gender, dob = :dob, age = :age, course = :course, major = :major, updated_at = NOW() WHERE id = :id");
$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':student_id' => trim($_POST['student_id'] ?? ''),
    ':contact' => trim($_POST['contact'] ?? ''),
    ':gender' => $_POST['gender'] ?? null,
    ':dob' => $_POST['dob'] ?: null,
    ':age' => $_POST['age'] ?: null,
    ':course' => $_POST['course'] ?? null,
    ':major' => $_POST['major'] ?? null,
    ':id' => $userId,
]);

$_SESSION['name'] = $name;
$_SESSION['email'] = $email;
audit_log($db, $userId, 'update_profile');
notification_create(
    $db,
    $userId,
    $_SESSION['role'] ?? 'student',
    'profile_updated',
    'Profile updated',
    'Your account profile information was updated successfully.',
    '../../views/user/account_settings.php'
);
$_SESSION['success'] = "Profile updated successfully.";
header("Location: ../../views/user/account_settings.php");
exit();
