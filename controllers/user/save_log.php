<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();

    $user_id = $_SESSION['user_id'];

    $log_date = db_current_date($db);
    $activity = trim($_POST['task_done'] ?? '');
    if ($activity === '') {
        $_SESSION['error'] = "Task Done / Activity is required.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $logDateObject = DateTime::createFromFormat('!Y-m-d', (string)$log_date);
    $dateErrors = DateTime::getLastErrors();
    $hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if (!$logDateObject || $hasDateErrors) {
        $_SESSION['error'] = "Unable to determine today's server date. Please try again.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $log_date = $logDateObject->format('Y-m-d');

    try {
        $db->beginTransaction();

        $existingStmt = $db->prepare("SELECT *
            FROM daily_logs
            WHERE user_id = :uid AND log_date = :ldate
            LIMIT 1
            FOR UPDATE");
        $existingStmt->execute([
            ':uid' => $user_id,
            ':ldate' => $log_date,
        ]);
        $existingLog = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingLog && dtr_log_has_daily_activity($existingLog)) {
            $db->rollBack();
            $_SESSION['error'] = "You already submitted your daily log for today. You may edit it from My Daily Logs.";
            header("Location: ../../views/user/add_log.php");
            exit();
        }

        $minutes = $existingLog ? dtr_log_rendered_minutes($existingLog) : 0;
        $hours = number_format($minutes / 60, 2, '.', '');

        if ($existingLog) {
            $stmt = $db->prepare("UPDATE daily_logs
                SET task_done = :task,
                    activity = :activity,
                    hours_rendered = :hrs,
                    rendered_minutes = :minutes,
                    status = 'Approved',
                    reviewed_at = COALESCE(reviewed_at, NOW())
                WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':task' => $activity,
                ':activity' => $activity,
                ':hrs' => $hours,
                ':minutes' => $minutes,
                ':id' => (int)$existingLog['id'],
                ':uid' => $user_id,
            ]);
            $message = "Daily log submitted and automatically approved.";
            $auditAction = 'update_log';
            $notificationTitle = 'Daily log submitted';
            $notificationMessage = ($_SESSION['name'] ?? 'A student') . ' submitted a daily log for ' . $log_date . '.';
        } else {
            $stmt = $db->prepare("INSERT INTO daily_logs
                    (user_id, log_date, activity, task_done, hours_rendered, rendered_minutes, status, reviewed_at)
                VALUES
                    (:uid, :ldate, :activity, :task, :hrs, :minutes, 'Approved', NOW())");
            $stmt->execute([
                ':uid' => $user_id,
                ':ldate' => $log_date,
                ':activity' => $activity,
                ':task' => $activity,
                ':hrs' => $hours,
                ':minutes' => $minutes,
            ]);
            $message = "Daily log submitted and automatically approved.";
            $auditAction = 'add_log';
            $notificationTitle = 'Daily log submitted';
            $notificationMessage = ($_SESSION['name'] ?? 'A student') . ' submitted a daily log for ' . $log_date . '.';
        }

        $db->commit();

        audit_log($db, $user_id, $auditAction, 'Saved log for ' . $log_date);
        notification_create_for_admins(
            $db,
            'student_log_submitted',
            $notificationTitle,
            $notificationMessage,
            '../../views/admin/pending_logs.php?status=Approved'
        );

        $_SESSION['success'] = $message;
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $_SESSION['error'] = "Database Error: " . $e->getMessage();
    }

    // REDIRECT BACK
    header("Location: ../../views/user/add_log.php");
    exit();
}
?>
