<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";

// 1. Siguroha nga naay naka-login ug naay gipadala nga segundos
if (isset($_SESSION['user_id']) && isset($_POST['seconds'])) {
    
    $database = new Database();
    $db = $database->getConnection();
    
    // 2. I-update ang rendered_seconds sa tiggamit
    $query = "UPDATE users SET rendered_seconds = :sec WHERE id = :uid";
    $stmt = $db->prepare($query);
    
    $stmt->execute([
        ':sec' => (int)$_POST['seconds'],
        ':uid' => $_SESSION['user_id']
    ]);

    if (!empty($_POST['event']) && in_array($_POST['event'], ['auto_pause', 'resume', 'auto_logout'], true)) {
        audit_log($db, $_SESSION['user_id'], $_POST['event']);
        if (!empty($_SESSION['activity_session_id'])) {
            if ($_POST['event'] === 'auto_pause') {
                $db->prepare("UPDATE activity_sessions SET pause_time = NOW(), status = 'paused' WHERE id = :id")->execute([':id' => $_SESSION['activity_session_id']]);
            } elseif ($_POST['event'] === 'resume') {
                $db->prepare("UPDATE activity_sessions SET resume_time = NOW(), status = 'active' WHERE id = :id")->execute([':id' => $_SESSION['activity_session_id']]);
            } elseif ($_POST['event'] === 'auto_logout') {
                close_activity_session($db, 'auto_logout');
            }
        }
    }
}
?>
