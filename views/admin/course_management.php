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

$stmt = $db->query("SELECT c.*,
        (SELECT COUNT(*) FROM users u WHERE u.course = COALESCE(c.course_code, c.course_name) OR u.course = c.course_name) AS user_count
    FROM courses c
    ORDER BY c.status ASC, c.course_name ASC");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

layout_head('Course Management | OJT');
dashboard_shell_start('admin', 'courses', 'Course Management', 'Add, edit, deactivate, or delete registration course options.', $_SESSION['name'] ?? 'Administrator');
?>

<section class="rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('graduation', 'h-5 w-5 text-green-600'); ?>Courses</h2>
            <p class="text-sm text-slate-500"><?= count($courses); ?> course<?= count($courses) === 1 ? '' : 's'; ?> configured for registration.</p>
        </div>
        <button type="button" data-modal-target="addCourseModal" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white"><?= icon_label('plus', 'Add Course'); ?></button>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[780px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4">Course Name</th>
                    <th class="px-6 py-4">Course Code</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Users</th>
                    <th class="px-6 py-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$courses): ?>
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No courses found.</td></tr>
                <?php endif; ?>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td class="px-6 py-4 font-semibold text-slate-800"><?= h($course['course_name']); ?></td>
                        <td class="px-6 py-4 text-slate-600"><?= h($course['course_code'] ?: 'Not set'); ?></td>
                        <td class="px-6 py-4"><?= status_badge($course['status']); ?></td>
                        <td class="px-6 py-4 text-slate-600"><?= h($course['user_count']); ?></td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-modal-target="editCourseModal-<?= (int)$course['id']; ?>" class="rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 ring-1 ring-green-100"><?= icon_label('edit', 'Edit', 'h-3.5 w-3.5'); ?></button>
                                <form method="POST" action="../../controllers/admin/course_action.php" data-swal-confirm data-swal-title="<?= $course['status'] === 'active' ? 'Deactivate this course?' : 'Activate this course?'; ?>" data-swal-text="<?= $course['status'] === 'active' ? 'Inactive courses will no longer appear in registration.' : 'Active courses will appear in registration.'; ?>" data-swal-icon="question" data-swal-confirm-text="<?= $course['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$course['id']; ?>">
                                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700"><?= icon_label($course['status'] === 'active' ? 'x' : 'check', $course['status'] === 'active' ? 'Deactivate' : 'Activate', 'h-3.5 w-3.5'); ?></button>
                                </form>
                                <?php if ((int)$course['user_count'] === 0): ?>
                                    <form method="POST" action="../../controllers/admin/course_action.php" data-swal-confirm data-swal-title="Delete this course?" data-swal-text="This removes the course option because no users are assigned to it." data-swal-icon="warning" data-swal-confirm-text="Delete" data-swal-confirm-color="#dc2626">
                                        <?= csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$course['id']; ?>">
                                        <button class="rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 ring-1 ring-red-100"><?= icon_label('trash', 'Delete', 'h-3.5 w-3.5'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div id="addCourseModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('plus', 'h-5 w-5 text-green-600'); ?>Add Course</h3>
                <p class="text-sm text-slate-500">New active courses appear in student registration.</p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/admin/course_action.php" class="grid gap-4 p-6" data-swal-confirm data-swal-title="Add this course?" data-swal-text="This course will become available in registration." data-swal-icon="question" data-swal-confirm-text="Add Course">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="create">
            <label class="text-sm font-semibold text-slate-700">Course Name
                <input type="text" name="course_name" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="Course name">
            </label>
            <label class="text-sm font-semibold text-slate-700">Course Code
                <input type="text" name="course_code" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm uppercase outline-none focus:border-green-500" placeholder="Optional code">
            </label>
            <label class="text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </label>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700"><?= icon_label('x', 'Cancel'); ?></button>
                <button class="rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('save', 'Add Course'); ?></button>
            </div>
        </form>
    </div>
</div>

<?php foreach ($courses as $course): ?>
<div id="editCourseModal-<?= (int)$course['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('edit', 'h-5 w-5 text-green-600'); ?>Edit Course</h3>
                <p class="text-sm text-slate-500"><?= h(course_display_label($course)); ?></p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/admin/course_action.php" class="grid gap-4 p-6" data-swal-confirm data-swal-title="Save course changes?" data-swal-text="Registration options will use the updated course details." data-swal-icon="question" data-swal-confirm-text="Save Changes">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$course['id']; ?>">
            <label class="text-sm font-semibold text-slate-700">Course Name
                <input type="text" name="course_name" value="<?= h($course['course_name']); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
            </label>
            <label class="text-sm font-semibold text-slate-700">Course Code
                <input type="text" name="course_code" value="<?= h($course['course_code']); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm uppercase outline-none focus:border-green-500">
            </label>
            <label class="text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
                    <option value="active" <?= $course['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?= $course['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </label>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700"><?= icon_label('x', 'Cancel'); ?></button>
                <button class="rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('save', 'Save Changes'); ?></button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<script>
document.querySelectorAll('[data-modal-target]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = document.getElementById(button.dataset.modalTarget);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    });
});

document.querySelectorAll('[data-modal-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = button.closest('.fixed');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });
});

document.querySelectorAll('.fixed[id$="CourseModal"], .fixed[id*="CourseModal-"]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});
</script>

<?php dashboard_shell_end(); ?>
