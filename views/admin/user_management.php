<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/course_helper.php";

require_role('admin');
csrf_bootstrap();

$db = (new Database())->getConnection();
ensure_courses_table($db);
$courseOptions = course_options($db, true);
$courseLabels = course_labels_by_value($db);
$majorsByCourse = course_majors_grouped_by_value($db, true);
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? 'All';
$status = $_GET['status'] ?? 'All';

if (!in_array($role, ['All', 'student', 'admin'], true)) {
    $role = 'All';
}
if (!in_array($status, ['All', 'approved', 'pending', 'rejected', 'active', 'inactive'], true)) {
    $status = 'All';
}

$where = ["deleted_at IS NULL"];
$params = [];
if ($search !== '') {
    $where[] = "(name LIKE :search OR email LIKE :search OR student_id LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($role !== 'All') {
    $where[] = "role = :role";
    $params[':role'] = $role;
}
if ($status !== 'All') {
    $where[] = "COALESCE(status, 'active') = :status";
    $params[':status'] = $status;
}

$stmt = $db->prepare("SELECT id, name, email, role, status, course, student_id FROM users WHERE " . implode(' AND ', $where) . " ORDER BY id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$archived_count = (int)$db->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NOT NULL")->fetchColumn();

layout_head('User Management | OJT');
dashboard_shell_start('admin', 'users', 'User Management', 'Create, update, and soft-delete student or administrator accounts.', $_SESSION['name'] ?? 'Administrator');
?>

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[minmax(160px,180px)_minmax(160px,180px)_minmax(120px,150px)]">
    <input type="hidden" name="search" value="<?= h($search); ?>">
    <select name="role" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach (['All' => 'All Roles', 'student' => 'Students', 'admin' => 'Admins'] as $value => $label): ?>
            <option value="<?= h($value); ?>" <?= $role === $value ? 'selected' : ''; ?>><?= h($label); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach (['All' => 'All Statuses', 'approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected', 'active' => 'Active (Legacy)', 'inactive' => 'Inactive'] as $value => $label): ?>
            <option value="<?= h($value); ?>" <?= $status === $value ? 'selected' : ''; ?>><?= h($label); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white sm:col-span-2 lg:col-span-1"><?= icon_label('filter', 'Filter'); ?></button>
</form>

