<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/dtr_helper.php";
require_role('admin');
csrf_bootstrap();

$db = (new Database())->getConnection();
$status = $_GET['status'] ?? 'Approved';
$search = trim($_GET['search'] ?? '');
$allowed = ['Pending', 'Approved', 'Rejected', 'All'];
if (!in_array($status, $allowed, true)) {
    $status = 'Approved';
}

$where = ["u.deleted_at IS NULL"];
$params = [];
if ($status !== 'All') {
    $where[] = "dl.status = :status";
    $params[':status'] = $status;
}
if ($search !== '') {
    $where[] = "(u.name LIKE :search OR u.email LIKE :search OR u.student_id LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$sql = "SELECT dl.*, u.name, u.email, u.student_id, u.course, u.major
        FROM daily_logs dl
        JOIN users u ON u.id = dl.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY dl.log_date DESC, dl.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

layout_head('Manage Logs | Admin');
dashboard_shell_start('admin', 'logs', 'Daily Logs', 'Daily activities are automatically approved; use this page for viewing and feedback.', $_SESSION['name'] ?? 'Administrator');
?>

<form class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[220px_160px]" method="GET">
    <input type="hidden" name="search" value="<?= h($search); ?>">
    <select name="status" class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        <?php foreach ($allowed as $item): ?>
            <option value="<?= h($item); ?>" <?= $status === $item ? 'selected' : ''; ?>><?= h($item); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('filter', 'Filter'); ?></button>
</form>

<section class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('clipboard', 'h-5 w-5 text-green-600'); ?>Log Submissions</h2>
            <p class="text-sm text-slate-500"><?= count($logs); ?> record<?= count($logs) === 1 ? '' : 's'; ?> found.</p>
        </div>
        <a href="admin_dashboard.php" class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('dashboard', 'Dashboard'); ?></a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-4">Student</th>
                    <th class="px-5 py-4">Date</th>
                    <th class="px-5 py-4">Activity</th>
                    <th class="px-5 py-4">Total Rendered Time</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Feedback</th>
                    <th class="w-[130px] px-5 py-4 text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$logs): ?>
                    <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No logs found.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="px-5 py-4">
                            <div class="font-semibold"><?= h($log['name']); ?></div>
                            <div class="text-xs text-slate-500"><?= h($log['student_id'] ?? $log['email']); ?></div>
                        </td>
                        <td class="px-5 py-4"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></td>
                        <td class="max-w-md px-5 py-4 text-slate-600"><?= h(($log['task_done'] ?? $log['activity'] ?? '') ?: 'No daily activity yet'); ?></td>
                        <td class="px-5 py-4 font-semibold"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></td>
                        <td class="px-5 py-4"><?= status_badge($log['status']); ?></td>
                        <td class="max-w-xs px-5 py-4 text-slate-500"><?= h($log['admin_comment'] ?: 'No feedback'); ?></td>
                        <td class="w-[130px] px-5 py-4 align-top">
                            <button type="button" data-modal-target="reviewLogModal-<?= (int)$log['id']; ?>" class="inline-flex min-h-9 w-full items-center justify-center whitespace-nowrap rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 ring-1 ring-green-100"><?= icon_label('edit', 'Feedback', 'h-3.5 w-3.5'); ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php foreach ($logs as $log): ?>
<div id="reviewLogModal-<?= (int)$log['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('clipboard', 'h-5 w-5 text-green-600'); ?>Daily Log Feedback</h3>
                <p class="text-sm text-slate-500"><?= h($log['name']); ?> - <?= h(date('M d, Y', strtotime($log['log_date']))); ?></p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form action="../../controllers/admin/review_log.php" method="POST" class="p-6" data-swal-confirm data-swal-title="Save feedback?" data-swal-text="The student will be notified after feedback is saved." data-swal-icon="question" data-swal-confirm-text="Save feedback">
            <?= csrf_field(); ?>
            <input type="hidden" name="log_id" value="<?= (int)$log['id']; ?>">
            <input type="hidden" name="action" value="comment">
            <div class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                <div class="font-semibold text-slate-900">Submitted Activity</div>
                <p class="mt-1"><?= h(($log['task_done'] ?? $log['activity'] ?? '') ?: 'No daily activity yet'); ?></p>
                <div class="mt-3 flex flex-wrap gap-3 text-xs font-semibold text-slate-500">
                    <span><?= ui_icon('clock', 'mr-1 inline h-3.5 w-3.5'); ?><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></span>
                    <span><?= ui_icon('file', 'mr-1 inline h-3.5 w-3.5'); ?><?= h($log['status']); ?></span>
                </div>
            </div>
            <label class="mt-5 block text-sm font-semibold text-slate-700">Feedback or remarks
                <textarea name="admin_comment" rows="4" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500" placeholder="Add feedback for the student"><?= h($log['admin_comment'] ?? ''); ?></textarea>
            </label>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:flex-wrap sm:justify-end">
                <button type="button" data-modal-close class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 sm:w-auto"><?= icon_label('x', 'Cancel'); ?></button>
                <button class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white sm:w-auto"><?= icon_label('save', 'Save Feedback'); ?></button>
            </div>
        </form>
    </div>
</div>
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

document.querySelectorAll('.fixed[id*="Modal"]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.fixed.flex[id*="Modal"]').forEach((modal) => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        });
    }
});
</script>

<?php dashboard_shell_end(); ?>
