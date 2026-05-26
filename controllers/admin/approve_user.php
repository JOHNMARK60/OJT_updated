<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/notification_helper.php";
require_once "../../helpers/mail_helper.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error_msg'] = "Invalid form token. Please try again.";
    header("Location: ../../views/admin/pending_users.php");
    exit();
}

$userId = (int)($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';
$returnTo = $_POST['return_to'] ?? '../../views/admin/pending_users.php';
if (!preg_match('#^\.\./\.\./views/admin/(pending_users|user_management)\.php(\?.*)?$#', $returnTo)) {
    $returnTo = '../../views/admin/pending_users.php';
}

if ($userId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['error_msg'] = "Invalid approval request.";
    header("Location: " . $returnTo);
    exit();
}

$db = (new Database())->getConnection();

try {
    $stmt = $db->prepare("SELECT id, name, email, role, status
        FROM users
        WHERE id = :id AND role = 'student' AND deleted_at IS NULL
        LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['error_msg'] = "Student account not found.";
        header("Location: " . $returnTo);
        exit();
    }

    if ($action === 'approve') {
        $update = $db->prepare("UPDATE users
            SET status = 'approved',
                approved_at = NOW(),
                approved_by = :admin,
                updated_at = NOW()
            WHERE id = :id");
        $update->execute([
            ':admin' => (int)$_SESSION['user_id'],
            ':id' => $userId,
        ]);

        audit_log($db, $_SESSION['user_id'], 'approve_user', 'Approved user ID ' . $userId);
        notification_create(
            $db,
            $userId,
            'student',
            'account_approved',
            'Account approved',
            'Your OJT account has been approved. You can now sign in.',
            '../../views/user/dashboard.php'
        );

        $mail = send_account_approved_email($user['email'], $user['name']);
        $_SESSION['success_msg'] = "Student account approved successfully.";
        if (!$mail['sent']) {
            $_SESSION['warning_msg'] = "The account was approved, but the email notification was not sent. " . $mail['message'];
        }
    } else {
        $update = $db->prepare("UPDATE users
            SET status = 'rejected',
                approved_at = NULL,
                approved_by = NULL,
                updated_at = NOW()
            WHERE id = :id");
        $update->execute([':id' => $userId]);

        audit_log($db, $_SESSION['user_id'], 'reject_user', 'Rejected user ID ' . $userId);
        notification_create(
            $db,
            $userId,
            'student',
            'account_rejected',
            'Registration rejected',
            'Your OJT account registration was not approved. Please contact the administrator.',
            '../../views/user/login.php'
        );

        $mail = send_account_rejected_email($user['email'], $user['name']);
        $_SESSION['success_msg'] = "Student account rejected.";
        if (!$mail['sent']) {
            $_SESSION['warning_msg'] = "The account was rejected, but the email notification was not sent. " . $mail['message'];
        }
    }
} catch (Throwable $e) {
    $_SESSION['error_msg'] = "Approval action failed: " . $e->getMessage();
}

header("Location: " . $returnTo);
exit();