<section class="rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('users', 'h-5 w-5 text-green-600'); ?>Users</h2>
            <p class="text-sm text-slate-500"><?= count($users); ?> account<?= count($users) === 1 ? '' : 's'; ?> found.</p>
        </div>
        <div class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:auto-cols-max sm:grid-flow-col sm:grid-cols-none">
            <a href="pending_users.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-yellow-200 bg-yellow-50 px-4 py-2 text-sm font-semibold text-yellow-700"><?= icon_label('shield', 'Approvals'); ?></a>
            <a href="course_management.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700"><?= icon_label('graduation', 'Courses'); ?></a>
            <a href="archive_users.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700"><?= icon_label('history', 'Archive (' . $archived_count . ')'); ?></a>
            <button type="button" data-modal-target="createUserModal" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white"><?= icon_label('plus', 'Add User'); ?></button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[820px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4">Name</th>
                    <th class="px-6 py-4">Role</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Course / ID</th>
                    <th class="w-[170px] px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$users): ?>
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $row): ?>
                    <?php $isCurrentUser = (int)$row['id'] === (int)($_SESSION['user_id'] ?? 0); ?>
                    <tr>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-slate-800"><?= h($row['name']); ?></div>
                            <div class="text-xs text-slate-500"><?= h($row['email']); ?></div>
                        </td>
                        <td class="px-6 py-4"><?= h(ucfirst($row['role'])); ?></td>
                        <td class="px-6 py-4"><?= status_badge($row['status'] ?? 'active'); ?></td>
                        <td class="px-6 py-4">
                            <div class="text-slate-700"><?= h($courseLabels[$row['course']] ?? ($row['course'] ?: 'Not set')); ?></div>
                            <div class="text-xs text-slate-500"><?= h($row['student_id'] ?: 'No student ID'); ?></div>
                        </td>
                        <td class="w-[170px] px-6 py-4 align-top">
                            <div class="grid min-w-[8.5rem] grid-cols-2 gap-2">
                                <button type="button" data-modal-target="editUserModal-<?= (int)$row['id']; ?>" class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 ring-1 ring-green-100"><?= icon_label('edit', 'Edit', 'h-3.5 w-3.5'); ?></button>
                                <?php if ($isCurrentUser): ?>
                                    <button type="button" disabled class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400"><?= icon_label('trash', 'Delete', 'h-3.5 w-3.5'); ?></button>
                                <?php else: ?>
                                    <button type="button" data-modal-target="deleteUserModal-<?= (int)$row['id']; ?>" class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 ring-1 ring-red-100"><?= icon_label('trash', 'Delete', 'h-3.5 w-3.5'); ?></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div id="createUserModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('plus', 'h-5 w-5 text-green-600'); ?>Add User or Admin</h3>
                <p class="text-sm text-slate-500">Create a student or administrator account.</p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/user/create.php" enctype="multipart/form-data" class="grid gap-4 p-6 md:grid-cols-2" data-swal-confirm data-swal-title="Create account?" data-swal-text="This will add the user to the system." data-swal-icon="question" data-swal-confirm-text="Create account">
            <?= csrf_field(); ?>
            <input type="hidden" name="return_to" value="../../views/admin/user_management.php">
            <label class="text-sm font-semibold text-slate-700">Full Name
                <input type="text" name="name" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="Enter full name">
            </label>
            <label class="text-sm font-semibold text-slate-700">Email Address
                <input type="email" name="email" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="name@example.com">
            </label>
            <label class="text-sm font-semibold text-slate-700">Role
                <select name="role" id="createRoleSelect" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="student">Student</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Student ID
                <input type="text" name="student_id" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="Optional for admins">
            </label>
            <label class="text-sm font-semibold text-slate-700">Student ID Picture
                <input type="file" name="student_id_image" id="createStudentIdImage" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-green-700">
                <span class="mt-1 block text-xs font-medium text-slate-500">Required for student accounts. JPG or PNG only, up to 3MB.</span>
            </label>
            <label class="text-sm font-semibold text-slate-700">Contact Number
                <input type="text" name="contact" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="09171234567">
            </label>
            <label class="text-sm font-semibold text-slate-700">Gender
                <select name="gender" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="">Select gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Date of Birth
                <input type="date" name="dob" id="createDob" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
            </label>
            <label class="text-sm font-semibold text-slate-700">Age
                <input type="number" name="age" id="createAge" readonly class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none">
            </label>
            <label class="text-sm font-semibold text-slate-700">Course
                <select name="course" id="createCourseSelect" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="">Select course</option>
                    <?php foreach ($courseOptions as $course): ?>
                        <?php $value = course_option_value($course); ?>
                        <option value="<?= h($value); ?>"><?= h(course_display_label($course)); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Major / Specialization
                <select name="major" id="createMajorSelect" disabled class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500 disabled:bg-slate-50 disabled:text-slate-400">
                    <option value="">Select major</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Password
                <input type="password" name="password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="At least 8 characters">
            </label>
            <label class="text-sm font-semibold text-slate-700">Confirm Password
                <input type="password" name="confirm_password" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="Re-enter password">
            </label>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end md:col-span-2">
                <button type="button" data-modal-close class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('x', 'Cancel'); ?></button>
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('save', 'Create Account'); ?></button>
            </div>
        </form>
    </div>
</div>

