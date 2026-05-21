<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";
$app_config = require "../../config/app.php";
require_role('student');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$timer_snapshot = sync_activity_session_timer($db, $user_id);

$stmt_user = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmt_user->execute([':uid' => $user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt_stats = $db->prepare("SELECT COUNT(*) total_entries,
    COALESCE(SUM(hours_rendered),0) total_hours,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) total_pending,
    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) total_approved,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) total_rejected
    FROM daily_logs WHERE user_id = :uid");
$stmt_stats->execute([':uid' => $user_id]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC) ?: [];

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$weekly_data = [];
foreach ($days as $day) {
    $stmt_day = $db->prepare("SELECT COALESCE(SUM(hours_rendered),0) FROM daily_logs
        WHERE user_id = :uid AND DAYNAME(log_date) = :day
        AND YEARWEEK(log_date, 1) = YEARWEEK(CURDATE(), 1)
        AND status = 'Approved'");
    $stmt_day->execute([':uid' => $user_id, ':day' => $day]);
    $weekly_data[] = (float)$stmt_day->fetchColumn();
}

$recent_stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid ORDER BY log_date DESC, id DESC LIMIT 6");
$recent_stmt->execute([':uid' => $user_id]);
$recent_logs = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

$initial_seconds = (int)($timer_snapshot['total_seconds'] ?? ($user['rendered_seconds'] ?? 0));
$initial_active_seconds = (int)($timer_snapshot['active_seconds'] ?? 0);
$timer_base_seconds = max(0, $initial_seconds - $initial_active_seconds);
$timer_started_epoch = (int)($timer_snapshot['started_epoch'] ?? time());
$server_now_epoch = (int)($timer_snapshot['server_epoch'] ?? time());
$hours_completed = (float)($stats['total_hours'] ?? 0);
$timerLabel = function ($seconds) {
    $seconds = max(0, (int)$seconds);
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $remainingSeconds = $seconds % 60;
    return sprintf('%02d:%02d:%02d', $hours, $minutes, $remainingSeconds);
};
$initial_active_label = $timerLabel($initial_active_seconds);
$initial_total_label = $timerLabel($initial_seconds);

layout_head('Student Dashboard | OJT');
dashboard_shell_start('student', 'dashboard', 'Student Dashboard', 'Track your OJT hours, logs, and DTR progress.', $user['name'] ?? 'Student', $user['profile_pic'] ?? null);
?>

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
    <?= stat_card('Total Entries', $stats['total_entries'] ?? 0, 'blue', '', 'clipboard'); ?>
    <?= stat_card('Rendered Hours', number_format($hours_completed, 2), 'green', 'Approved log hours', 'clock'); ?>
    <?= stat_card('Pending Logs', $stats['total_pending'] ?? 0, 'yellow', '', 'clock'); ?>
    <?= stat_card('Approved Logs', $stats['total_approved'] ?? 0, 'green', '', 'check'); ?>
    <?= stat_card('Rejected Logs', $stats['total_rejected'] ?? 0, 'red', '', 'x'); ?>
    <div class="rounded-2xl bg-slate-900 p-5 text-white shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-300">Active Session</p>
        <p id="activeSessionTimer" class="mt-2 flex items-center gap-2 font-mono text-2xl font-bold"><?= ui_icon('clock', 'h-6 w-6 text-green-300'); ?><?= h($initial_active_label); ?></p>
        <p class="mt-1 text-xs text-slate-400">Saved every 30 seconds</p>
    </div>
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><?= ui_icon('chart', 'h-5 w-5 text-green-600'); ?>Weekly Approved Hours</h2>
                <p class="text-sm text-slate-500">Approved hours for the current week.</p>
            </div>
            <a href="view_logs.php" class="text-sm font-semibold text-green-700"><?= icon_label('history', 'View history'); ?></a>
        </div>
        <div class="h-56 w-full sm:h-72 xl:h-80"><canvas id="weeklyChart" class="h-full w-full"></canvas></div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl bg-gradient-to-br from-green-600 to-emerald-500 p-5 text-white shadow-sm sm:p-6">
            <p class="text-xs font-semibold uppercase tracking-wide text-green-100">Total Timer</p>
            <div id="sessionTimer" class="mt-3 break-words font-mono text-3xl font-bold sm:text-4xl"><?= h($initial_total_label); ?></div>
            <div class="mt-5 h-2 rounded-full bg-white/20">
                <div class="h-2 rounded-full bg-white" style="width: <?= min(100, ($hours_completed / 600) * 100); ?>%"></div>
            </div>
            <div class="mt-3 flex justify-between text-xs font-semibold text-green-50">
                <span>600-hour target</span>
                <span><?= number_format($hours_completed, 2); ?>/600 hrs</span>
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
                    <th class="px-6 py-4">Hours</th>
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
                        <td class="max-w-xl px-6 py-4 text-slate-600"><?= h($log['task_done'] ?: $log['activity']); ?></td>
                        <td class="px-6 py-4 font-semibold"><?= h($log['hours_rendered']); ?>h</td>
                        <td class="px-6 py-4"><?= status_badge($log['status']); ?></td>
                        <td class="px-6 py-4 text-slate-500"><?= $log['admin_comment'] ? h($log['admin_comment']) : 'Waiting for feedback'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
let timerBaseSecs = <?= (int)$timer_base_seconds; ?>;
let activeStartedEpoch = <?= (int)$timer_started_epoch; ?>;
let serverOffsetSecs = <?= (int)$server_now_epoch; ?> - Math.floor(Date.now() / 1000);
let totalSecs = <?= (int)$initial_seconds; ?>;
let activeSecs = <?= (int)$initial_active_seconds; ?>;
let lastSavedTotalSecs = totalSecs;
let paused = false;
let idleSecs = 0;
const idlePauseAt = <?= (int)$app_config['idle_timeout_seconds']; ?>;

function formatTime(value) {
    let h = Math.floor(value / 3600), m = Math.floor((value % 3600) / 60), s = value % 60;
    return (h < 10 ? '0' + h : h) + ':' + (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
}

function currentServerEpoch() {
    return Math.floor(Date.now() / 1000) + serverOffsetSecs;
}

function refreshTimerValues() {
    activeSecs = Math.max(0, currentServerEpoch() - activeStartedEpoch);
    totalSecs = timerBaseSecs + activeSecs;
}

function renderTimer() {
    document.getElementById('sessionTimer').innerText = formatTime(totalSecs);
    document.getElementById('activeSessionTimer').innerText = paused ? 'Paused' : formatTime(activeSecs);
}

function saveTimer(eventName = '') {
    lastSavedTotalSecs = totalSecs;
    let fd = new FormData();
    fd.append('total_seconds', totalSecs);
    fd.append('active_seconds', activeSecs);
    if (eventName) fd.append('event', eventName);
    fetch('save_timer.php', { method: 'POST', body: fd })
        .then((response) => response.ok ? response.json() : null)
        .then((data) => {
            if (!data || !data.timer) return;
            timerBaseSecs = Number(data.timer.base_seconds ?? timerBaseSecs);
            activeStartedEpoch = Number(data.timer.started_epoch ?? activeStartedEpoch);
            serverOffsetSecs = Number(data.server_time ?? currentServerEpoch()) - Math.floor(Date.now() / 1000);
            lastSavedTotalSecs = Number(data.timer.total_seconds ?? totalSecs);
        })
        .catch(() => {});
}

['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((eventName) => {
    window.addEventListener(eventName, () => {
        idleSecs = 0;
        if (paused) {
            paused = false;
            saveTimer('resume');
        }
    }, { passive: true });
});

setInterval(() => {
    idleSecs++;
    if (idleSecs >= idlePauseAt && !paused) {
        paused = true;
        saveTimer('auto_pause');
    }
    if (!paused) {
        refreshTimerValues();
    }
    renderTimer();
    if (!paused && totalSecs - lastSavedTotalSecs >= 30) saveTimer();
}, 1000);

refreshTimerValues();
renderTimer();

const weeklyChartData = <?= json_encode($weekly_data); ?>;
const compactChart = window.matchMedia('(max-width: 640px)').matches;
const weeklySuggestedMax = Math.max(1, Math.ceil(Math.max(...weeklyChartData)));

new Chart(document.getElementById('weeklyChart'), {
    type: 'bar',
    data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{
            label: 'Approved hours',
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
</script>

<?php dashboard_shell_end(); ?>
