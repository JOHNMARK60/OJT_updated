<?php
session_start();
require_once "../../config/database.php";
require_once "../../classes/user.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token. Please try again.";
        header("Location: ../../views/user/create.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();
    $user = new User($db);

    // 1. I-CAPTURE ANG DATA
    $user->name = $_POST['name'];
    $user->email = $_POST['email'];
    $requestedRole = $_POST['role'] ?? 'student';
    $isAdminCreator = ($_SESSION['role'] ?? '') === 'admin';
    $user->role = ($isAdminCreator && in_array($requestedRole, ['student', 'admin'], true)) ? $requestedRole : 'student';
    $returnTo = $isAdminCreator ? ($_POST['return_to'] ?? "../../views/admin/user_management.php") : "../../views/user/create.php";
    if ($isAdminCreator && !str_starts_with($returnTo, '../../views/admin/')) {
        $returnTo = "../../views/admin/user_management.php";
    }
    $user->student_id = $_POST['student_id'] ?? null;
    $user->contact = $_POST['contact'] ?? null;
    $user->gender = $_POST['gender'] ?? null;
    $user->dob = $_POST['dob'] ?? null;
    $user->age = $_POST['age'] ?? null;
    $user->course = $_POST['course'] ?? null;
    $user->major = $_POST['major'] ?? null;
    $user->status = 'active';

    // 2. PASSWORD MATCH CHECKING
    if ($_POST['password'] !== $_POST['confirm_password']) {
        $_SESSION['error'] = "Passwords do not match!";
        header("Location: " . $returnTo);
        exit();
    }

    if (strlen($_POST['password']) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header("Location: " . $returnTo);
        exit();
    }

    $user->password = $_POST['password'];

    // 4. DATABASE SAVE
    try {
        if ($user->create()) {
            $newUserId = (int)$db->lastInsertId();
            audit_log($db, $_SESSION['user_id'] ?? null, $user->role === 'admin' ? 'create_admin' : 'create_user', 'Created account: ' . $user->email);
            if ($user->role === 'student') {
                notification_create_for_admins(
                    $db,
                    'student_registered',
                    'New student registered',
                    $user->name . ' created a student account.',
                    '../../views/admin/user_management.php'
                );
            }
            if ($isAdminCreator && $newUserId > 0) {
                notification_create(
                    $db,
                    $newUserId,
                    $user->role,
                    'account_created',
                    'Account created',
                    'Your OJT Logbook account has been created.',
                    $user->role === 'admin' ? '../../views/admin/admin_dashboard.php' : '../../views/user/dashboard.php'
                );
            }
            $_SESSION['success'] = "Account created successfully!";
            header("Location: " . $returnTo);
        } else {
            $_SESSION['error'] = "Unable to create account. Email might already exist.";
            header("Location: " . $returnTo);
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "System Error: " . $e->getMessage();
        header("Location: " . $returnTo);
    }
    exit();
}
?>
