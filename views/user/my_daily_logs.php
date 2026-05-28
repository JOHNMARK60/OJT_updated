<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/dtr_helper.php";
require_role('student');
csrf_bootstrap();

$db = (new Database())->getConnection();
$userId = (int)$_SESSION['user_id'];

$stmt_user = $db->prepare("SELECT name, profile_pic FROM users WHERE id = :uid LIMIT 1");
$stmt_user->execute([':uid' => $userId]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt = $db->prepare("SELECT *
    FROM daily_logs
    WHERE user_id = :uid
    ORDER BY log_date DESC, id DESC");
$stmt->execute([':uid' => $userId]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

layout_head('My Daily Logs | OJT');
dashboard_shell_start('student', 'my_logs', 'My Daily Logs', 'View and edit your own submitted daily activities.', $user['name'] ?? ($_SESSION['name'] ?? 'Student'), $user['profile_pic'] ?? null);
?>

<section class="rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('history', 'h-5 w-5 text-green-600'); ?>Daily Logs</h2>
            <p class="text-sm text-slate-500"><?= count($logs); ?> record<?= count($logs) === 1 ? '' : 's'; ?> found.</p>
        </div>
        <a href="add_log.php" class="rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white"><?= icon_label('plus', 'Add Daily Log'); ?></a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[860px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-4">Date of Activity</th>
                    <th class="px-5 py-4">Task Done / Activity</th>
                    <th class="px-5 py-4">Morning</th>
                    <th class="px-5 py-4">Afternoon</th>
                    <th class="px-5 py-4">Total Rendered Time</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$logs): ?>
                    <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No daily logs found.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <?php $attendance = dtr_attendance_fields($log); ?>
                    <tr>
                        <td class="px-5 py-4 font-semibold text-slate-800"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></td>
                        <td class="max-w-md px-5 py-4 text-slate-600"><?= h(($log['task_done'] ?: $log['activity']) ?: 'No daily activity yet'); ?></td>
                        <td class="px-5 py-4"><?= h(($attendance['am_in'] ?: '--') . ' - ' . ($attendance['am_out'] ?: '--')); ?></td>
                        <td class="px-5 py-4"><?= h(($attendance['pm_in'] ?: '--') . ' - ' . ($attendance['pm_out'] ?: '--')); ?></td>
                        <td class="px-5 py-4 font-semibold"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></td>
                        <td class="px-5 py-4"><?= status_badge($log['status']); ?></td>
                        <td class="px-5 py-4">
                            <button type="button" data-modal-target="editDailyLogModal-<?= (int)$log['id']; ?>" class="rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 ring-1 ring-green-100"><?= icon_label('edit', 'Edit', 'h-3.5 w-3.5'); ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php foreach ($logs as $log): ?>
<?php $attendance = dtr_attendance_fields($log); ?>
<div id="editDailyLogModal-<?= (int)$log['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div>
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('edit', 'h-5 w-5 text-green-600'); ?>Edit Daily Log</h3>
                <p class="text-sm text-slate-500"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></p>
            </div>
            <button type="button" data-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><?= ui_icon('x', 'h-5 w-5'); ?></button>
        </div>
        <form method="POST" action="../../controllers/user/update_daily_log.php" class="grid gap-4 p-6" data-swal-confirm data-swal-title="Save daily log changes?" data-swal-text="Only your own daily log will be updated." data-swal-icon="question" data-swal-confirm-text="Save changes">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" value="<?= (int)$log['id']; ?>">
            <label class="text-sm font-semibold text-slate-700">Date of Activity
                <input type="date" value="<?= h($log['log_date']); ?>" disabled readonly class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            </label>
            <label class="text-sm font-semibold text-slate-700">Task Done / Activity
                <textarea name="task_done" rows="6" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500"><?= h($log['task_done'] ?: $log['activity']); ?></textarea>
            </label>
            <div class="grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                <div><span class="block text-xs font-semibold uppercase text-slate-500">Morning In</span><span class="mt-1 block font-bold text-slate-900"><?= h($attendance['am_in'] ?: '--'); ?></span></div>
                <div><span class="block text-xs font-semibold uppercase text-slate-500">Morning Out</span><span class="mt-1 block font-bold text-slate-900"><?= h($attendance['am_out'] ?: '--'); ?></span></div>
                <div><span class="block text-xs font-semibold uppercase text-slate-500">Afternoon In</span><span class="mt-1 block font-bold text-slate-900"><?= h($attendance['pm_in'] ?: '--'); ?></span></div>
                <div><span class="block text-xs font-semibold uppercase text-slate-500">Afternoon Out</span><span class="mt-1 block font-bold text-slate-900"><?= h($attendance['pm_out'] ?: '--'); ?></span></div>
                <div><span class="block text-xs font-semibold uppercase text-slate-500">Total Rendered Time</span><span class="mt-1 block font-bold text-slate-900"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></span></div>
            </div>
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

document.querySelectorAll('.fixed[id*="DailyLogModal"]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    });
});
</script>

<?php dashboard_shell_end(); ?>
