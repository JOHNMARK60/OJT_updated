<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['profile_pic'])) {
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$config = app_config();
$file = $_FILES['profile_pic'];

if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $config['upload_max_bytes']) {
    $_SESSION['error'] = "Upload failed or file is too large.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($allowed[$mime])) {
    $_SESSION['error'] = "Only JPG, PNG, and WEBP images are allowed.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$uploadDir = __DIR__ . '/../../assets/uploads/profiles';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$filename = 'profile_' . $_SESSION['user_id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
$target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    $_SESSION['error'] = "Could not save uploaded image.";
    header("Location: ../../views/user/account_settings.php");
    exit();
}

$db = (new Database())->getConnection();
$stmt = $db->prepare("UPDATE users SET profile_pic = :pic, updated_at = NOW() WHERE id = :id");
$stmt->execute([':pic' => $filename, ':id' => $_SESSION['user_id']]);
audit_log($db, $_SESSION['user_id'], 'upload_profile_picture');
notification_create(
    $db,
    $_SESSION['user_id'],
    $_SESSION['role'] ?? 'student',
    'profile_picture_updated',
    'Profile picture updated',
    'Your profile picture was updated successfully.',
    '../../views/user/account_settings.php'
);

$_SESSION['success'] = "Profile picture updated.";
header("Location: ../../views/user/account_settings.php");
exit();
