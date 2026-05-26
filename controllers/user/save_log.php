<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";
require_once "../../helpers/dtr_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();

    $user_id = $_SESSION['user_id'];

    $log_date = $_POST['log_date'] ?? db_current_date($db);
    $activity = $_POST['task_done'];
    $logDateObject = DateTime::createFromFormat('!Y-m-d', (string)$log_date);
    $dateErrors = DateTime::getLastErrors();
    $hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

    if (!$logDateObject || $hasDateErrors) {
        $_SESSION['error'] = "Please select a valid activity date.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $log_date = $logDateObject->format('Y-m-d');
    sync_activity_session_timer($db, $user_id);
    $hours = number_format(activity_session_seconds_for_date($db, $user_id, $log_date) / 3600, 2, '.', '');

    try {
        $attendance = dtr_activity_session_attendance_fields($db, $user_id, $log_date, 'H:i:s');

        $db->beginTransaction();

        $existingStmt = $db->prepare("SELECT id
            FROM daily_logs
            WHERE user_id = :uid AND log_date = :ldate
            LIMIT 1
            FOR UPDATE");
        $existingStmt->execute([
            ':uid' => $user_id,
            ':ldate' => $log_date,
        ]);
        $existingId = $existingStmt->fetchColumn();

        // AM/PM fields are persisted from the session time period. Empty fields are filled,
        // but existing AM values never overwrite PM values and existing PM values never overwrite AM values.
        if ($existingId) {
            $stmt = $db->prepare("UPDATE daily_logs
                SET task_done = :task,
                    activity = :activity,
                    hours_rendered = :hrs,
                    am_in = CASE WHEN am_in IS NULL THEN :am_in ELSE am_in END,
                    am_out = CASE WHEN am_out IS NULL THEN :am_out ELSE am_out END,
                    pm_in = CASE WHEN pm_in IS NULL THEN :pm_in ELSE pm_in END,
                    pm_out = CASE WHEN pm_out IS NULL THEN :pm_out ELSE pm_out END
                WHERE id = :id AND user_id = :uid");
            $stmt->execute([
                ':task' => $activity,
                ':activity' => $activity,
                ':hrs' => $hours,
                ':am_in' => $attendance['am_in'] !== '' ? $attendance['am_in'] : null,
                ':am_out' => $attendance['am_out'] !== '' ? $attendance['am_out'] : null,
                ':pm_in' => $attendance['pm_in'] !== '' ? $attendance['pm_in'] : null,
                ':pm_out' => $attendance['pm_out'] !== '' ? $attendance['pm_out'] : null,
                ':id' => (int)$existingId,
                ':uid' => $user_id,
            ]);
            $message = "Activity log updated successfully!";
            $auditAction = 'update_log';
            $notificationTitle = 'Student log updated';
            $notificationMessage = ($_SESSION['name'] ?? 'A student') . ' updated a daily log for ' . $log_date . '.';
        } else {
            $stmt = $db->prepare("INSERT INTO daily_logs
                    (user_id, log_date, activity, task_done, hours_rendered, am_in, am_out, pm_in, pm_out, status)
                VALUES
                    (:uid, :ldate, :activity, :task, :hrs, :am_in, :am_out, :pm_in, :pm_out, 'Pending')");
            $stmt->execute([
                ':uid' => $user_id,
                ':ldate' => $log_date,
                ':activity' => $activity,
                ':task' => $activity,
                ':hrs' => $hours,
                ':am_in' => $attendance['am_in'] !== '' ? $attendance['am_in'] : null,
                ':am_out' => $attendance['am_out'] !== '' ? $attendance['am_out'] : null,
                ':pm_in' => $attendance['pm_in'] !== '' ? $attendance['pm_in'] : null,
                ':pm_out' => $attendance['pm_out'] !== '' ? $attendance['pm_out'] : null,
            ]);
            $message = "Activity log saved successfully!";
            $auditAction = 'add_log';
            $notificationTitle = 'New student log submitted';
            $notificationMessage = ($_SESSION['name'] ?? 'A student') . ' submitted a daily log for ' . $log_date . '.';
        }

        $db->commit();

        audit_log($db, $user_id, $auditAction, 'Saved log for ' . $log_date);
        notification_create_for_admins(
            $db,
            'student_log_submitted',
            $notificationTitle,
            $notificationMessage,
            '../../views/admin/pending_logs.php'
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
