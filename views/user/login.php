<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
csrf_bootstrap();

$database = new Database();
$db = $database->getConnection();
ensure_default_admin($db);

$error = "";
$success = "";
$warning = "";

if (!empty($_SESSION['error'])) {
    $error = (string)$_SESSION['error'];
    unset($_SESSION['error']);
}

if (!empty($_SESSION['warning'])) {
    $warning = (string)$_SESSION['warning'];
    unset($_SESSION['warning']);
}

if (!empty($_SESSION['success'])) {
    $success = (string)$_SESSION['success'];
    unset($_SESSION['success']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        $error = "Invalid form token. Please try again.";
    } else {
        $email_input = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!empty($email_input) && !empty($password)) {
            $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email_input);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $accountStatus = strtolower((string)($user['status'] ?? 'active'));
                if (!empty($user['deleted_at']) || $accountStatus === 'archived') {
                    $error = account_status_block_message('archived');
                } elseif (!account_status_allows_login($accountStatus)) {
                    if (in_array($accountStatus, ['pending', 'rejected'], true)) {
                        $warning = account_status_block_message($accountStatus);
                    } else {
                        $error = account_status_block_message($accountStatus);
                    }
                } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'] ?? 'student';
                $_SESSION['login_started_at'] = time();
                if ($_SESSION['role'] === 'student') {
                    start_activity_session($db, $user['id']);
                }
                audit_log($db, $user['id'], 'login');

                if ($_SESSION['role'] === 'admin') {
                    header("Location: ../admin/admin_dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
                }
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Please fill in all fields.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | OJT Digital Log Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: Poppins, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#eef4fb] text-slate-950">
    <main class="min-h-screen">
        <section class="grid lg:min-h-[calc(100vh-5.75rem)] lg:grid-cols-2">
            <div class="relative hidden overflow-hidden bg-gradient-to-br from-emerald-800 via-emerald-600 to-emerald-950 px-6 py-10 text-white sm:px-10 lg:block lg:px-14 lg:py-16">
                <div class="absolute right-0 top-0 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute bottom-20 left-10 h-52 w-52 rounded-full bg-emerald-300/20 blur-3xl"></div>

                <div class="relative mx-auto flex h-full max-w-3xl flex-col justify-between gap-10">
                    <div>
                        <div class="mb-10 inline-flex items-center gap-3 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-emerald-50 backdrop-blur">
                            <?= ui_icon('book', 'h-5 w-5'); ?>
                            OJT Monitoring Portal
                        </div>
                        <h1 class="max-w-2xl text-4xl font-extrabold leading-tight tracking-normal text-white sm:text-5xl">OJT Digital Log Book</h1>
                        <p class="mt-7 max-w-2xl text-lg leading-8 text-emerald-50/95 sm:text-xl">
                            Track attendance, daily logs, and rendered hours in one place. Streamlining the internship experience for students and supervisors alike.
                        </p>

                        <div class="mt-10 grid gap-4">
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('clock', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">Digital Daily Time Record</span>
                            </div>
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('clipboard', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">OJT log monitoring</span>
                            </div>
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('shield', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">Admin approval and reporting</span>
                            </div>
                        </div>
                    </div>

                    <div class="hidden rounded-[1.75rem] border border-white/15 bg-white/10 p-5 shadow-2xl backdrop-blur md:block">
                        <div class="rounded-[1.35rem] bg-slate-950/70 p-5">
                            <div class="mb-5 flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-semibold text-emerald-200">Live DTR Overview</div>
                                    <div class="text-xs text-slate-300">Attendance and approvals</div>
                                </div>
                                <div class="rounded-full bg-emerald-400 px-3 py-1 text-xs font-bold text-emerald-950">Active</div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <div class="text-xs text-slate-300">Rendered</div>
                                    <div class="mt-2 text-2xl font-bold">428h</div>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <div class="text-xs text-slate-300">Approved</div>
                                    <div class="mt-2 text-2xl font-bold">52</div>
                                </div>
                                <div class="rounded-2xl bg-white/10 p-4">
                                    <div class="text-xs text-slate-300">Pending</div>
                                    <div class="mt-2 text-2xl font-bold">6</div>
                                </div>
                            </div>
                            <div class="mt-5 rounded-2xl bg-white/95 p-4 text-slate-900">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="font-bold">Weekly progress</div>
                                    <div class="text-xs font-semibold text-emerald-700">72%</div>
                                </div>
                                <div class="flex h-32 items-end gap-3">
                                    <?php foreach ([38, 70, 54, 88, 65, 42, 76] as $height): ?>
                                        <div class="flex-1 rounded-t-xl bg-emerald-500" style="height: <?= (int)$height; ?>%"></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-10 lg:min-h-0 lg:px-14 lg:py-12">
                <div class="w-full max-w-xl rounded-3xl border border-slate-200/80 bg-white/70 p-5 shadow-sm backdrop-blur sm:p-10">
                    <div class="mb-8">
                        <h2 class="text-3xl font-bold text-slate-950">Welcome back</h2>
                        <p class="mt-2 text-slate-600">Sign in to continue to your OJT dashboard</p>
                    </div>

                    <form method="POST" action="" class="space-y-5">
                        <?= csrf_field(); ?>
                        <label class="block text-sm font-semibold text-slate-800">Email Address
                            <span class="mt-2 flex items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-500 transition focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20">
                                <?= ui_icon('mail', 'h-5 w-5 shrink-0'); ?>
                                <input type="email" name="email" value="<?= h($_POST['email'] ?? ''); ?>" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="name@company.com" required>
                            </span>
                        </label>

                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <label for="passwordInput" class="text-sm font-semibold text-slate-800">Password</label>
                                <a href="forgot_password.php" class="text-sm font-semibold text-emerald-700 hover:text-emerald-900">Forgot password?</a>
                            </div>
                            <div class="mt-2 flex items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-500 transition focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20">
                                <?= ui_icon('lock', 'h-5 w-5 shrink-0'); ?>
                                <input id="passwordInput" type="password" name="password" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="Password" required>
                                <button type="button" id="togglePassword" class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Show password">
                                    <?= ui_icon('eye', 'h-5 w-5'); ?>
                                </button>
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-3 text-sm text-slate-700">
                            <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                            Remember me
                        </label>

                        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-5 py-3.5 text-center font-bold text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">Sign In</button>
                    </form>

                    <p class="mt-6 text-center text-sm text-slate-700">
                        Don't have an account?
                        <a href="create.php" class="font-bold text-emerald-700 hover:text-emerald-900">Register here</a>
                    </p>
                </div>
            </div>
        </section>

        <footer class="border-t border-slate-200 bg-white/70 px-6 py-6 text-sm text-slate-700 sm:px-10 lg:px-14">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>&copy; 2025 OJT Digital Log Book. All rights reserved.</div>
                <div class="flex flex-wrap gap-x-6 gap-y-2">
                    <a href="#" class="hover:text-emerald-800">Privacy Policy</a>
                    <a href="#" class="hover:text-emerald-800">Terms of Service</a>
                    <a href="#" class="hover:text-emerald-800">Help Center</a>
                </div>
            </div>
        </footer>
    </main>

    <?= sweetalert_messages_script(array_values(array_filter([
        $success !== '' ? ['success', $success] : null,
        $warning !== '' ? ['warning', $warning] : null,
        $error !== '' ? ['error', $error] : null,
    ]))); ?>

    <script>
    const passwordInput = document.getElementById('passwordInput');
    const togglePassword = document.getElementById('togglePassword');
    togglePassword?.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        togglePassword.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        togglePassword.innerHTML = isPassword
            ? `<?= ui_icon('eye_off', 'h-5 w-5'); ?>`
            : `<?= ui_icon('eye', 'h-5 w-5'); ?>`;
    });
    </script>
</body>
</html>
