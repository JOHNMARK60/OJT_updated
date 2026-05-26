<?php

require_once __DIR__ . '/../config/database.php';

function ensure_notifications_table(PDO $db) {
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        role_target VARCHAR(20) NULL,
        type VARCHAR(80) NOT NULL,
        title VARCHAR(160) NOT NULL,
        message TEXT NOT NULL,
        link VARCHAR(255) NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        read_at DATETIME NULL,
        INDEX idx_notifications_user_read (user_id, is_read),
        INDEX idx_notifications_role_read (role_target, is_read),
        INDEX idx_notifications_created (created_at)
    )");
}

function notification_create(PDO $db, $userId, $roleTarget, $type, $title, $message, $link = null) {
    ensure_notifications_table($db);
    $stmt = $db->prepare("INSERT INTO notifications (user_id, role_target, type, title, message, link)
        VALUES (:user_id, :role_target, :type, :title, :message, :link)");
    $stmt->execute([
        ':user_id' => $userId ?: null,
        ':role_target' => $roleTarget ?: null,
        ':type' => $type,
        ':title' => $title,
        ':message' => $message,
        ':link' => $link,
    ]);
}

function notification_create_for_admins(PDO $db, $type, $title, $message, $link = null) {
    ensure_notifications_table($db);
    $stmt = $db->query("SELECT id FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved')");
    $adminIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!$adminIds) {
        notification_create($db, null, 'admin', $type, $title, $message, $link);
        return;
    }

    foreach ($adminIds as $adminId) {
        notification_create($db, (int)$adminId, 'admin', $type, $title, $message, $link);
    }
}

function notification_scope_sql($role) {
    if ($role === 'admin') {
        return "(user_id = :uid OR (user_id IS NULL AND role_target IN ('admin', 'all')))";
    }
    return "(user_id = :uid OR (user_id IS NULL AND role_target IN ('student', 'all')))";
}

function notification_unread_count(PDO $db, $userId, $role) {
    ensure_notifications_table($db);
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE " . notification_scope_sql($role) . " AND is_read = 0");
    $stmt->execute([':uid' => $userId]);
    return (int)$stmt->fetchColumn();
}

function notification_recent(PDO $db, $userId, $role, $limit = 8) {
    ensure_notifications_table($db);
    $limit = max(1, min(20, (int)$limit));
    $stmt = $db->prepare("SELECT * FROM notifications
        WHERE " . notification_scope_sql($role) . "
        ORDER BY is_read ASC, created_at DESC
        LIMIT " . $limit);
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function notification_mark_all_read(PDO $db, $userId, $role) {
    ensure_notifications_table($db);
    $stmt = $db->prepare("UPDATE notifications
        SET is_read = 1, read_at = NOW()
        WHERE " . notification_scope_sql($role) . " AND is_read = 0");
    $stmt->execute([':uid' => $userId]);
}

function notification_mark_one_read(PDO $db, $notificationId, $userId, $role) {
    ensure_notifications_table($db);
    $stmt = $db->prepare("UPDATE notifications
        SET is_read = 1, read_at = NOW()
        WHERE id = :id AND " . notification_scope_sql($role));
    $stmt->execute([
        ':id' => $notificationId,
        ':uid' => $userId,
    ]);
}
