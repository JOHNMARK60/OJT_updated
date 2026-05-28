<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

$db = (new Database())->getConnection();
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');
    echo json_encode(dtr_attendance_api_payload($db, $userId));
    exit();
}

$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
    || ($_POST['format'] ?? '') === 'json';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    $result = ['ok' => false, 'message' => 'Invalid form token. Please try again.'];
    if ($wantsJson) {
        http_response_code(419);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }

    $_SESSION['error'] = $result['message'];
    header("Location: ../../views/user/dashboard.php");
    exit();
}

$action = $_POST['action'] ?? '';

if (in_array($action, ['morning_in', 'morning_out', 'afternoon_in', 'afternoon_out'], true)) {
    $result = dtr_record_attendance_action($db, $userId, $action);
    audit_log(
        $db,
        $userId,
        $result['ok'] ? 'attendance_' . $action : 'attendance_' . $action . '_blocked',
        $result['message']
    );
} elseif ($action === 'time_in') {
    $result = dtr_attendance_time_in($db, $userId);
    audit_log($db, $userId, $result['ok'] ? 'attendance_time_in' : 'attendance_time_in_blocked', $result['message']);
} elseif ($action === 'time_out') {
    $result = dtr_attendance_time_out($db, $userId);
    audit_log($db, $userId, $result['ok'] ? 'attendance_time_out' : 'attendance_time_out_blocked', $result['message']);
} else {
    $result = ['ok' => false, 'message' => 'Invalid attendance action.'];
}

if ($wantsJson) {
    header('Content-Type: application/json');
    echo json_encode($result + ['attendance' => dtr_attendance_api_payload($db, $userId)]);
    exit();
}

if ($result['ok']) {
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header("Location: ../../views/user/dashboard.php");
exit();
