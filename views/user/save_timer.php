<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

// The database session is the timer source of truth; posted seconds are advisory only.
if (isset($_SESSION['user_id'])) {
    
    $database = new Database();
    $db = $database->getConnection();

    $event = $_POST['event'] ?? '';
    if (!in_array($event, ['', 'auto_pause', 'resume', 'auto_logout'], true)) {
        $event = '';
    }

    $snapshot = sync_activity_session_timer($db, (int)$_SESSION['user_id'], $event);

    if ($event !== '') {
        audit_log($db, $_SESSION['user_id'], $event);
    }

    header('Content-Type: application/json');
    echo json_encode([
        'ok' => true,
        'timer' => $snapshot,
        'server_time' => (int)($snapshot['server_epoch'] ?? db_current_epoch($db)),
    ]);
}
?>
