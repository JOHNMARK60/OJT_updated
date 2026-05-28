<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/dtr_helper.php";

header('Content-Type: application/json');

require_role('student');

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);
$today = db_current_date($db);
$date = $today;
$dateObject = DateTime::createFromFormat('!Y-m-d', (string)$date);
$dateErrors = DateTime::getLastErrors();
$hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

if (!$dateObject || $hasDateErrors) {
    $dateObject = DateTime::createFromFormat('!Y-m-d', $today) ?: new DateTime('today');
}

$log = dtr_today_attendance($db, $userId);
$dailyTargetMinutes = dtr_daily_target_minutes();
$minutes = dtr_log_rendered_minutes($log);
$displayMinutes = dtr_display_daily_minutes($minutes);
$difference = $minutes - $dailyTargetMinutes;

if ($difference > 0) {
    $statusLabel = dtr_format_minutes($difference) . ' overtime';
} elseif ($difference === 0) {
    $statusLabel = 'Target met';
} else {
    $statusLabel = dtr_format_minutes(abs($difference)) . ' remaining';
}

echo json_encode([
    'date' => $dateObject->format('Y-m-d'),
    'date_label' => $dateObject->format('M d, Y'),
    'minutes' => $minutes,
    'rendered_time' => dtr_format_minutes($displayMinutes),
    'actual_rendered_time' => dtr_format_minutes($minutes),
    'target_minutes' => $dailyTargetMinutes,
    'target_time' => dtr_format_minutes($dailyTargetMinutes),
    'status_label' => $statusLabel,
]);
?>
