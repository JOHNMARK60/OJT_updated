<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

header('Content-Type: application/json');

require_role('student');

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);
$today = db_current_date($db);
$date = $_GET['date'] ?? $today;
$dateObject = DateTime::createFromFormat('!Y-m-d', (string)$date);
$dateErrors = DateTime::getLastErrors();
$hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

if (!$dateObject || $hasDateErrors) {
    $dateObject = DateTime::createFromFormat('!Y-m-d', $today) ?: new DateTime('today');
}

sync_activity_session_timer($db, $userId);

$dailyTargetHours = 8.0;
$seconds = activity_session_seconds_for_date($db, $userId, $dateObject->format('Y-m-d'));
$hours = round($seconds / 3600, 2);
$difference = round($hours - $dailyTargetHours, 2);

if ($difference > 0) {
    $statusLabel = number_format($difference, 2) . 'h overtime';
} elseif ($difference === 0.0) {
    $statusLabel = 'Target met';
} else {
    $statusLabel = number_format(abs($difference), 2) . 'h remaining';
}

echo json_encode([
    'date' => $dateObject->format('Y-m-d'),
    'date_label' => $dateObject->format('M d, Y'),
    'hours' => number_format($hours, 2, '.', ''),
    'target_hours' => number_format($dailyTargetHours, 2, '.', ''),
    'status_label' => $statusLabel,
]);
?>
