<?php
session_start();
require_once __DIR__ . '/../../config/network_guard.php';
require_once __DIR__ . '/../../helpers/csrf_helper.php';
csrf_bootstrap();
if (!isset($_SESSION['userID'])) {
    header("Location: ../user/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>OJT Dashboard | Student</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      background: #f8f9fa;
    }
    .sidebar {
      height: 100vh;
      background: #343a40;
      color: #fff;
      padding-top: 20px;
    }
    .sidebar a {
      color: #fff;
      text-decoration: none;
      display: block;
      padding: 10px 20px;
      border-radius: 6px;
    }
    .sidebar a:hover {
      background: #495057;
    }
    .content {
      padding: 20px;
    }
    @media (max-width: 767.98px) {
      .sidebar {
        height: auto;
        min-height: auto;
      }
      .content {
        padding: 16px;
      }
    }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-md-3 col-lg-2 sidebar">
      <h4 class="text-center mb-4">OJT Dashboard</h4>
      <a href="index.php">📊 Dashboard</a>
      <a href="submit_log.php">📝 Submit Log</a>
      <a href="log_history.php">📄 Log History</a>
      <a href="profile.php">👤 Profile</a>
      <div class="dropdown px-3 mt-3">
        <button class="btn btn-outline-light btn-sm dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?>
        </button>
        <ul class="dropdown-menu shadow-sm">
          <li><a class="dropdown-item" href="profile.php">Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="POST" action="../user/logout.php" class="px-3 py-1" data-legacy-logout>
              <?= csrf_field(); ?>
              <button type="submit" class="dropdown-item text-danger rounded">Logout</button>
            </form>
          </li>
        </ul>
      </div>
    </div>

    <!-- Content -->
    <div class="col-md-9 col-lg-10 content">
      <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> 👋</h2>
      <p>Student ID: <?php echo htmlspecialchars($_SESSION['student_id']); ?></p>
      <p>Training Company: <?php echo htmlspecialchars($_SESSION['company']); ?></p>

      <hr>
      <h4>Quick Stats</h4>
      <div class="row">
        <div class="col-md-4">
          <div class="card shadow-sm p-3 mb-3">
            <h5>Total Logs Submitted</h5>
            <p>0</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card shadow-sm p-3 mb-3">
            <h5>Pending Approvals</h5>
            <p>0</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card shadow-sm p-3 mb-3">
            <h5>Completed Logs</h5>
            <p>0</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-legacy-logout]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!window.Swal) {
      form.submit();
      return;
    }
    Swal.fire({
      title: 'Are you sure you want to sign out?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Sign out',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#dc3545',
      cancelButtonColor: '#6c757d',
      reverseButtons: true
    }).then((result) => {
      if (result.isConfirmed) form.submit();
    });
  });
});
</script>
</body>
</html>
