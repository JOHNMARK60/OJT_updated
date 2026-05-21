<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/pdf_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

$db = (new Database())->getConnection();
$userId = (int)$_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');
$official = ($_GET['type'] ?? 'official') !== 'all';

$stmtUser = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmtUser->execute([':uid' => $userId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];

$dtr = build_dtr_month_rows($db, $userId, $month, $official);
$month = $dtr['month'];
$rows = $dtr['rows'];
$total = $dtr['total'];

$safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $user['name'] ?? 'student');
$filename = 'DTR_' . $safeName . '_' . $month . '.pdf';

dtr_pdf_download(
    $filename,
    $user,
    $dtr['label'],
    $rows,
    $total,
    $official ? 'Official approved' : 'All'
);
