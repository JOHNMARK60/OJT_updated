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

$action = $_POST['action'] ?? '';
$logId = (int)($_POST['log_id'] ?? 0);
$comment = trim($_POST['admin_comment'] ?? '');

if (!in_array($action, ['Approved', 'Rejected'], true) || $logId <= 0) {
    $_SESSION['error'] = "Invalid review action.";
    header("Location: ../../views/admin/pending_logs.php");
    exit();
}

$db = (new Database())->getConnection();
$lookup = $db->prepare("SELECT dl.user_id, dl.log_date, u.name FROM daily_logs dl LEFT JOIN users u ON u.id = dl.user_id WHERE dl.id = :id LIMIT 1");
$lookup->execute([':id' => $logId]);
$log = $lookup->fetch(PDO::FETCH_ASSOC);

$stmt = $db->prepare("UPDATE daily_logs SET status = :status, admin_comment = :comment, reviewed_by = :admin, reviewed_at = NOW() WHERE id = :id");
$stmt->execute([
    ':status' => $action,
    ':comment' => $comment,
    ':admin' => $_SESSION['user_id'],
    ':id' => $logId,
]);

audit_log($db, $_SESSION['user_id'], strtolower($action) === 'approved' ? 'approve_log' : 'reject_log', 'Log ID ' . $logId);
if ($log && !empty($log['user_id'])) {
    $dateLabel = $log['log_date'] ? date('M d, Y', strtotime($log['log_date'])) : 'your daily log';
    notification_create(
        $db,
        (int)$log['user_id'],
        'student',
        $action === 'Approved' ? 'log_approved' : 'log_rejected',
        $action === 'Approved' ? 'Log approved' : 'Log rejected',
        $action === 'Approved'
            ? 'Your daily log for ' . $dateLabel . ' was approved.'
            : 'Your daily log for ' . $dateLabel . ' was rejected.' . ($comment !== '' ? ' Feedback: ' . $comment : ''),
        '../../views/user/view_logs.php'
    );
}
$_SESSION['success'] = "Log marked as {$action}.";
header("Location: ../../views/admin/pending_logs.php");
exit();
