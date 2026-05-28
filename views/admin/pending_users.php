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

$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'rejected', 'All'], true)) {
    $status = 'pending';
}

$where = ["role = 'student'", "deleted_at IS NULL"];
$params = [];
if ($status !== 'All') {
    $where[] = "COALESCE(status, 'pending') = :status";
    $params[':status'] = $status;
} else {
    $where[] = "COALESCE(status, 'pending') IN ('pending', 'rejected')";
}

$stmt = $db->prepare("SELECT id, name, email, course, student_id, student_id_image, status, created_at
    FROM users
    WHERE " . implode(' AND ', $where) . "
    ORDER BY created_at DESC, id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$courseLabels = course_labels_by_value($db);

layout_head('Pending Registrations | OJT');
dashboard_shell_start('admin', 'approvals', 'Account Approval', 'Review student registrations and verify Student ID images.', $_SESSION['name'] ?? 'Administrator');
?>

<form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[220px_auto]">
    <select name="status" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach (['pending' => 'Pending Approval', 'rejected' => 'Rejected', 'All' => 'Pending and Rejected'] as $value => $label): ?>
            <option value="<?= h($value); ?>" <?= $status === $value ? 'selected' : ''; ?>><?= h($label); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white sm:w-max"><?= icon_label('filter', 'Filter'); ?></button>
</form>

<section class="rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('shield', 'h-5 w-5 text-green-600'); ?>Pending Registered Users</h2>
            <p class="text-sm text-slate-500"><?= count($users); ?> registration<?= count($users) === 1 ? '' : 's'; ?> found.</p>
        </div>
        <a href="user_management.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('users', 'Manage Users'); ?></a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[980px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4">Student</th>
                    <th class="px-6 py-4">Course</th>
                    <th class="px-6 py-4">Student ID</th>
                    <th class="px-6 py-4">Registered</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="w-[190px] px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$users): ?>
                    <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No registrations need review right now.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $row): ?>
                    <?php
                        $imageUrl = 'student_id_image.php?id=' . (int)$row['id'];
                        $courseLabel = $courseLabels[$row['course']] ?? ($row['course'] ?: 'Not set');
                    ?>
                    <tr>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-slate-800"><?= h($row['name']); ?></div>
                            <div class="text-xs text-slate-500"><?= h($row['email']); ?></div>
                        </td>
                        <td class="px-6 py-4 text-slate-700"><?= h($courseLabel); ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($row['student_id_image'])): ?>
                                    <img src="<?= h($imageUrl); ?>" alt="Student ID preview" class="h-14 w-20 rounded-lg border border-slate-200 object-cover">
                                <?php else: ?>
                                    <span class="grid h-14 w-20 place-items-center rounded-lg bg-slate-100 text-slate-400"><?= ui_icon('id', 'h-6 w-6'); ?></span>
                                <?php endif; ?>
                                <div>
                                    <div class="font-semibold text-slate-800"><?= h($row['student_id'] ?: 'No ID'); ?></div>
                                    <?php if (!empty($row['student_id_image'])): ?>
                                        <button type="button" data-modal-target="studentIdModal-<?= (int)$row['id']; ?>" class="mt-1 text-xs font-semibold text-green-700 hover:text-green-900"><?= icon_label('eye', 'View Student ID', 'h-3.5 w-3.5'); ?></button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-slate-600"><?= h(date('M d, Y h:i A', strtotime($row['created_at']))); ?></td>
                        <td class="px-6 py-4"><?= status_badge($row['status'] ?? 'pending'); ?></td>
                        <td class="w-[190px] px-6 py-4 align-top">
                            <div class="grid min-w-[10rem] grid-cols-2 gap-2">
                                <form method="POST" action="../../controllers/admin/approve_user.php" class="contents" data-swal-confirm data-swal-title="Approve this account?" data-swal-text="The student will be allowed to sign in." data-swal-icon="question" data-swal-confirm-text="Approve">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="return_to" value="../../views/admin/pending_users.php?status=<?= h(urlencode($status)); ?>">
                                    <button class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-green-600 px-3 py-2 text-xs font-semibold text-white"><?= icon_label('check', 'Approve', 'h-3.5 w-3.5'); ?></button>
                                </form>
                                <form method="POST" action="../../controllers/admin/approve_user.php" class="contents" data-swal-confirm data-swal-title="Reject this account?" data-swal-text="The student will not be able to sign in." data-swal-icon="warning" data-swal-confirm-text="Reject" data-swal-confirm-color="#dc2626">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="return_to" value="../../views/admin/pending_users.php?status=<?= h(urlencode($status)); ?>">
                                    <button class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 ring-1 ring-red-100"><?= icon_label('x', 'Reject', 'h-3.5 w-3.5'); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php foreach ($users as $row): ?>
    <?php if (empty($row['student_id_image'])) continue; ?>
    <div id="studentIdModal-<?= (int)$row['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 p-4">
        <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div>
                    <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('id', 'h-5 w-5 text-green-600'); ?>Student ID</h3>
                    <p class="text-sm text-slate-500"><?= h($row['name']); ?> - <?= h($row['email']); ?></p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a href="student_id_image.php?id=<?= (int)$row['id']; ?>" target="_blank" rel="noopener" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"><?= icon_label('external', 'Open Full View', 'h-3.5 w-3.5'); ?></a>
                    <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
                </div>
            </div>
            <div class="bg-slate-50 p-5 sm:p-6">
                <a href="student_id_image.php?id=<?= (int)$row['id']; ?>" target="_blank" rel="noopener" title="Open full Student ID image">
                    <img src="student_id_image.php?id=<?= (int)$row['id']; ?>" alt="Student ID" class="mx-auto max-h-[78vh] max-w-full rounded-xl border border-slate-200 bg-white object-contain shadow-sm">
                </a>
            </div>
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

document.querySelectorAll('.fixed[id^="studentIdModal-"]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});
</script>

<?php dashboard_shell_end(); ?>
