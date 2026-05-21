<?php
session_start();
require_once __DIR__ . '/../../config/network_guard.php';
require_once __DIR__ . '/../../helpers/ui_helper.php';
$token = $_GET['token'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | OJT Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-6" style="font-family:Poppins,sans-serif;">
    <form action="../../controllers/user/reset_submit.php" method="POST" class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm border border-slate-100" data-swal-confirm data-swal-title="Reset password?" data-swal-text="You will use this new password on your next login." data-swal-icon="warning" data-swal-confirm-text="Update password" data-swal-confirm-color="#0f172a">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <h1 class="text-2xl font-bold text-slate-900">Reset password</h1>
        <p class="mt-1 text-sm text-slate-500">Choose a new password for your account.</p>
        <label class="mt-6 block text-sm font-medium text-slate-700">New password</label>
        <input type="password" name="password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500">
        <label class="mt-4 block text-sm font-medium text-slate-700">Confirm password</label>
        <input type="password" name="confirm_password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500">
        <button class="mt-6 w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white">Update password</button>
        <a href="login.php" class="mt-4 block text-center text-sm font-medium text-slate-500">Back to login</a>
    </form>
    <?= sweetalert_messages_script(array_values(array_filter([
        $error !== '' ? ['error', $error] : null,
    ]))); ?>
    <?= sweetalert_confirm_script(); ?>
</body>
</html>
