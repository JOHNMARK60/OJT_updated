<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/pdf_helper.php";

require_role('student');

$db = (new Database())->getConnection();
$userId = (int)$_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');
$official = ($_GET['type'] ?? 'official') !== 'all';

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));
$daysInMonth = (int)date('t', strtotime($start));

$stmtUser = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmtUser->execute([':uid' => $userId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];

$statusSql = $official ? "AND status = 'Approved'" : "";
$stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid AND log_date BETWEEN :start AND :end $statusSql ORDER BY log_date ASC");
$stmt->execute([':uid' => $userId, ':start' => $start, ':end' => $end]);

$logs = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
    $logs[(int)date('j', strtotime($log['log_date']))] = $log;
}

$sessionStmt = $db->prepare("SELECT DATE(login_time) log_day, MIN(login_time) first_login, MAX(COALESCE(logout_time, login_time)) last_logout
    FROM activity_sessions
    WHERE user_id = :uid AND DATE(login_time) BETWEEN :start AND :end
    GROUP BY DATE(login_time)");
$sessionStmt->execute([':uid' => $userId, ':start' => $start, ':end' => $end]);

$sessions = [];
foreach ($sessionStmt->fetchAll(PDO::FETCH_ASSOC) as $session) {
    $sessions[(int)date('j', strtotime($session['log_day']))] = $session;
}

$rows = [];
$total = 0;
for ($day = 1; $day <= 31; $day++) {
    $log = $day <= $daysInMonth ? ($logs[$day] ?? null) : null;
    $session = $sessions[$day] ?? null;
    $hours = $log ? (float)$log['hours_rendered'] : 0;
    $total += $hours;
    $firstLogin = $session ? date('h:i A', strtotime($session['first_login'])) : '';
    $lastLogout = $session ? date('h:i A', strtotime($session['last_logout'])) : '';
    $rows[$day] = [
        'am_in' => $log['am_in'] ?? $firstLogin,
        'am_out' => $log['am_out'] ?? '',
        'pm_in' => $log['pm_in'] ?? '',
        'pm_out' => $log['pm_out'] ?? $lastLogout,
        'hours' => $hours,
        'status' => $log['status'] ?? '',
        'remarks' => $log['admin_comment'] ?? '',
    ];
}

$safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $user['name'] ?? 'student');
$filename = 'DTR_' . $safeName . '_' . $month . '.pdf';

dtr_pdf_download(
    $filename,
    $user,
    date('F Y', strtotime($start)),
    $rows,
    $total,
    $official ? 'Official approved' : 'All'
);
