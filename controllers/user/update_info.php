<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";
require_once "../../helpers/course_helper.php";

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
$course = trim($_POST['course'] ?? '');
$major = trim($_POST['major'] ?? '');
$currentProfileStmt = $db->prepare("SELECT course, major FROM users WHERE id = :id LIMIT 1");
$currentProfileStmt->execute([':id' => $userId]);
$currentProfile = $currentProfileStmt->fetch(PDO::FETCH_ASSOC) ?: ['course' => '', 'major' => ''];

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

if ($course !== '') {
    $selectedCourse = course_find_by_value($db, $course, true);
    if (!$selectedCourse) {
        if ($course !== (string)($currentProfile['course'] ?? '')) {
            $_SESSION['error'] = "Please select an active course from the list.";
            header("Location: ../../views/user/account_settings.php");
            exit();
        }
    } elseif (!course_major_is_valid($db, $selectedCourse, $major) && $major !== (string)($currentProfile['major'] ?? '')) {
        $_SESSION['error'] = $major === '' ? "Please select a major for this course." : "Please select a valid major for this course.";
        header("Location: ../../views/user/account_settings.php");
        exit();
    }
} else {
    $major = '';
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
    ':course' => $course !== '' ? $course : null,
    ':major' => $major !== '' ? $major : null,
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
