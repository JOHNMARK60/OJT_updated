<?php
session_start();
require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf_helper.php';
require_once __DIR__ . '/../../helpers/ui_helper.php';
require_once __DIR__ . '/../../helpers/course_helper.php';
csrf_bootstrap();

$isAdminCreator = ($_SESSION['role'] ?? '') === 'admin';
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
$oldInput = $_SESSION['old_input'] ?? [];
$formErrors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['old_input'], $_SESSION['form_errors']);

$courseOptions = [];
try {
    $db = (new Database())->getConnection();
    $courseOptions = course_options($db, true);
} catch (Throwable $e) {
    $courseOptions = course_defaults();
}

$fieldValue = fn($field, $default = '') => h($oldInput[$field] ?? $default);
$fieldError = fn($field) => !empty($formErrors[$field])
    ? '<span class="mt-1 block text-xs font-semibold text-red-600">' . h($formErrors[$field]) . '</span>'
    : '';
$fieldShellClass = fn($field) => !empty($formErrors[$field])
    ? 'border-red-400 text-red-600 focus-within:border-red-500 focus-within:ring-red-500/20'
    : 'border-slate-300 text-slate-500 focus-within:border-emerald-500 focus-within:ring-emerald-500/20';
$fieldInputClass = fn($field) => !empty($formErrors[$field])
    ? 'border-red-400 focus:border-red-500 focus:ring-2 focus:ring-red-500/20'
    : 'border-slate-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isAdminCreator ? 'Create User Account' : 'Student Registration'; ?> | OJT Digital Log Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: Poppins, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#eef4fb] text-slate-950">
    <main class="min-h-screen">
        <section class="grid lg:min-h-[calc(100vh-5.75rem)] lg:grid-cols-[0.95fr_1.05fr]">
            <div class="relative hidden overflow-hidden bg-gradient-to-br from-emerald-800 via-emerald-600 to-emerald-950 px-6 py-10 text-white sm:px-10 lg:block lg:px-14 lg:py-16">
                <div class="absolute right-0 top-0 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute bottom-20 left-10 h-52 w-52 rounded-full bg-emerald-300/20 blur-3xl"></div>

                <div class="relative mx-auto flex h-full max-w-3xl flex-col justify-between gap-10">
                    <div>
                        <div class="mb-10 inline-flex items-center gap-3 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-emerald-50 backdrop-blur">
                            <?= ui_icon('graduation', 'h-5 w-5'); ?>
                            <?= $isAdminCreator ? 'Admin Account Setup' : 'Student Onboarding'; ?>
                        </div>
                        <h1 class="max-w-2xl text-4xl font-extrabold leading-tight tracking-normal text-white sm:text-5xl">
                            <?= $isAdminCreator ? 'Create a new OJT account' : 'Start your OJT Digital Log Book'; ?>
                        </h1>
                        <p class="mt-7 max-w-2xl text-lg leading-8 text-emerald-50/95 sm:text-xl">
                            <?= $isAdminCreator
                                ? 'Add students or administrators and keep the monitoring workflow organized from day one.'
                                : 'Create your account to track attendance, submit daily logs, and build a clean DTR record for your internship.'; ?>
                        </p>

                        <div class="mt-10 grid gap-4">
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('id', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">Verified student profile</span>
                            </div>
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('clipboard', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">Daily log submission</span>
                            </div>
                            <div class="flex items-center gap-4 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-300 text-emerald-950"><?= ui_icon('shield', 'h-6 w-6'); ?></span>
                                <span class="text-lg font-semibold">Admin approval and DTR reporting</span>
                            </div>
                        </div>
                    </div>

                    <div class="hidden rounded-[1.75rem] border border-white/15 bg-white/10 p-5 shadow-2xl backdrop-blur md:block">
                        <div class="rounded-[1.35rem] bg-white/95 p-5 text-slate-900">
                            <div class="mb-5 flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-bold text-slate-900">Registration Checklist</div>
                                    <div class="text-xs text-slate-500">Profile, course, and security details</div>
                                </div>
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Secure</span>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-600 text-white"><?= ui_icon('check', 'h-5 w-5'); ?></span>
                                    <div>
                                        <div class="text-sm font-bold">Personal identity</div>
                                        <div class="text-xs text-slate-500">Name, contact, birth date</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-600 text-white"><?= ui_icon('graduation', 'h-5 w-5'); ?></span>
                                    <div>
                                        <div class="text-sm font-bold">Academic details</div>
                                        <div class="text-xs text-slate-500">Course and specialization</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-600 text-white"><?= ui_icon('lock', 'h-5 w-5'); ?></span>
                                    <div>
                                        <div class="text-sm font-bold">Account security</div>
                                        <div class="text-xs text-slate-500">Password protected access</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-center px-4 py-8 sm:px-10 lg:px-14 lg:py-12">
                <div class="w-full max-w-4xl rounded-3xl border border-slate-200/80 bg-white/70 p-5 shadow-sm backdrop-blur sm:p-10">
                    <div class="mb-8">
                        <h2 class="text-3xl font-bold text-slate-950"><?= $isAdminCreator ? 'Create user account' : 'Create your account'; ?></h2>
                        <p class="mt-2 text-slate-600"><?= $isAdminCreator ? 'Add a student or administrator account' : 'Register to start logging OJT activities'; ?></p>
                    </div>

                    <form method="POST" action="../../controllers/user/create.php" enctype="multipart/form-data" class="space-y-5" data-swal-confirm data-swal-title="<?= $isAdminCreator ? 'Create account?' : 'Register account?'; ?>" data-swal-text="<?= $isAdminCreator ? 'This will add a new account to the system.' : 'Your account will be submitted for admin approval.'; ?>" data-swal-icon="question" data-swal-confirm-text="<?= $isAdminCreator ? 'Create account' : 'Register'; ?>">
                        <?= csrf_field(); ?>
                        <?php if ($isAdminCreator): ?>
                            <input type="hidden" name="return_to" value="../../views/admin/user_management.php">
                        <?php endif; ?>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="block text-sm font-semibold text-slate-800">Full Name
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('name'); ?>">
                                    <?= ui_icon('user', 'h-5 w-5 shrink-0'); ?>
                                    <input type="text" name="name" value="<?= $fieldValue('name'); ?>" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="Enter your full name" required>
                                </span>
                                <?= $fieldError('name'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Email Address
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('email'); ?>">
                                    <?= ui_icon('mail', 'h-5 w-5 shrink-0'); ?>
                                    <input type="email" name="email" value="<?= $fieldValue('email'); ?>" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="student@example.com" required>
                                </span>
                                <?= $fieldError('email'); ?>
                            </label>

                            <?php if ($isAdminCreator): ?>
                                <label class="block text-sm font-semibold text-slate-800 md:col-span-2">Role
                                    <select name="role" class="mt-2 w-full rounded-xl border bg-white px-4 py-3 text-slate-900 outline-none transition <?= $fieldInputClass('role'); ?>" required>
                                        <option value="student" <?= ($oldInput['role'] ?? 'student') === 'student' ? 'selected' : ''; ?>>Student</option>
                                        <option value="admin" <?= ($oldInput['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <?= $fieldError('role'); ?>
                                </label>
                            <?php endif; ?>

                            <label class="block text-sm font-semibold text-slate-800">Student ID
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('student_id'); ?>">
                                    <?= ui_icon('id', 'h-5 w-5 shrink-0'); ?>
                                    <input type="text" name="student_id" value="<?= $fieldValue('student_id'); ?>" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="STU2024001" required>
                                </span>
                                <?= $fieldError('student_id'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Student ID Picture
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('student_id_image'); ?>">
                                    <?= ui_icon('upload', 'h-5 w-5 shrink-0'); ?>
                                    <input type="file" name="student_id_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="w-full min-w-0 bg-transparent text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-emerald-700" required>
                                </span>
                                <span class="mt-1 block text-xs font-medium text-slate-500">JPG or PNG only, up to 3MB.</span>
                                <?= $fieldError('student_id_image'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Contact Number
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('contact'); ?>">
                                    <?= ui_icon('phone', 'h-5 w-5 shrink-0'); ?>
                                    <input type="text" name="contact" value="<?= $fieldValue('contact'); ?>" class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="09171234567" required>
                                </span>
                                <?= $fieldError('contact'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Gender
                                <select name="gender" class="mt-2 w-full rounded-xl border bg-white px-4 py-3 text-slate-900 outline-none transition <?= $fieldInputClass('gender'); ?>" required>
                                    <option value="">Select gender</option>
                                    <option value="Male" <?= ($oldInput['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?= ($oldInput['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                                <?= $fieldError('gender'); ?>
                            </label>

                            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_120px] md:col-span-2">
                                <label class="block min-w-0 text-sm font-semibold text-slate-800">Date of Birth
                                    <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('dob'); ?>">
                                        <?= ui_icon('calendar', 'h-5 w-5 shrink-0'); ?>
                                        <input type="date" name="dob" id="dob" value="<?= $fieldValue('dob'); ?>" class="w-full min-w-0 bg-transparent text-slate-900 outline-none" required>
                                    </span>
                                    <?= $fieldError('dob'); ?>
                                </label>
                                <label class="block min-w-0 text-sm font-semibold text-slate-800">Age
                                    <input type="number" name="age" id="age" value="<?= $fieldValue('age'); ?>" class="mt-2 w-full min-w-0 rounded-xl border bg-slate-50 px-4 py-3 text-slate-900 outline-none <?= $fieldInputClass('age'); ?>" placeholder="Age" readonly>
                                    <?= $fieldError('age'); ?>
                                </label>
                            </div>

                            <label class="block text-sm font-semibold text-slate-800">Course
                                <select name="course" id="courseSelect" class="mt-2 w-full rounded-xl border bg-white px-4 py-3 text-slate-900 outline-none transition <?= $fieldInputClass('course'); ?>" required>
                                    <option value="">Select course</option>
                                    <?php foreach ($courseOptions as $course): ?>
                                        <?php $value = course_option_value($course); ?>
                                        <option value="<?= h($value); ?>" <?= ($oldInput['course'] ?? '') === $value ? 'selected' : ''; ?>><?= h(course_display_label($course)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= $fieldError('course'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Major / Specialization
                                <select name="major" id="majorSelect" class="mt-2 w-full rounded-xl border bg-white px-4 py-3 text-slate-900 outline-none transition disabled:bg-slate-50 disabled:text-slate-400 <?= $fieldInputClass('major'); ?>" disabled>
                                    <option value="">Select major</option>
                                </select>
                                <?= $fieldError('major'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Password
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('password'); ?>">
                                    <?= ui_icon('lock', 'h-5 w-5 shrink-0'); ?>
                                    <input type="password" name="password" data-password-field class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="Create a password" required>
                                    <button type="button" data-password-toggle class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Show password">
                                        <?= ui_icon('eye', 'h-5 w-5'); ?>
                                    </button>
                                </span>
                                <?= $fieldError('password'); ?>
                            </label>

                            <label class="block text-sm font-semibold text-slate-800">Confirm Password
                                <span class="mt-2 flex items-center gap-3 rounded-xl border bg-white px-4 py-3 transition focus-within:ring-2 <?= $fieldShellClass('confirm_password'); ?>">
                                    <?= ui_icon('lock', 'h-5 w-5 shrink-0'); ?>
                                    <input type="password" name="confirm_password" data-password-field class="w-full bg-transparent text-slate-900 outline-none placeholder:text-slate-400" placeholder="Re-enter password" required>
                                    <button type="button" data-password-toggle class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Show password">
                                        <?= ui_icon('eye', 'h-5 w-5'); ?>
                                    </button>
                                </span>
                                <?= $fieldError('confirm_password'); ?>
                            </label>
                        </div>

                        <label class="flex items-start gap-3 text-sm text-slate-700">
                            <input type="checkbox" id="terms" class="mt-1 h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" required>
                            <span>I agree to the <a href="#" class="font-semibold text-emerald-700 hover:text-emerald-900">User Agreement</a> and <a href="#" class="font-semibold text-emerald-700 hover:text-emerald-900">Privacy Policy</a>.</span>
                        </label>

                        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-5 py-3.5 text-center font-bold text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            <?= $isAdminCreator ? 'Create Account' : 'Register Account'; ?>
                        </button>

                        <p class="text-center text-sm text-slate-700">
                            Already have an account?
                            <a href="login.php" class="font-bold text-emerald-700 hover:text-emerald-900">Sign in here</a>
                        </p>
                    </form>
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
        $error !== '' ? ['error', $error] : null,
    ]))); ?>

    <script>
    const majors = {
        IT: ['MAJOR IN NETWORKING', 'MAJOR IN PROGRAMMING'],
        ENGINEERING: ['CIVIL ENGINEERING', 'COMPUTER ENGINEERING', 'MECHANICAL ENGINEERING', 'ELECTRICAL ENGINEERING'],
        BIT: ['HVACR', 'ELECTRONICS', 'DRAFTING', 'FOODTECH', 'FOOD PREP'],
        FHTM: ['HOTEL MANAGEMENT', 'TOURISM'],
        EDUC: ['BETLED', 'BEED']
    };

    const courseSelect = document.getElementById('courseSelect');
    const majorSelect = document.getElementById('majorSelect');
    const selectedMajor = <?= json_encode($oldInput['major'] ?? ''); ?>;

    function populateMajors() {
        const course = courseSelect.value;
        majorSelect.innerHTML = '<option value="">Select major</option>';
        majorSelect.disabled = true;
        majorSelect.required = false;

        if (majors[course]) {
            majorSelect.disabled = false;
            majorSelect.required = true;
            majors[course].forEach((major) => {
                const option = document.createElement('option');
                option.value = major;
                option.textContent = major;
                option.selected = major === selectedMajor;
                majorSelect.appendChild(option);
            });
        }
    }

    courseSelect?.addEventListener('change', populateMajors);
    if (courseSelect?.value) populateMajors();

    function updateAgeFromDob() {
        const dob = document.getElementById('dob');
        const ageInput = document.getElementById('age');
        if (!dob || !ageInput) return;

        const birthDate = new Date(dob.value);
        ageInput.value = '';
        if (Number.isNaN(birthDate.getTime())) return;
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) age--;
        if (age >= 0) ageInput.value = age;
    }

    document.getElementById('dob')?.addEventListener('change', updateAgeFromDob);
    updateAgeFromDob();

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const field = button.parentElement.querySelector('[data-password-field]');
            if (!field) return;
            const show = field.type === 'password';
            field.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
    </script>
    <?= sweetalert_confirm_script(); ?>
</body>
</html>
