<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token. Please try again.";
        header("Location: ../../views/user/login.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();
    ensure_default_admin($db);

    $email = $_POST['email'];
    $password = $_POST['password'];

    // 1. Pangitaon ang user gamit ang email
    $query = "SELECT id, name, email, password, role, status, deleted_at FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. I-verify ang hashed password (Dili kini pwede i-compare diretso)
        if (password_verify($password, $user['password'])) {
            $accountStatus = strtolower((string)($user['status'] ?? 'active'));
            if (!empty($user['deleted_at']) || $accountStatus === 'archived') {
                $_SESSION['error'] = account_status_block_message('archived');
                header("Location: ../../views/user/login.php");
                exit();
            }

            if (!account_status_allows_login($accountStatus)) {
                if (in_array($accountStatus, ['pending', 'rejected'], true)) {
                    $_SESSION['warning'] = account_status_block_message($accountStatus);
                } else {
                    $_SESSION['error'] = account_status_block_message($accountStatus);
                }
                header("Location: ../../views/user/login.php");
                exit();
            }

            session_regenerate_id(true);
            
            // 3. I-set ang Session Data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['login_started_at'] = time();
            if ($_SESSION['role'] === 'student') {
                start_activity_session($db, $user['id']);
            }
            audit_log($db, $user['id'], 'login');

            // 4. I-redirect sa index.php (Ang index na ang bahala mupadala sa dashboard)
            header("Location: ../../index.php");
            exit();
        } else {
            $_SESSION['error'] = "Invalid email or password!";
        }
    } else {
        $_SESSION['error'] = "Invalid email or password!";
    }

    // Kon mapakyas, balik sa login page
    header("Location: ../../views/user/login.php");
    exit();
}
