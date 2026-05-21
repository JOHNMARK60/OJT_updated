<?php
session_start();
require_once __DIR__ . '/../../config/network_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | OJT Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        .reset-card {
            background: white;
            padding: 32px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .form-label { font-weight: 700; font-size: 13px; color: #1e3a8a; }
        .btn-primary { background-color: #1e3a8a; border: none; padding: 12px; font-weight: 700; border-radius: 10px; }
        .btn-primary:hover { background-color: #3b82f6; }
        .form-control { border-radius: 10px; padding: 12px; font-size: 14px; }
        .back-link { font-size: 13px; color: #64748b; text-decoration: none; font-weight: 600; display: block; margin-top: 20px; }
        .back-link:hover { color: #1e3a8a; }
        .text-start { text-align: left; }
        .mb-4 { margin-bottom: 1.5rem; }
        .form-control { width: 100%; border: 1px solid #cbd5e1; box-sizing: border-box; }
        .w-100 { width: 100%; }
        @media (max-width: 480px) {
            .reset-card { padding: 24px 18px; border-radius: 16px; }
        }
    </style>
</head>
<body>

<div class="reset-card">
    <div style="font-size: 40px; margin-bottom: 10px;">🔒</div>
    <h3 class="fw-bold mb-1">Forgot Password?</h3>
    <p class="text-muted small mb-4">Enter your email address and we'll help you reset your password.</p>
    <?php if (!empty($_SESSION['reset_link'])): ?>
        <div style="background:#eff6ff;color:#1e3a8a;padding:12px;border-radius:10px;font-size:12px;margin-bottom:15px;word-break:break-all;">
            Local reset link: <a href="<?= htmlspecialchars($_SESSION['reset_link']) ?>"><?= htmlspecialchars($_SESSION['reset_link']) ?></a>
        </div>
        <?php unset($_SESSION['reset_link']); ?>
    <?php endif; ?>

    <!-- FORM START -->
    <form action="../../controllers/user/reset_request.php" method="POST">
        <div class="mb-4 text-start">
            <label class="form-label">Registered Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="e.g. name@example.com" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>

        <a href="login.php" class="back-link">← Back to Login</a>
    </form>
</div>

<!-- SWEETALERT PARA SA FEEDBACK -->
<script>
<?php if (isset($_SESSION['success'])): ?>
    Swal.fire({
        title: 'Email Sent!',
        text: <?= json_encode($_SESSION['success'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
        icon: 'success',
        confirmButtonColor: '#1e3a8a'
    });
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    Swal.fire({
        title: 'Error',
        text: <?= json_encode($_SESSION['error'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
        icon: 'error',
        confirmButtonColor: '#ef4444'
    });
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>
</script>

</body>
</html>
