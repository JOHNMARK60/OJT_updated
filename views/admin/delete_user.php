<?php
session_start();
require_once "../../config/database.php";

// 1. Siguroha nga Admin ang nag-delete
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../user/login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// 2. Kuhaa ang ID gikan sa URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 3. I-execute ang Delete Query
    $query = "DELETE FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        // Success: Balik sa dashboard nga naay message
        header("Location: admin_dashboard.php?msg=User Deleted Successfully");
    } else {
        // Error handling
        echo "Error deleting record.";
    }
} else {
    // Kung walay ID, balik sa dashboard
    header("Location: admin_dashboard.php");
}
exit();
?>
