<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/course_helper.php";
require_role('student');
csrf_bootstrap();

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmt->execute([':uid' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'name' => '',
    'email' => '',
    'profile_pic' => 'default.png',
    'student_id' => '',
    'contact' => '',
    'gender' => '',
    'dob' => '',
    'age' => '',
    'course' => '',
    'major' => '',
];

$courseOptions = course_options($db, true);
$courseLabels = course_labels_by_value($db);
$majorsByCourse = course_majors_grouped_by_value($db, true);
$currentCourse = (string)($user['course'] ?? '');
$currentMajor = (string)($user['major'] ?? '');
$courseOptionValues = array_map(fn($course) => course_option_value($course), $courseOptions);
$showLegacyCourse = $currentCourse !== '' && !in_array($currentCourse, $courseOptionValues, true);

layout_head('Account Settings | OJT');
dashboard_shell_start('student', 'settings', 'Account Settings', 'Manage your profile, photo, and password.', $user['name'] ?: ($_SESSION['name'] ?? 'Student'), $user['profile_pic'] ?? null);
?>

<section class="grid gap-6 xl:grid-cols-[320px_1fr]">
    <aside class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
        <div class="mx-auto grid h-40 w-40 place-items-center overflow-hidden rounded-2xl bg-green-100 text-green-700">
            <img src="<?= app_asset_profile($user['profile_pic'] ?: 'default.png'); ?>" alt="Profile" class="h-full w-full object-cover">
        </div>
        <h2 class="mt-4 text-center text-lg font-bold text-slate-900"><?= h($user['name']); ?></h2>
        <p class="text-center text-sm text-slate-500"><?= h($user['email']); ?></p>
        <a href="my_daily_logs.php" class="mt-5 flex w-full items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><?= icon_label('history', 'My Daily Logs'); ?></a>
        <form action="../../controllers/user/update_profile_pic.php" method="POST" enctype="multipart/form-data" class="mt-6 space-y-3" data-swal-confirm data-swal-title="Update profile picture?" data-swal-text="Your new profile photo will appear across your account." data-swal-icon="question" data-swal-confirm-text="Update picture">
            <label class="block text-sm font-semibold text-slate-700">Profile Picture
                <input type="file" name="profile_pic" required class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </label>
            <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('upload', 'Update Picture'); ?></button>
        </form>
    </aside>

    <div class="space-y-6">
        <form action="../../controllers/user/update_info.php" method="POST" class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm" data-swal-confirm data-swal-title="Save profile changes?" data-swal-text="This will update your account and DTR profile information." data-swal-icon="question" data-swal-confirm-text="Save changes">
            <?= csrf_field(); ?>
            <div class="mb-5">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('user', 'h-5 w-5 text-green-600'); ?>Personal Information</h2>
                <p class="text-sm text-slate-500">Keep your student profile accurate for DTR reporting.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700 md:col-span-2">Full Name
                    <input type="text" name="name" value="<?= h($user['name']); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700 md:col-span-2">Email Address
                    <input type="email" name="email" value="<?= h($user['email']); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Student ID
                    <input type="text" name="student_id" value="<?= h($user['student_id'] ?? ''); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Contact
                    <input type="text" name="contact" value="<?= h($user['contact'] ?? ''); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Gender
                    <select name="gender" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                        <option value="">Select gender</option>
                        <option value="Male" <?= ($user['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?= ($user['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Date of Birth
                    <input type="date" name="dob" id="dob" value="<?= h($user['dob'] ?? ''); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Age
                    <input type="number" name="age" id="age" value="<?= h($user['age'] ?? ''); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Course
                    <select name="course" id="courseSelect" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                        <option value="">Select course</option>
                        <?php if ($showLegacyCourse): ?>
                            <option value="<?= h($currentCourse); ?>" selected><?= h($currentCourse); ?> (Saved)</option>
                        <?php endif; ?>
                        <?php foreach ($courseOptions as $course): ?>
                            <?php $value = course_option_value($course); ?>
                            <option value="<?= h($value); ?>" <?= $currentCourse === $value ? 'selected' : ''; ?>><?= h(course_display_label($course)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Major
                    <select name="major" id="majorSelect" data-current-major="<?= h($currentMajor); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500 disabled:bg-slate-50 disabled:text-slate-400">
                        <option value="">Select major</option>
                        <?php if ($currentMajor !== ''): ?>
                            <option value="<?= h($currentMajor); ?>" selected><?= h($currentMajor); ?></option>
                        <?php endif; ?>
                    </select>
                </label>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="w-full rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('save', 'Save Changes'); ?></button>
            </div>
        </form>

        <form action="../../controllers/user/change_password.php" method="POST" class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm" data-swal-confirm data-swal-title="Update password?" data-swal-text="Use this new password the next time you sign in." data-swal-icon="warning" data-swal-confirm-text="Update password" data-swal-confirm-color="#0f172a">
            <?= csrf_field(); ?>
            <div class="mb-5">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('lock', 'h-5 w-5 text-green-600'); ?>Security & Password</h2>
                <p class="text-sm text-slate-500">Use at least 8 characters for your new password.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">New Password
                    <input type="password" name="new_password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Confirm New Password
                    <input type="password" name="confirm_password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                </label>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('key', 'Update Password'); ?></button>
            </div>
        </form>
    </div>
</section>

<script>
document.getElementById('dob')?.addEventListener('change', (event) => {
    const birthDate = new Date(event.target.value);
    if (Number.isNaN(birthDate.getTime())) return;
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) age--;
    document.getElementById('age').value = age;
});

const majorsByCourse = <?= json_encode($majorsByCourse, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
const courseSelect = document.getElementById('courseSelect');
const majorSelect = document.getElementById('majorSelect');

function populateProfileMajors() {
    if (!courseSelect || !majorSelect) return;

    const selectedMajor = majorSelect.dataset.currentMajor || '';
    const majors = majorsByCourse[courseSelect.value] || [];
    majorSelect.innerHTML = '<option value="">Select major</option>';
    majorSelect.disabled = majors.length === 0;
    majorSelect.required = majors.length > 0;

    majors.forEach((major) => {
        const option = document.createElement('option');
        option.value = major;
        option.textContent = major;
        option.selected = major === selectedMajor;
        majorSelect.appendChild(option);
    });

    if (selectedMajor && !majors.includes(selectedMajor)) {
        const option = document.createElement('option');
        option.value = selectedMajor;
        option.textContent = selectedMajor + ' (Saved)';
        option.selected = true;
        majorSelect.appendChild(option);
        majorSelect.disabled = false;
    }
}

courseSelect?.addEventListener('change', () => {
    if (majorSelect) majorSelect.dataset.currentMajor = '';
    populateProfileMajors();
});
populateProfileMajors();
</script>

<?php dashboard_shell_end(); ?>
