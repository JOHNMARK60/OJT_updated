<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/pdf_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('admin');

$db = (new Database())->getConnection();
$studentId = $_GET['student_id'] ?? '';
$month = $_GET['month'] ?? date('Y-m');
$requestedType = $_GET['type'] ?? null;

if ($requestedType === null && isset($_GET['status'])) {
    $requestedType = $_GET['status'] === 'All' ? 'all' : 'official';
}

$official = $requestedType !== 'all';
$bounds = dtr_month_bounds($month);
$month = $bounds['month'];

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

$dtr = build_dtr_month_rows($db, $studentId, $month, $official);
$rows = $dtr['rows'];
$monthlyTotal = $dtr['total'];

$student['student_id'] = $student['student_id'] ?: $student['id'];
$safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $student['name'] ?? 'student');
$filename = 'DTR_' . $safeName . '_' . $month . '.pdf';

dtr_pdf_download(
    $filename,
    $student,
    $dtr['label'],
    $rows,
    $monthlyTotal,
    $official ? 'Official approved' : 'All'
);
