<?php
session_start();
require_once "../../config/database.php";
require_once "../../classes/user.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

function registration_redirect_with_errors($returnTo, $errors, $oldInput) {
    foreach (array_keys($errors) as $field) {
        unset($oldInput[$field]);
    }
    unset($oldInput['password'], $oldInput['confirm_password'], $oldInput['csrf_token']);

    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = $oldInput;
    $_SESSION['error'] = reset($errors) ?: "Please correct the highlighted fields.";
    header("Location: " . $returnTo);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $requestedRole = $_POST['role'] ?? 'student';
    $isAdminCreator = ($_SESSION['role'] ?? '') === 'admin';
    $role = ($isAdminCreator && in_array($requestedRole, ['student', 'admin'], true)) ? $requestedRole : 'student';
    $returnTo = $isAdminCreator ? ($_POST['return_to'] ?? "../../views/admin/user_management.php") : "../../views/user/create.php";
    if ($isAdminCreator && !str_starts_with($returnTo, '../../views/admin/')) {
        $returnTo = "../../views/admin/user_management.php";
    }

    if (!csrf_check()) {
        registration_redirect_with_errors($returnTo, ['form' => "Invalid form token. Please try again."], $_POST);
    }

    $database = new Database();
    $db = $database->getConnection();

    $oldInput = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'role' => $role,
        'student_id' => trim($_POST['student_id'] ?? ''),
        'contact' => trim($_POST['contact'] ?? ''),
        'gender' => $_POST['gender'] ?? '',
        'dob' => $_POST['dob'] ?? '',
        'age' => $_POST['age'] ?? '',
        'course' => $_POST['course'] ?? '',
        'major' => $_POST['major'] ?? '',
    ];

    $errors = [];
    $studentFieldsRequired = $role === 'student';

    if ($oldInput['name'] === '') {
        $errors['name'] = "Full name is required.";
    }

    if ($oldInput['email'] === '' || !filter_var($oldInput['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please enter a valid email address.";
    } else {
        $emailCheck = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $emailCheck->execute([':email' => $oldInput['email']]);
        if ($emailCheck->fetchColumn()) {
            $errors['email'] = "Email address is already registered.";
        }
    }

    if ($studentFieldsRequired) {
        if ($oldInput['student_id'] === '') {
            $errors['student_id'] = "Student ID is required.";
        } elseif (!preg_match('/^[A-Za-z0-9-]{3,80}$/', $oldInput['student_id'])) {
            $errors['student_id'] = "Student ID can use letters, numbers, and hyphens only.";
        }

        if ($oldInput['contact'] === '') {
            $errors['contact'] = "Contact number is required.";
        }

        if ($oldInput['gender'] === '') {
            $errors['gender'] = "Please select a gender.";
        }

        if ($oldInput['dob'] === '') {
            $errors['dob'] = "Date of birth is required.";
        } else {
            $dob = DateTime::createFromFormat('Y-m-d', $oldInput['dob']);
            $dobErrors = DateTime::getLastErrors();
            if (!$dob || ($dobErrors && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0))) {
                $errors['dob'] = "Please enter a valid date of birth.";
            } else {
                $today = new DateTime('today');
                $age = $dob->diff($today)->y;
                if ($dob > $today) {
                    $errors['dob'] = "Date of birth cannot be in the future.";
                } elseif ($age < 15 || $age > 80) {
                    $errors['age'] = "Age must be between 15 and 80.";
                }
                $oldInput['age'] = (string)$age;
            }
        }

        if ($oldInput['course'] === '') {
            $errors['course'] = "Please select a course.";
        }

        $majorsByCourse = [
            'IT' => ['MAJOR IN NETWORKING', 'MAJOR IN PROGRAMMING'],
            'ENGINEERING' => ['CIVIL ENGINEERING', 'COMPUTER ENGINEERING', 'MECHANICAL ENGINEERING', 'ELECTRICAL ENGINEERING'],
            'BIT' => ['HVACR', 'ELECTRONICS', 'DRAFTING', 'FOODTECH', 'FOOD PREP'],
            'FHTM' => ['HOTEL MANAGEMENT', 'TOURISM'],
            'EDUC' => ['BETLED', 'BEED'],
        ];
        if (isset($majorsByCourse[$oldInput['course']]) && !in_array($oldInput['major'], $majorsByCourse[$oldInput['course']], true)) {
            $errors['major'] = "Please select a valid major for this course.";
        }
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if ($password !== $confirmPassword) {
        $errors['password'] = "Passwords do not match.";
        $errors['confirm_password'] = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters.";
    }

    if ($errors) {
        registration_redirect_with_errors($returnTo, $errors, $oldInput);
    }

    $user = new User($db);
    $user->name = $oldInput['name'];
    $user->email = $oldInput['email'];
    $user->role = $role;
    $user->student_id = $studentFieldsRequired ? $oldInput['student_id'] : null;
    $user->contact = $studentFieldsRequired ? $oldInput['contact'] : null;
    $user->gender = $studentFieldsRequired ? $oldInput['gender'] : null;
    $user->dob = $studentFieldsRequired ? $oldInput['dob'] : null;
    $user->age = $studentFieldsRequired ? $oldInput['age'] : null;
    $user->course = $studentFieldsRequired ? $oldInput['course'] : null;
    $user->major = $studentFieldsRequired ? ($oldInput['major'] ?: null) : null;
    $user->status = 'active';
    $user->password = $password;

    try {
        if ($user->create()) {
            $newUserId = (int)$db->lastInsertId();
            unset($_SESSION['old_input'], $_SESSION['form_errors']);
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
            registration_redirect_with_errors($returnTo, ['email' => "Unable to create account. Email might already exist."], $oldInput);
        }
    } catch (Exception $e) {
        registration_redirect_with_errors($returnTo, ['form' => "System Error: " . $e->getMessage()], $oldInput);
    }
    exit();
}
?>
