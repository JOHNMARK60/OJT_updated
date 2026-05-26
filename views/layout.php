<?php
require_once __DIR__ . '/../helpers/csrf_helper.php';
csrf_bootstrap();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'OJT Digital Logbook' ?></title>
    <!-- CSS Dependencies -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../assets/style.css">
    
    <!-- JS Dependencies -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    
<!-- SweetAlert Notifications -->
<?php if(isset($_SESSION['success'])): ?>
<script>
    Swal.fire({ title: "Success!", text: <?= json_encode($_SESSION['success'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, icon: "success", confirmButtonColor: "#198754" });
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if(isset($_SESSION['error'])): ?>
<script>
    Swal.fire({ title: "Error!", text: <?= json_encode($_SESSION['error'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, icon: "error", confirmButtonColor: "#dc3545" });
</script>
<?php unset($_SESSION['error']); endif; ?>

<!-- Navbar (Objective: Real-time Monitoring) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-book-half me-2"></i>OJT LOGBOOK
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">Dashboard</a>
                </li>
            </ul>
            <div class="dropdown">
                <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><h6 class="dropdown-header"><?= htmlspecialchars($_SESSION['role'] ?? 'User') ?></h6></li>
                    <li><a class="dropdown-item" href="account_settings.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="logout.php" class="px-3 py-1" data-layout-logout>
                            <?= csrf_field(); ?>
                            <button type="submit" class="dropdown-item text-danger rounded"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Main Dashboard Content -->
<div class="container mt-4 flex-grow-1">
    <?= $content ?>
</div>

<!-- Footer (System Record Integrity) -->
<footer class="text-center mt-auto text-white p-3 shadow-lg" style="background: #1a1a1a;">
    <small>&copy; <?= date('Y') ?> OJT Digital Log Book | Southern Leyte State University Trainees</small>
</footer>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-layout-logout]').forEach((form) => {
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
