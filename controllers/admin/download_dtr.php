<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/pdf_helper.php";

require_role('admin');

$db = (new Database())->getConnection();
$studentId = $_GET['student_id'] ?? '';
$month = $_GET['month'] ?? date('Y-m');
$requestedType = $_GET['type'] ?? null;

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

if ($requestedType === null && isset($_GET['status'])) {
    $requestedType = $_GET['status'] === 'All' ? 'all' : 'official';
}

$official = $requestedType !== 'all';
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));
$daysInMonth = (int)date('t', strtotime($start));

if ($studentId === '' || !ctype_digit((string)$studentId)) {
    $_SESSION['error'] = "Please select a student before downloading a DTR PDF.";
    header('Location: ../../views/admin/dtr_reports.php?' . http_build_query([
        'month' => $month,
        'type' => $official ? 'official' : 'all',
    ]));
    exit;
}

$studentId = (int)$studentId;

$studentStmt = $db->prepare("SELECT id, name, student_id, course, major FROM users WHERE id = :id AND role = 'student' AND deleted_at IS NULL LIMIT 1");
$studentStmt->execute([':id' => $studentId]);
$student = $studentStmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    $_SESSION['error'] = "Student not found or inactive.";
    header('Location: ../../views/admin/dtr_reports.php?' . http_build_query([
        'month' => $month,
        'type' => $official ? 'official' : 'all',
    ]));
    exit;
}

$statusSql = $official ? "AND status = 'Approved'" : "";
$stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid AND log_date BETWEEN :start AND :end $statusSql ORDER BY log_date ASC");
$stmt->execute([':uid' => $studentId, ':start' => $start, ':end' => $end]);

$logsByDay = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
    $logsByDay[(int)date('j', strtotime($log['log_date']))] = $log;
}

$sessionStmt = $db->prepare("SELECT DATE(login_time) log_day, MIN(login_time) first_login, MAX(COALESCE(logout_time, login_time)) last_logout
    FROM activity_sessions
    WHERE user_id = :uid AND DATE(login_time) BETWEEN :start AND :end
    GROUP BY DATE(login_time)");
$sessionStmt->execute([':uid' => $studentId, ':start' => $start, ':end' => $end]);

$sessions = [];
foreach ($sessionStmt->fetchAll(PDO::FETCH_ASSOC) as $session) {
    $sessions[(int)date('j', strtotime($session['log_day']))] = $session;
}

$rows = [];
$monthlyTotal = 0;
for ($day = 1; $day <= 31; $day++) {
    $log = $day <= $daysInMonth ? ($logsByDay[$day] ?? null) : null;
    $session = $sessions[$day] ?? null;
    $hours = $log ? (float)$log['hours_rendered'] : 0;
    $monthlyTotal += $hours;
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

$student['student_id'] = $student['student_id'] ?: $student['id'];
$safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $student['name'] ?? 'student');
$filename = 'DTR_' . $safeName . '_' . $month . '.pdf';

dtr_pdf_download(
    $filename,
    $student,
    date('F Y', strtotime($start)),
    $rows,
    $monthlyTotal,
    $official ? 'Official approved' : 'All'
);
