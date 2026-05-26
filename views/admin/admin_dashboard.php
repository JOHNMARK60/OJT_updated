<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";

require_role('admin');

$db = (new Database())->getConnection();

$total_students = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL")->fetchColumn();
$active_students = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND COALESCE(status, 'active') IN ('active', 'approved')")->fetchColumn();
$pending_students = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND deleted_at IS NULL AND COALESCE(status, 'pending') = 'pending'")->fetchColumn();
$total_admins = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL")->fetchColumn();
$pending_logs = $db->query("SELECT COUNT(*) FROM daily_logs WHERE status = 'Pending'")->fetchColumn();
$approved_logs = $db->query("SELECT COUNT(*) FROM daily_logs WHERE status = 'Approved'")->fetchColumn();
$rejected_logs = $db->query("SELECT COUNT(*) FROM daily_logs WHERE status = 'Rejected'")->fetchColumn();
$total_hours = $db->query("SELECT COALESCE(SUM(hours_rendered),0) FROM daily_logs WHERE status = 'Approved'")->fetchColumn();

$pending = $db->query("SELECT dl.*, u.name, u.student_id FROM daily_logs dl JOIN users u ON u.id = dl.user_id WHERE dl.status = 'Pending' ORDER BY dl.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
$recent_logs = $db->query("SELECT dl.*, u.name FROM daily_logs dl JOIN users u ON u.id = dl.user_id ORDER BY dl.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
$audit = $db->query("SELECT a.*, u.name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

$weekly = $db->query("SELECT DAYNAME(log_date) day_name, COALESCE(SUM(hours_rendered),0) total
    FROM daily_logs
    WHERE YEARWEEK(log_date, 1) = YEARWEEK(CURDATE(), 1) AND status = 'Approved'
    GROUP BY DAYNAME(log_date), WEEKDAY(log_date)
    ORDER BY WEEKDAY(log_date)")->fetchAll(PDO::FETCH_KEY_PAIR);
$week_labels = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$week_data = array_map(fn($day) => (float)($weekly[$day] ?? 0), $week_labels);

$trend_data = [(int)$pending_logs, (int)$approved_logs, (int)$rejected_logs];

layout_head('Admin Dashboard | OJT');
dashboard_shell_start('admin', 'dashboard', 'Admin Dashboard', 'Monitor students, logs, approvals, and DTR reports.', $_SESSION['name'] ?? 'Administrator');
?>

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-8">
    <?= stat_card('Total Students', $total_students, 'blue', '', 'graduation'); ?>
    <?= stat_card('Approved Students', $active_students, 'green', '', 'check'); ?>
    <?= stat_card('Pending Accounts', $pending_students, 'yellow', '', 'clock'); ?>
    <?= stat_card('Total Admins', $total_admins, 'slate', '', 'shield'); ?>
    <?= stat_card('Pending Logs', $pending_logs, 'yellow', '', 'clock'); ?>
    <?= stat_card('Approved Logs', $approved_logs, 'green', '', 'check'); ?>
    <?= stat_card('Rejected Logs', $rejected_logs, 'red', '', 'x'); ?>
    <?= stat_card('Rendered Hours', number_format((float)$total_hours, 1), 'violet', '', 'chart'); ?>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('chart', 'h-5 w-5 text-green-600'); ?>Weekly Approved Hours</h2>
                <p class="text-sm text-slate-500">Total approved rendered hours this week.</p>
            </div>
            <a href="dtr_reports.php" class="text-sm font-semibold text-green-700"><?= icon_label('file', 'Open reports'); ?></a>
        </div>
        <div class="h-56 w-full sm:h-72 xl:h-80"><canvas id="weeklyHoursChart" class="h-full w-full"></canvas></div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
        <div class="mb-5">
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('chart', 'h-5 w-5 text-green-600'); ?>Approval Trend</h2>
            <p class="text-sm text-slate-500">Current log status split.</p>
        </div>
        <div class="h-64"><canvas id="approvalChart"></canvas></div>
        <div class="mt-5 grid gap-2 text-sm">
            <a href="pending_logs.php" class="rounded-xl bg-green-600 px-4 py-3 text-center font-semibold text-white"><?= icon_label('clipboard', 'Review Pending Logs'); ?></a>
            <a href="pending_users.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center font-semibold text-slate-700"><?= icon_label('shield', 'Approve Accounts'); ?></a>
            <a href="user_management.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center font-semibold text-slate-700"><?= icon_label('users', 'Manage Users'); ?></a>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-2">
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('clock', 'h-5 w-5 text-green-600'); ?>Pending Approvals</h2>
                <p class="text-sm text-slate-500">Logs waiting for admin review.</p>
            </div>
            <a href="pending_logs.php" class="text-sm font-semibold text-green-700"><?= icon_label('clipboard', 'View all'); ?></a>
        </div>
        <div class="divide-y divide-slate-100">
            <?php if (!$pending): ?>
                <div class="px-6 py-10 text-center text-sm text-slate-500">No pending logs right now.</div>
            <?php endif; ?>
            <?php foreach ($pending as $log): ?>
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                    <div>
                        <div class="font-semibold text-slate-800"><?= h($log['name']); ?></div>
                        <div class="text-sm text-slate-500"><?= h(date('M d, Y', strtotime($log['log_date']))); ?> - <?= h($log['hours_rendered']); ?>h</div>
                        <div class="mt-1 line-clamp-1 text-sm text-slate-600"><?= h($log['task_done']); ?></div>
                    </div>
                    <?= status_badge($log['status']); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('users', 'h-5 w-5 text-green-600'); ?>User Accounts</h2>
                <p class="text-sm text-slate-500">Students and administrators are managed separately.</p>
            </div>
            <a href="user_management.php" class="text-sm font-semibold text-green-700"><?= icon_label('users', 'Open'); ?></a>
        </div>
        <div class="grid gap-3 p-6 text-sm">
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                <span class="font-semibold text-slate-700">Approved students</span>
                <span class="font-bold text-slate-900"><?= h($active_students); ?></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                <span class="font-semibold text-slate-700">Pending accounts</span>
                <span class="font-bold text-slate-900"><?= h($pending_students); ?></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                <span class="font-semibold text-slate-700">Total students</span>
                <span class="font-bold text-slate-900"><?= h($total_students); ?></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                <span class="font-semibold text-slate-700">Administrators</span>
                <span class="font-bold text-slate-900"><?= h($total_admins); ?></span>
            </div>
            <a href="pending_users.php" class="rounded-xl bg-slate-900 px-4 py-3 text-center font-semibold text-white"><?= icon_label('shield', 'Review Account Approvals'); ?></a>
            <a href="user_management.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center font-semibold text-slate-700"><?= icon_label('users', 'Go to User Management'); ?></a>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-2">
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('file', 'h-5 w-5 text-green-600'); ?>Recent Logs</h2>
            <p class="text-sm text-slate-500">Latest student submissions.</p>
        </div>
        <div class="overflow-x-auto">
        <table class="min-w-[560px] text-left text-sm">
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($recent_logs as $log): ?>
                        <tr><td class="px-6 py-4 font-semibold"><?= h($log['name']); ?></td><td class="px-6 py-4"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></td><td class="px-6 py-4"><?= h($log['hours_rendered']); ?>h</td><td class="px-6 py-4"><?= status_badge($log['status']); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('shield', 'h-5 w-5 text-green-600'); ?>Recent Audit Activity</h2>
                <p class="text-sm text-slate-500">Important system actions.</p>
            </div>
            <a href="audit_logs.php" class="text-sm font-semibold text-green-700"><?= icon_label('shield', 'Audit logs'); ?></a>
        </div>
        <div class="divide-y divide-slate-100">
            <?php foreach ($audit as $item): ?>
                <div class="px-6 py-4">
                    <div class="font-semibold text-slate-800"><?= h($item['action']); ?></div>
                    <div class="text-sm text-slate-500"><?= h($item['name'] ?? 'System'); ?> - <?= h($item['created_at']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
const weeklyHoursData = <?= json_encode($week_data); ?>;
const compactChart = window.matchMedia('(max-width: 640px)').matches;
const weeklySuggestedMax = Math.max(1, Math.ceil(Math.max(...weeklyHoursData)));

new Chart(document.getElementById('weeklyHoursChart'), {
    type: 'bar',
    data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{ data: weeklyHoursData, backgroundColor: '#22c55e', borderRadius: compactChart ? 6 : 8, maxBarThickness: compactChart ? 24 : 44 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 4, right: compactChart ? 4 : 12, bottom: 0, left: 0 } },
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                suggestedMax: weeklySuggestedMax,
                border: { display: false },
                grid: { color: '#e2e8f0' },
                ticks: {
                    maxTicksLimit: compactChart ? 4 : 6,
                    padding: compactChart ? 2 : 8,
                    font: { size: compactChart ? 9 : 11 },
                    callback: (v) => Number(v).toLocaleString(undefined, { maximumFractionDigits: 1 }) + 'h'
                }
            },
            x: {
                grid: { display: false },
                ticks: {
                    autoSkip: false,
                    maxRotation: 0,
                    minRotation: 0,
                    font: { size: compactChart ? 9 : 11 }
                }
            }
        }
    }
});

new Chart(document.getElementById('approvalChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Approved', 'Rejected'],
        datasets: [{ data: <?= json_encode($trend_data); ?>, backgroundColor: ['#facc15', '#22c55e', '#ef4444'], borderWidth: 0 }]
    },
    options: { maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php dashboard_shell_end(); ?>
