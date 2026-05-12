<?php

require_once __DIR__ . '/../config/database.php';

function app_config() {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/app.php';
    }
    return $config;
}

function ensure_default_admin($db) {
    if (!$db instanceof PDO) {
        return;
    }

    $config = app_config();

    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') = 'active'");
    $stmt->execute();
    if ((int)$stmt->fetchColumn() > 0) {
        return;
    }

    $check = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $check->execute([':email' => $config['default_admin_email']]);
    if ($check->fetchColumn()) {
        $update = $db->prepare("UPDATE users SET role = 'admin', status = 'active', deleted_at = NULL, password = :password WHERE email = :email");
        $update->execute([
            ':password' => password_hash($config['default_admin_password'], PASSWORD_DEFAULT),
            ':email' => $config['default_admin_email'],
        ]);
        return;
    }

    $insert = $db->prepare("INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :password, 'admin', 'active')");
    $insert->execute([
        ':name' => $config['default_admin_name'],
        ':email' => $config['default_admin_email'],
        ':password' => password_hash($config['default_admin_password'], PASSWORD_DEFAULT),
    ]);
}

function require_login() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header("Location: /OJT_FINAL/views/user/login.php");
        exit();
    }
}

function require_role($role) {
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        header("Location: /OJT_FINAL/views/user/login.php");
        exit();
    }
}

function audit_log(PDO $db, $userId, $action, $details = null) {
    try {
        $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (:uid, :action, :details, :ip, :ua)");
        $stmt->execute([
            ':uid' => $userId,
            ':action' => $action,
            ':details' => $details,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Audit logging should not break the main user flow.
    }
}

function start_activity_session(PDO $db, $userId) {
    $stmt = $db->prepare("INSERT INTO activity_sessions (user_id, login_time, ip_address, user_agent, status) VALUES (:uid, NOW(), :ip, :ua, 'active')");
    $stmt->execute([
        ':uid' => $userId,
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);
    $_SESSION['activity_session_id'] = $db->lastInsertId();
}

function close_activity_session(PDO $db, $status = 'logout') {
    if (empty($_SESSION['activity_session_id'])) {
        return;
    }

    $stmt = $db->prepare("UPDATE activity_sessions
        SET logout_time = NOW(),
            duration_seconds = TIMESTAMPDIFF(SECOND, login_time, NOW()),
            status = :status
        WHERE id = :id AND logout_time IS NULL");
    $stmt->execute([
        ':status' => $status,
        ':id' => $_SESSION['activity_session_id'],
    ]);
}
