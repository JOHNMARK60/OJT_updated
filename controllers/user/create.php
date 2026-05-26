<?php
session_start();
require_once "../../config/database.php";
require_once "../../classes/user.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";
require_once "../../helpers/course_helper.php";

function registration_email_has_valid_domain($email) {
    $email = trim((string)$email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $domain = substr(strrchr($email, '@'), 1);
    if (!$domain || !str_contains($domain, '.') || preg_match('/\s/', $domain)) {
        return false;
    }

    if (function_exists('checkdnsrr')) {
        return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
    }

    return true;
}

function registration_validate_student_id_upload($file, $required, $maxBytes) {
    if (!$required) {
        return ['ok' => true, 'file' => null];
    }

    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'Please upload a clear picture of your Student ID.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Student ID image upload failed. Please try again.'];
    }

    if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
        return ['ok' => false, 'message' => 'Student ID image must not exceed ' . number_format($maxBytes / 1024 / 1024, 1) . 'MB.'];
    }

    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
        return ['ok' => false, 'message' => 'Student ID image must be a JPG, JPEG, or PNG file.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    if (!isset($allowedMimes[$mime]) || !getimagesize($file['tmp_name'])) {
        return ['ok' => false, 'message' => 'Student ID upload must be a valid JPG or PNG image.'];
    }

    return [
        'ok' => true,
        'file' => [
            'tmp_name' => $file['tmp_name'],
            'extension' => $allowedMimes[$mime],
        ],
    ];
}

function registration_store_student_id_upload($validatedFile) {
    if (!$validatedFile) {
        return null;
    }

    $uploadDir = __DIR__ . '/../../storage/student_ids';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'student_id_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $validatedFile['extension'];
    $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($validatedFile['tmp_name'], $target)) {
        throw new RuntimeException('Unable to store Student ID image securely.');
    }

    return $filename;
}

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
    if ($isAdminCreator && !preg_match('#^\.\./\.\./views/admin/(user_management|pending_users)\.php(\?.*)?$#', $returnTo)) {
        $returnTo = "../../views/admin/user_management.php";
    }

    if (!csrf_check()) {
        registration_redirect_with_errors($returnTo, ['form' => "Invalid form token. Please try again."], $_POST);
    }

    $database = new Database();
    $db = $database->getConnection();
    ensure_courses_table($db);
    $appConfig = require "../../config/app.php";
    $studentIdUploadMax = (int)($appConfig['student_id_upload_max_bytes'] ?? (3 * 1024 * 1024));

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
    } elseif (!registration_email_has_valid_domain($oldInput['email'])) {
        $errors['email'] = "Please use a real email address with a valid mail domain.";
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
        } elseif (!course_find_by_value($db, $oldInput['course'], true)) {
            $errors['course'] = "Please select an active course from the list.";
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

        $studentIdUpload = registration_validate_student_id_upload($_FILES['student_id_image'] ?? null, true, $studentIdUploadMax);
        if (!$studentIdUpload['ok']) {
            $errors['student_id_image'] = $studentIdUpload['message'];
        }
    } else {
        $studentIdUpload = ['ok' => true, 'file' => null];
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
    $user->status = $isAdminCreator ? 'approved' : 'pending';
    $user->approved_at = $isAdminCreator ? date('Y-m-d H:i:s') : null;
    $user->approved_by = $isAdminCreator ? (int)($_SESSION['user_id'] ?? 0) : null;
    $user->password = $password;

    $storedStudentIdImage = null;
    try {
        if ($studentFieldsRequired) {
            $storedStudentIdImage = registration_store_student_id_upload($studentIdUpload['file'] ?? null);
            $user->student_id_image = $storedStudentIdImage;
        }

        if ($user->create()) {
            $newUserId = (int)$db->lastInsertId();
            unset($_SESSION['old_input'], $_SESSION['form_errors']);
            audit_log($db, $_SESSION['user_id'] ?? null, $user->role === 'admin' ? 'create_admin' : 'create_user', 'Created account: ' . $user->email);
            if ($user->role === 'student') {
                notification_create_for_admins(
                    $db,
                    $isAdminCreator ? 'student_created' : 'student_registration_pending',
                    $isAdminCreator ? 'Student account created' : 'New student registration pending',
                    $isAdminCreator ? $user->name . ' was added by an administrator.' : $user->name . ' submitted a registration for approval.',
                    $isAdminCreator ? '../../views/admin/user_management.php' : '../../views/admin/pending_users.php'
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
            if ($isAdminCreator) {
                $_SESSION['success'] = "Account created successfully!";
                header("Location: " . $returnTo);
            } else {
                $_SESSION['success'] = "Your account has been submitted for approval. Please wait for admin verification.";
                header("Location: ../../views/user/login.php");
            }
        } else {
            if ($storedStudentIdImage) {
                @unlink(__DIR__ . '/../../storage/student_ids/' . $storedStudentIdImage);
            }
            registration_redirect_with_errors($returnTo, ['email' => "Unable to create account. Email might already exist."], $oldInput);
        }
    } catch (Exception $e) {
        if ($storedStudentIdImage) {
            @unlink(__DIR__ . '/../../storage/student_ids/' . $storedStudentIdImage);
        }
        registration_redirect_with_errors($returnTo, ['form' => "System Error: " . $e->getMessage()], $oldInput);
    }
    exit();
}
?>
