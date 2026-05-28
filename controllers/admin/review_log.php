<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: ../../views/admin/pending_logs.php");
    exit();
}

$action = $_POST['action'] ?? 'comment';
$logId = (int)($_POST['log_id'] ?? 0);
$comment = trim($_POST['admin_comment'] ?? '');

if (!in_array($action, ['comment', 'Approved'], true) || $logId <= 0) {
    $_SESSION['error'] = "Invalid review action.";
    header("Location: ../../views/admin/pending_logs.php");
    exit();
}

$db = (new Database())->getConnection();
$lookup = $db->prepare("SELECT dl.user_id, dl.log_date, dl.status, u.name FROM daily_logs dl LEFT JOIN users u ON u.id = dl.user_id WHERE dl.id = :id LIMIT 1");
$lookup->execute([':id' => $logId]);
$log = $lookup->fetch(PDO::FETCH_ASSOC);

$stmt = $db->prepare("UPDATE daily_logs
    SET status = CASE WHEN status = 'Pending' THEN 'Approved' ELSE status END,
        admin_comment = :comment,
        reviewed_by = :admin,
        reviewed_at = NOW()
    WHERE id = :id");
$stmt->execute([
    ':comment' => $comment,
    ':admin' => $_SESSION['user_id'],
    ':id' => $logId,
]);

audit_log($db, $_SESSION['user_id'], 'daily_log_feedback', 'Log ID ' . $logId);
if ($log && !empty($log['user_id'])) {
    $dateLabel = $log['log_date'] ? date('M d, Y', strtotime($log['log_date'])) : 'your daily log';
    notification_create(
        $db,
        (int)$log['user_id'],
        'student',
        'daily_log_feedback',
        'Daily log feedback',
        'Feedback was saved for your daily log for ' . $dateLabel . '.' . ($comment !== '' ? ' Feedback: ' . $comment : ''),
        '../../views/user/view_logs.php'
    );
}
$_SESSION['success'] = "Daily log feedback saved.";
header("Location: ../../views/admin/pending_logs.php?status=Approved");
exit();
