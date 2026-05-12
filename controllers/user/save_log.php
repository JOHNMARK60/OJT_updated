<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/notification_helper.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $_SESSION['error'] = "Invalid form token.";
        header("Location: ../../views/user/add_log.php");
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();

    $user_id = $_SESSION['user_id'];

    $log_date = $_POST['log_date'];
    $activity = $_POST['task_done'];
    $hours = $_POST['hours_rendered'];

    try {

        // SAVE DAILY LOG
        $query = "INSERT INTO daily_logs 
                    (user_id, log_date, task_done, hours_rendered, status)
                  VALUES
                    (:uid, :ldate, :task, :hrs, 'Pending')";

        $stmt = $db->prepare($query);

        $stmt->bindParam(':uid', $user_id);
        $stmt->bindParam(':ldate', $log_date);
        $stmt->bindParam(':task', $activity);
        $stmt->bindParam(':hrs', $hours);

        if ($stmt->execute()) {
            audit_log($db, $user_id, 'add_log', 'Submitted log for ' . $log_date);
            $studentName = $_SESSION['name'] ?? 'A student';
            notification_create_for_admins(
                $db,
                'student_log_submitted',
                'New student log submitted',
                $studentName . ' submitted a daily log for ' . $log_date . '.',
                '../../views/admin/pending_logs.php'
            );

            $_SESSION['success'] = "Activity log saved successfully!";

        } else {

            $_SESSION['error'] = "Failed to save activity log.";

        }

    } catch (PDOException $e) {

        $_SESSION['error'] = "Database Error: " . $e->getMessage();

    }

    // REDIRECT BACK
    header("Location: ../../views/user/add_log.php");
    exit();
}
?>