<?php foreach ($users as $row): ?>
<div id="editUserModal-<?= (int)$row['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('edit', 'h-5 w-5 text-green-600'); ?>Edit User</h3>
                <p class="text-sm text-slate-500"><?= h($row['email']); ?></p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/admin/update_user.php" class="grid gap-4 p-6 md:grid-cols-2" data-swal-confirm data-swal-title="Save user changes?" data-swal-text="This will update the selected account details." data-swal-icon="question" data-swal-confirm-text="Save changes">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int)$row['id']; ?>">
            <input type="hidden" name="return_to" value="../../views/admin/user_management.php">
            <label class="text-sm font-semibold text-slate-700 md:col-span-2">Full Name
                <input type="text" name="name" required value="<?= h($row['name']); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
            </label>
            <label class="text-sm font-semibold text-slate-700 md:col-span-2">Email Address
                <input type="email" name="email" required value="<?= h($row['email']); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
            </label>
            <label class="text-sm font-semibold text-slate-700">Role
                <select name="role" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="student" <?= $row['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                    <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="approved" <?= ($row['status'] ?? 'active') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="pending" <?= ($row['status'] ?? 'active') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="rejected" <?= ($row['status'] ?? 'active') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="active" <?= ($row['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active (Legacy)</option>
                    <option value="inactive" <?= ($row['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </label>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end md:col-span-2">
                <button type="button" data-modal-close class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('x', 'Cancel'); ?></button>
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('save', 'Save Changes'); ?></button>
            </div>
        </form>
    </div>
</div>

<?php if ((int)$row['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
<div id="deleteUserModal-<?= (int)$row['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('trash', 'h-5 w-5 text-red-600'); ?>Delete User</h3>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/user/delete_user.php" class="p-6" data-swal-confirm data-swal-title="Delete this user?" data-swal-text="This is a soft delete. The account will move to Archive Users and can be restored later." data-swal-icon="warning" data-swal-confirm-text="Delete user" data-swal-confirm-color="#dc2626">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int)$row['id']; ?>">
            <p class="text-sm text-slate-600">Delete <span class="font-semibold text-slate-900"><?= h($row['name']); ?></span>? The account will be blocked from login and hidden from active user lists, but logs, timer sessions, files, and activities will remain untouched in Archive Users.</p>
            <label class="mt-4 block text-sm font-semibold text-slate-700">Delete Reason
                <textarea name="archive_reason" rows="3" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-red-500" placeholder="Optional reason for deleting"></textarea>
            </label>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('x', 'Cancel'); ?></button>
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('trash', 'Delete User'); ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>

<script>
document.querySelectorAll('[data-modal-target]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = document.getElementById(button.dataset.modalTarget);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    });
});

document.querySelectorAll('[data-modal-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = button.closest('.fixed');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});

document.querySelectorAll('.fixed[id$="Modal"], .fixed[id*="Modal-"]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.fixed.flex[id$="Modal"], .fixed.flex[id*="Modal-"]').forEach((modal) => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        });
    }
});

document.getElementById('createDob')?.addEventListener('change', (event) => {
    const birthDate = new Date(event.target.value);
    if (Number.isNaN(birthDate.getTime())) return;
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) age--;
    document.getElementById('createAge').value = age;
});

const createMajors = <?= json_encode($majorsByCourse, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

const createRoleSelect = document.getElementById('createRoleSelect');
const createCourseSelect = document.getElementById('createCourseSelect');
const createMajorSelect = document.getElementById('createMajorSelect');
const createStudentIdImage = document.getElementById('createStudentIdImage');

function populateCreateMajors() {
    if (!createCourseSelect || !createMajorSelect) return;

    const course = createCourseSelect.value;
    createMajorSelect.innerHTML = '<option value="">Select major</option>';
    createMajorSelect.disabled = true;
    createMajorSelect.required = false;

    if (createMajors[course]) {
        createMajorSelect.disabled = false;
        createMajorSelect.required = true;
        createMajors[course].forEach((major) => {
            const option = document.createElement('option');
            option.value = major;
            option.textContent = major;
            createMajorSelect.appendChild(option);
        });
    }
}

function syncCreateStudentFields() {
    if (!createRoleSelect || !createCourseSelect || !createMajorSelect) return;

    const isStudent = createRoleSelect.value === 'student';
    createCourseSelect.disabled = !isStudent;
    createCourseSelect.required = isStudent;
    if (createStudentIdImage) createStudentIdImage.required = isStudent;

    if (!isStudent) {
        createCourseSelect.value = '';
        if (createStudentIdImage) createStudentIdImage.value = '';
        createMajorSelect.innerHTML = '<option value="">Select major</option>';
        createMajorSelect.disabled = true;
        createMajorSelect.required = false;
        return;
    }

    populateCreateMajors();
}

createCourseSelect?.addEventListener('change', populateCreateMajors);
createRoleSelect?.addEventListener('change', syncCreateStudentFields);
syncCreateStudentFields();
</script>

<?php dashboard_shell_end(); ?>
