<?php

require_once __DIR__ . '/../config/database.php';

function app_config() {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/app.php';
    }
    return $config;
}

function account_status_allows_login($status) {
    $status = strtolower((string)($status ?: 'active'));
    return in_array($status, ['active', 'approved'], true);
}

function account_status_block_message($status) {
    $status = strtolower((string)($status ?: 'inactive'));
    if ($status === 'pending') {
        return "Your account is still pending admin approval.";
    }
    if ($status === 'rejected') {
        return "Your account registration was rejected. Please contact the administrator.";
    }
    if ($status === 'archived') {
        return "This account has been archived. Please contact the administrator.";
    }
    return "This account is inactive. Please contact the administrator.";
}

function ensure_default_admin($db) {
    if (!$db instanceof PDO) {
        return;
    }

    $config = app_config();

    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved')");
    $stmt->execute();
    if ((int)$stmt->fetchColumn() > 0) {
        return;
    }

    $check = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $check->execute([':email' => $config['default_admin_email']]);
    if ($check->fetchColumn()) {
        $update = $db->prepare("UPDATE users
            SET role = 'admin',
                status = 'active',
                deleted_at = NULL,
                archived_at = NULL,
                archived_by = NULL,
                archive_reason = NULL,
                password = :password
            WHERE email = :email");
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

    try {
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("SELECT deleted_at, COALESCE(status, 'active') AS status FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        $accountStatus = strtolower((string)($account['status'] ?? 'archived'));
        if (!$account || !empty($account['deleted_at']) || $accountStatus === 'archived' || !account_status_allows_login($accountStatus)) {
            $message = account_status_block_message($accountStatus);
            close_activity_session($db, $accountStatus === 'archived' ? 'archived' : 'blocked');
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
            }
            session_destroy();
            session_start();
            $_SESSION['error'] = $message;
            header("Location: /OJT_FINAL/views/user/login.php");
            exit();
        }
    } catch (Throwable $e) {
        // Keep existing behavior if the account status check cannot run.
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

function activity_session_lock(PDO $db, $userId) {
    try {
        $stmt = $db->query("SELECT GET_LOCK(" . $db->quote('ojt_activity_session_' . (int)$userId) . ", 5)");
        return (int)$stmt->fetchColumn() === 1;
    } catch (Throwable $e) {
        return false;
    }
}

function activity_session_unlock(PDO $db, $userId) {
    try {
        $db->query("SELECT RELEASE_LOCK(" . $db->quote('ojt_activity_session_' . (int)$userId) . ")");
    } catch (Throwable $e) {
        // Named locks are a best-effort guard against duplicate active sessions.
    }
}

function activity_session_snapshot(PDO $db, $userId) {
    $stmt = $db->prepare("SELECT *,
            UNIX_TIMESTAMP(login_time) AS login_epoch,
            UNIX_TIMESTAMP(COALESCE(resume_time, login_time)) AS resume_epoch,
            UNIX_TIMESTAMP(NOW()) AS server_epoch
        FROM activity_sessions
        WHERE user_id = :uid
            AND logout_time IS NULL
            AND COALESCE(status, 'active') IN ('active', 'paused')
        ORDER BY login_time DESC, id DESC
        LIMIT 1");
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function db_current_epoch(PDO $db) {
    try {
        return (int)$db->query("SELECT UNIX_TIMESTAMP(NOW())")->fetchColumn();
    } catch (Throwable $e) {
        return time();
    }
}

function db_current_date(PDO $db) {
    try {
        $date = (string)$db->query("SELECT CURDATE()")->fetchColumn();
        return $date !== '' ? $date : date('Y-m-d');
    } catch (Throwable $e) {
        return date('Y-m-d');
    }
}

function activity_session_elapsed_seconds(array $session) {
    $durationSeconds = max(0, (int)($session['duration_seconds'] ?? 0));
    if (($session['status'] ?? 'active') === 'paused') {
        return $durationSeconds;
    }

    $serverEpoch = isset($session['server_epoch']) ? (int)$session['server_epoch'] : time();
    if (isset($session['resume_epoch']) && (int)$session['resume_epoch'] > 0) {
        $anchorEpoch = (int)$session['resume_epoch'];
    } else {
        $anchor = !empty($session['resume_time']) ? $session['resume_time'] : ($session['login_time'] ?? '');
        $anchorEpoch = $anchor !== '' ? strtotime((string)$anchor) : false;
    }

    if (!$anchorEpoch) {
        return $durationSeconds;
    }

    return $durationSeconds + max(0, $serverEpoch - (int)$anchorEpoch);
}

function start_activity_session(PDO $db, $userId, $resumePaused = true) {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return null;
    }

    $locked = activity_session_lock($db, $userId);
    try {
        $stmt = $db->prepare("SELECT id, status
            FROM activity_sessions
            WHERE user_id = :uid
                AND logout_time IS NULL
                AND COALESCE(status, 'active') IN ('active', 'paused')
            ORDER BY login_time DESC, id DESC");
        $stmt->execute([':uid' => $userId]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($sessions) {
            $primaryId = (int)$sessions[0]['id'];
            $duplicateIds = array_map('intval', array_column(array_slice($sessions, 1), 'id'));
            if ($duplicateIds) {
                $placeholders = implode(',', array_fill(0, count($duplicateIds), '?'));
                $closeDuplicates = $db->prepare("UPDATE activity_sessions
                    SET logout_time = NOW(),
                        duration_seconds = CASE
                            WHEN COALESCE(status, 'active') = 'paused'
                                THEN COALESCE(duration_seconds, 0)
                            ELSE COALESCE(duration_seconds, 0) + GREATEST(0, COALESCE(TIMESTAMPDIFF(SECOND, COALESCE(resume_time, login_time), NOW()), 0))
                        END,
                        status = 'duplicate_closed',
                        updated_at = NOW()
                    WHERE id IN ($placeholders)");
                $closeDuplicates->execute($duplicateIds);
            }

            if ($resumePaused) {
                $db->prepare("UPDATE activity_sessions
                    SET status = 'active',
                        resume_time = CASE
                            WHEN status = 'paused' THEN NOW()
                            WHEN resume_time IS NULL AND COALESCE(duration_seconds, 0) > 0 THEN NOW()
                            WHEN resume_time IS NULL THEN login_time
                            ELSE resume_time
                        END,
                        updated_at = NOW()
                    WHERE id = :id")->execute([':id' => $primaryId]);
            } else {
                $db->prepare("UPDATE activity_sessions
                    SET resume_time = CASE
                            WHEN status = 'active' AND resume_time IS NULL AND COALESCE(duration_seconds, 0) > 0 THEN NOW()
                            WHEN status = 'active' AND resume_time IS NULL THEN login_time
                            ELSE resume_time
                        END,
                        updated_at = NOW()
                    WHERE id = :id")->execute([':id' => $primaryId]);
            }

            $_SESSION['activity_session_id'] = $primaryId;
            return activity_session_snapshot($db, $userId);
        }

        $stmt = $db->prepare("INSERT INTO activity_sessions (user_id, login_time, resume_time, ip_address, user_agent, status)
            VALUES (:uid, NOW(), NOW(), :ip, :ua, 'active')");
        $stmt->execute([
            ':uid' => $userId,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
        $_SESSION['activity_session_id'] = (int)$db->lastInsertId();
        return activity_session_snapshot($db, $userId);
    } finally {
        if ($locked) {
            activity_session_unlock($db, $userId);
        }
    }
}

function sync_activity_session_timer(PDO $db, $userId, $event = '') {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return null;
    }

    if (in_array($event, ['auto_logout', 'auto_pause'], true)) {
        $event = '';
    }

    $session = start_activity_session($db, $userId, true);
    if (!$session) {
        return null;
    }

    $activeElapsed = activity_session_elapsed_seconds($session);
    $previousDuration = max(0, (int)($session['duration_seconds'] ?? 0));

    $locked = activity_session_lock($db, $userId);
    try {
        $db->beginTransaction();

        $userStmt = $db->prepare("SELECT rendered_seconds FROM users WHERE id = :uid FOR UPDATE");
        $userStmt->execute([':uid' => $userId]);
        $renderedSeconds = max(0, (int)$userStmt->fetchColumn());
        $baseSeconds = max(0, $renderedSeconds - $previousDuration);
        $totalSeconds = $baseSeconds + $activeElapsed;

        $status = 'active';
        $pauseSql = '';
        $resumeSql = ', resume_time = NOW(), pause_time = NULL';
        $updateSession = $db->prepare("UPDATE activity_sessions
            SET duration_seconds = :active_seconds,
                status = :status,
                updated_at = NOW()
                $pauseSql
                $resumeSql
            WHERE id = :id AND user_id = :uid AND logout_time IS NULL");
        $updateSession->execute([
            ':active_seconds' => $activeElapsed,
            ':status' => $status,
            ':id' => (int)$session['id'],
            ':uid' => $userId,
        ]);

        $updateUser = $db->prepare("UPDATE users SET rendered_seconds = :total_seconds, updated_at = NOW() WHERE id = :uid");
        $updateUser->execute([
            ':total_seconds' => $totalSeconds,
            ':uid' => $userId,
        ]);

        $db->commit();

        $serverEpoch = (int)($session['server_epoch'] ?? db_current_epoch($db));
        $displayStartedEpoch = $status === 'active' ? max(0, $serverEpoch - $activeElapsed) : (int)($session['resume_epoch'] ?? $serverEpoch);
        return [
            'session_id' => (int)$session['id'],
            'started_at' => $session['login_time'],
            'started_epoch' => $displayStartedEpoch,
            'active_seconds' => $activeElapsed,
            'base_seconds' => $baseSeconds,
            'total_seconds' => $totalSeconds,
            'status' => $status,
            'server_epoch' => $serverEpoch,
        ];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return null;
    } finally {
        if ($locked) {
            activity_session_unlock($db, $userId);
        }
    }
}

function activity_session_seconds_for_date(PDO $db, $userId, $date) {
    $userId = (int)$userId;
    $dateObject = DateTime::createFromFormat('!Y-m-d', (string)$date);
    $dateErrors = DateTime::getLastErrors();
    $hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if ($userId <= 0 || !$dateObject || $hasDateErrors) {
        return 0;
    }

    $start = $dateObject->format('Y-m-d 00:00:00');
    $end = $dateObject->modify('+1 day')->format('Y-m-d 00:00:00');

    $stmt = $db->prepare("SELECT COALESCE(SUM(GREATEST(0, TIMESTAMPDIFF(
            SECOND,
            GREATEST(login_time, :start_at),
            LEAST(
                CASE
                    WHEN logout_time IS NOT NULL THEN logout_time
                    WHEN COALESCE(status, 'active') = 'paused' THEN COALESCE(pause_time, updated_at, NOW())
                    ELSE NOW()
                END,
                :end_at
            )
        ))), 0) AS total_seconds
        FROM activity_sessions
        WHERE user_id = :uid
            AND COALESCE(status, 'active') <> 'duplicate_closed'
            AND login_time < :end_at_filter
            AND CASE
                    WHEN logout_time IS NOT NULL THEN logout_time
                    WHEN COALESCE(status, 'active') = 'paused' THEN COALESCE(pause_time, updated_at, NOW())
                    ELSE NOW()
                END > :start_at_filter");
    $stmt->execute([
        ':uid' => $userId,
        ':start_at' => $start,
        ':end_at' => $end,
        ':start_at_filter' => $start,
        ':end_at_filter' => $end,
    ]);

    return max(0, (int)$stmt->fetchColumn());
}

function close_activity_session(PDO $db, $status = 'logout') {
    if (empty($_SESSION['user_id'])) {
        return;
    }

    $userId = (int)$_SESSION['user_id'];
    $sessionId = !empty($_SESSION['activity_session_id']) ? (int)$_SESSION['activity_session_id'] : null;
    $allowedStatuses = ['logout', 'auto_logout', 'archived', 'completed', 'blocked'];
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'logout';
    }

    $locked = activity_session_lock($db, $userId);
    try {
        $where = $sessionId ? "id = :id AND user_id = :uid" : "user_id = :uid";
        $stmt = $db->prepare("SELECT id, login_time, resume_time, duration_seconds, status,
                UNIX_TIMESTAMP(COALESCE(resume_time, login_time)) AS resume_epoch,
                UNIX_TIMESTAMP(NOW()) AS server_epoch
            FROM activity_sessions
            WHERE $where
                AND logout_time IS NULL
                AND COALESCE(status, 'active') IN ('active', 'paused')
            ORDER BY login_time DESC, id DESC
            LIMIT 1");
        $params = [':uid' => $userId];
        if ($sessionId) {
            $params[':id'] = $sessionId;
        }
        $stmt->execute($params);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$session) {
            unset($_SESSION['activity_session_id']);
            return;
        }

        $elapsedSeconds = activity_session_elapsed_seconds($session);
        $previousDuration = max(0, (int)$session['duration_seconds']);

        $db->beginTransaction();

        $userStmt = $db->prepare("SELECT rendered_seconds FROM users WHERE id = :uid FOR UPDATE");
        $userStmt->execute([':uid' => $userId]);
        $renderedSeconds = max(0, (int)$userStmt->fetchColumn());
        $baseSeconds = max(0, $renderedSeconds - $previousDuration);
        $totalSeconds = $baseSeconds + $elapsedSeconds;

        $closeStmt = $db->prepare("UPDATE activity_sessions
            SET logout_time = NOW(),
                duration_seconds = :duration_seconds,
                status = :status,
                updated_at = NOW()
            WHERE id = :id AND logout_time IS NULL");
        $closeStmt->execute([
            ':duration_seconds' => $elapsedSeconds,
            ':status' => $status,
            ':id' => (int)$session['id'],
        ]);

        $userUpdate = $db->prepare("UPDATE users SET rendered_seconds = :total_seconds, updated_at = NOW() WHERE id = :uid");
        $userUpdate->execute([
            ':total_seconds' => $totalSeconds,
            ':uid' => $userId,
        ]);

        $db->commit();
        unset($_SESSION['activity_session_id']);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    } finally {
        if ($locked) {
            activity_session_unlock($db, $userId);
        }
    }
}
