<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/dtr_helper.php";
require_role('student');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid ORDER BY log_date DESC, id DESC");
$stmt->execute([':uid' => $user_id]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

layout_head('Activity History | OJT');
dashboard_shell_start('student', 'history', 'Activity History', 'Review submitted logs, statuses, and admin feedback.', $_SESSION['name'] ?? 'Student');
?>

<section class="rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('history', 'h-5 w-5 text-green-600'); ?>Daily Logs</h2>
            <p class="text-sm text-slate-500">All submitted OJT activities.</p>
        </div>
        <div class="rounded-xl bg-green-100 px-3 py-2 text-sm font-semibold text-green-700"><?= count($logs); ?> entries</div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[720px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4">Activity</th>
                    <th class="px-6 py-4">Total Rendered Time</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Admin Feedback</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$logs): ?>
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No activity logs found. Add your first log from the dashboard.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="px-6 py-4 font-semibold text-slate-800"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></td>
                        <td class="max-w-xl px-6 py-4 text-slate-600"><?= h(($log['activity'] ?: $log['task_done']) ?: 'No daily activity yet'); ?></td>
                        <td class="px-6 py-4 font-semibold"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></td>
                        <td class="px-6 py-4"><?= status_badge($log['status']); ?></td>
                        <td class="px-6 py-4 text-slate-500"><?= $log['admin_comment'] ? h($log['admin_comment']) : 'No feedback'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php dashboard_shell_end(); ?>
