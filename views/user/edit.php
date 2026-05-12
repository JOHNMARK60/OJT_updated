<?php
session_start();
// Siguroha nga ang path sa imong config husto
require_once "../../config/database.php";
require_once "../../classes/user.php"; 

$database = new Database();
$db = $database->getConnection();

// 1. Kuhaon ang ID gikan sa URL
$id = isset($_GET['id']) ? $_GET['id'] : die('ERROR: Missing ID.');

// 2. I-fetch ang karaan nga data sa Trainee para naay sulod ang form
$userObj = new User($db);
$query = "SELECT * FROM users WHERE id = :id LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$trainee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$trainee) {
    die("Error: Trainee record not found.");
}

$title = "Edit Trainee | OJTrack";
ob_start(); 
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Professional Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4 text-dark">
                    <i class="bi bi-person-gear me-2 text-primary"></i>Update Trainee Information
                </h5>
                
                <form action="../../controllers/users/update.php" method="POST">
                    <!-- Hidden ID is REQUIRED for the update query to work -->
                    <input type="hidden" name="id" value="<?php echo $trainee['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Full Name</label>
                        <input type="text" name="name" class="form-control shadow-sm" 
                               value="<?php echo htmlspecialchars($trainee['name']); ?>" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-secondary">Email Address</label>
                        <input type="email" name="email" class="form-control shadow-sm" 
                               value="<?php echo htmlspecialchars($trainee['email']); ?>" required>
                    </div>

                    <div class="d-flex gap-2 pt-2">
                        <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                        <a href="../admin/admin_dashboard.php" class="btn btn-outline-secondary px-4">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
/** 
 * Based on your VS Code sidebar, layout.php is in the 'views' folder.
 * admin_dashboard.php is in 'views/admin/'.
 * user/edit.php is in 'views/user/'.
 */
include_once '../layout.php'; 
?>
