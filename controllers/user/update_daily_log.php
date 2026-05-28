<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error'] = "Invalid form token. Please try again.";
    header("Location: ../../views/user/my_daily_logs.php");
    exit();
}

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);
$logId = (int)($_POST['id'] ?? 0);
$activity = trim($_POST['task_done'] ?? '');

if ($logId <= 0 || $activity === '') {
    $_SESSION['error'] = "Please provide a valid daily log and activity.";
    header("Location: ../../views/user/my_daily_logs.php");
    exit();
}

try {
    $db->beginTransaction();

    $lookup = $db->prepare("SELECT *
        FROM daily_logs
        WHERE id = :id AND user_id = :uid
        LIMIT 1
        FOR UPDATE");
    $lookup->execute([
        ':id' => $logId,
        ':uid' => $userId,
    ]);
    $log = $lookup->fetch(PDO::FETCH_ASSOC);

    if (!$log) {
        $db->rollBack();
        $_SESSION['error'] = "Daily log not found or you do not have permission to edit it.";
        header("Location: ../../views/user/my_daily_logs.php");
        exit();
    }

    $minutes = dtr_log_rendered_minutes($log);
    $hours = number_format($minutes / 60, 2, '.', '');

    $update = $db->prepare("UPDATE daily_logs
        SET task_done = :task,
            activity = :activity,
            rendered_minutes = :minutes,
            hours_rendered = :hours,
            status = 'Approved',
            reviewed_at = COALESCE(reviewed_at, NOW())
        WHERE id = :id AND user_id = :uid");
    $update->execute([
        ':task' => $activity,
        ':activity' => $activity,
        ':minutes' => $minutes,
        ':hours' => $hours,
        ':id' => $logId,
        ':uid' => $userId,
    ]);

    $db->commit();
    audit_log($db, $userId, 'edit_daily_log', 'Edited daily log ID ' . $logId);
    $_SESSION['success'] = "Daily log updated successfully.";
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $_SESSION['error'] = "Unable to update daily log. Please try again.";
}

header("Location: ../../views/user/my_daily_logs.php");
exit();
