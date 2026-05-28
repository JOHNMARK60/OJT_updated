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
sync_activity_session_timer($db, $user_id);

$stmt_user = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmt_user->execute([':uid' => $user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt_stats = $db->prepare("SELECT COUNT(*) total_entries,
    COALESCE(SUM(COALESCE(rendered_minutes, ROUND(hours_rendered * 60))),0) total_minutes,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) total_pending,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) total_approved,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) total_rejected
    FROM daily_logs WHERE user_id = :uid");
$stmt_stats->execute([':uid' => $user_id]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC) ?: [];

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$weekly_data = [];
foreach ($days as $day) {
    $stmt_day = $db->prepare("SELECT COALESCE(SUM(COALESCE(rendered_minutes, ROUND(hours_rendered * 60))),0) FROM daily_logs
        WHERE user_id = :uid AND DAYNAME(log_date) = :day
        AND YEARWEEK(log_date, 1) = YEARWEEK(CURDATE(), 1)
        AND status = 'Approved'");
    $stmt_day->execute([':uid' => $user_id, ':day' => $day]);
    $weekly_data[] = (int)$stmt_day->fetchColumn();
}

$recent_stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid ORDER BY log_date DESC, id DESC LIMIT 6");
$recent_stmt->execute([':uid' => $user_id]);
$recent_logs = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

$total_minutes = (int)($stats['total_minutes'] ?? 0);
$today_attendance = dtr_today_attendance($db, $user_id);
$today_minutes = dtr_log_rendered_minutes($today_attendance);
$attendance_time_in = dtr_format_time($today_attendance['time_in'] ?? '');
$attendance_time_out = dtr_format_time($today_attendance['time_out'] ?? '');
$has_time_in = !empty($today_attendance['time_in']);
$has_time_out = !empty($today_attendance['time_out']);
$can_time_in = !$has_time_in;
$can_time_out = $has_time_in && !$has_time_out;

layout_head('Student Dashboard | OJT');
dashboard_shell_start('student', 'dashboard', 'Student Dashboard', 'Track your OJT hours, logs, and DTR progress.', $user['name'] ?? 'Student', $user['profile_pic'] ?? null);
?>

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
    <?= stat_card('Total Entries', $stats['total_entries'] ?? 0, 'blue', '', 'clipboard'); ?>
    <?= stat_card('Total Rendered Time', dtr_format_minutes($total_minutes), 'green', 'Approved log time', 'clock'); ?>
    <?= stat_card('Pending Logs', $stats['total_pending'] ?? 0, 'yellow', '', 'clock'); ?>
    <?= stat_card('Approved Logs', $stats['total_approved'] ?? 0, 'green', '', 'check'); ?>
    <?= stat_card('Rejected Logs', $stats['total_rejected'] ?? 0, 'red', '', 'x'); ?>
    <?= stat_card('Today Rendered Time', dtr_format_minutes($today_minutes), 'slate', 'From attendance', 'clock'); ?>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('chart', 'h-5 w-5 text-green-600'); ?>Weekly Approved Rendered Time</h2>
                <p class="text-sm text-slate-500">Approved rendered time for the current week.</p>
            </div>
            <a href="view_logs.php" class="text-sm font-semibold text-green-700"><?= icon_label('history', 'View history'); ?></a>
        </div>
        <div class="h-56 w-full sm:h-72 xl:h-80"><canvas id="weeklyChart" class="h-full w-full"></canvas></div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl bg-slate-900 p-5 text-white shadow-sm sm:p-6">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-300">Attendance Today</p>
            <div class="mt-4 grid gap-3 text-sm">
                <div class="flex items-center justify-between rounded-xl bg-white/10 px-4 py-3">
                    <span class="text-slate-300">Time In</span>
                    <span class="font-bold"><?= h($attendance_time_in ?: 'Not yet'); ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-white/10 px-4 py-3">
                    <span class="text-slate-300">Time Out</span>
                    <span class="font-bold"><?= h($attendance_time_out ?: 'Not yet'); ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-green-500/20 px-4 py-3">
                    <span class="text-green-50">Total Rendered Time</span>
                    <span class="font-bold"><?= h(dtr_format_minutes($today_minutes)); ?></span>
                </div>
            </div>
            <div class="mt-5 grid gap-3">
                <form method="POST" action="../../controllers/user/attendance.php" data-swal-confirm data-swal-title="Save Attendance Log In?" data-swal-text="The server time will be saved as your DTR time-in for today." data-swal-icon="question" data-swal-confirm-text="Attendance Log In">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="time_in">
                    <button type="submit" <?= $can_time_in ? '' : 'disabled'; ?> class="w-full rounded-xl px-4 py-3 text-sm font-semibold <?= $can_time_in ? 'bg-green-500 text-white hover:bg-green-400' : 'cursor-not-allowed bg-white/10 text-slate-400'; ?>"><?= icon_label('check', 'Attendance Log In'); ?></button>
                </form>
                <form method="POST" action="../../controllers/user/attendance.php" data-swal-confirm data-swal-title="Save Attendance Log Out?" data-swal-text="The server time will be saved as your DTR time-out for today." data-swal-icon="warning" data-swal-confirm-text="Attendance Log Out" data-swal-confirm-color="#dc2626">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="time_out">
                    <button type="submit" <?= $can_time_out ? '' : 'disabled'; ?> class="w-full rounded-xl px-4 py-3 text-sm font-semibold <?= $can_time_out ? 'bg-red-600 text-white hover:bg-red-500' : 'cursor-not-allowed bg-white/10 text-slate-400'; ?>"><?= icon_label('logout', 'Attendance Log Out'); ?></button>
                </form>
            </div>
            <div class="mt-5 h-2 rounded-full bg-white/20">
                <div class="h-2 rounded-full bg-green-400" style="width: <?= min(100, ($total_minutes / (600 * 60)) * 100); ?>%"></div>
            </div>
            <div class="mt-3 flex justify-between text-xs font-semibold text-slate-300">
                <span>600-hour target</span>
                <span><?= h(dtr_format_minutes($total_minutes)); ?>/600 hrs</span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('menu', 'h-5 w-5 text-green-600'); ?>Quick Actions</h2>
            <div class="mt-4 grid gap-3">
                <a href="add_log.php" class="rounded-xl bg-green-600 px-4 py-3 text-center text-sm font-semibold text-white"><?= icon_label('plus', 'Add Daily Log'); ?></a>
                <a href="view_logs.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('history', 'View History'); ?></a>
                <a href="dtr.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('print', 'Print DTR'); ?></a>
                <a href="account_settings.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('settings', 'Edit Profile'); ?></a>
            </div>
        </div>
    </div>
</section>

<section class="mt-6 rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('history', 'h-5 w-5 text-green-600'); ?>Recent Activity</h2>
            <p class="text-sm text-slate-500">Latest daily logs and admin feedback.</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[720px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-6 py-4">Date</th>
                    <th class="px-6 py-4">Activity</th>
                    <th class="px-6 py-4">Total Rendered Time</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Feedback</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!$recent_logs): ?>
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No logs yet. Add your first daily log when ready.</td></tr>
                <?php endif; ?>
                <?php foreach ($recent_logs as $log): ?>
                    <tr>
                        <td class="px-6 py-4 font-semibold text-slate-700"><?= h(date('M d, Y', strtotime($log['log_date']))); ?></td>
                        <td class="max-w-xl px-6 py-4 text-slate-600"><?= h(($log['task_done'] ?: $log['activity']) ?: 'No daily activity yet'); ?></td>
                        <td class="px-6 py-4 font-semibold"><?= h(dtr_format_minutes(dtr_log_rendered_minutes($log))); ?></td>
                        <td class="px-6 py-4"><?= status_badge($log['status']); ?></td>
                        <td class="px-6 py-4 text-slate-500"><?= $log['admin_comment'] ? h($log['admin_comment']) : 'No feedback'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
const weeklyChartData = <?= json_encode($weekly_data); ?>;
const compactChart = window.matchMedia('(max-width: 640px)').matches;
const weeklySuggestedMax = Math.max(60, Math.ceil(Math.max(...weeklyChartData) / 60) * 60);

function formatMinutes(totalMinutes) {
    totalMinutes = Math.max(0, Math.round(Number(totalMinutes) || 0));
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    const parts = [];
    if (hours > 0) parts.push(hours + ' ' + (hours === 1 ? 'hr' : 'hrs'));
    if (minutes > 0 || parts.length === 0) parts.push(minutes + ' ' + (minutes <= 1 ? 'min' : 'mins'));
    return parts.join(' ');
}

new Chart(document.getElementById('weeklyChart'), {
    type: 'bar',
    data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{
            label: 'Approved rendered time',
            data: weeklyChartData,
            backgroundColor: '#22c55e',
            borderRadius: compactChart ? 6 : 8,
            maxBarThickness: compactChart ? 24 : 42
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 4, right: compactChart ? 4 : 12, bottom: 0, left: 0 } },
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: (context) => formatMinutes(context.parsed.y) } }
        },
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
                    callback: (v) => formatMinutes(v)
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
</script>

<?php dashboard_shell_end(); ?>
