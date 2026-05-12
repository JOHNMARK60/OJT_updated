<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";

require_role('student');

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');
$official = ($_GET['type'] ?? 'official') !== 'all';

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$start = $month . '-01';
$daysInMonth = (int)date('t', strtotime($start));
$end = date('Y-m-t', strtotime($start));

$stmt_user = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmt_user->execute([':uid' => $user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC) ?: [];

$statusSql = $official ? "AND status = 'Approved'" : "";
$stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid AND log_date BETWEEN :start AND :end $statusSql ORDER BY log_date ASC");
$stmt->execute([':uid' => $user_id, ':start' => $start, ':end' => $end]);
$logs = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
    $logs[(int)date('j', strtotime($log['log_date']))] = $log;
}

$session_stmt = $db->prepare("SELECT DATE(login_time) log_day, MIN(login_time) first_login, MAX(COALESCE(logout_time, login_time)) last_logout
    FROM activity_sessions
    WHERE user_id = :uid AND DATE(login_time) BETWEEN :start AND :end
    GROUP BY DATE(login_time)");
$session_stmt->execute([':uid' => $user_id, ':start' => $start, ':end' => $end]);
$sessions = [];
foreach ($session_stmt->fetchAll(PDO::FETCH_ASSOC) as $session) {
    $sessions[(int)date('j', strtotime($session['log_day']))] = $session;
}

$dtrDays = [];
$total = 0;
for ($day = 1; $day <= 31; $day++) {
    $log = $day <= $daysInMonth ? ($logs[$day] ?? null) : null;
    $session = $sessions[$day] ?? null;
    $hours = $log ? (float)$log['hours_rendered'] : 0;
    $total += $hours;
    $firstLogin = $session ? date('h:i A', strtotime($session['first_login'])) : '';
    $lastLogout = $session ? date('h:i A', strtotime($session['last_logout'])) : '';

    $dtrDays[] = [
        'day' => $day,
        'date_label' => $day <= $daysInMonth ? date('M d, Y', strtotime($start . ' +' . ($day - 1) . ' days')) : 'Outside month',
        'am_in' => $log['am_in'] ?? $firstLogin,
        'am_out' => $log['am_out'] ?? '',
        'pm_in' => $log['pm_in'] ?? '',
        'pm_out' => $log['pm_out'] ?? $lastLogout,
        'hours' => $hours,
        'status' => $log['status'] ?? '',
        'remarks' => $log['admin_comment'] ?? '',
        'has_log' => (bool)$log,
    ];
}

layout_head('DTR Report | OJT');
dashboard_shell_start('student', 'dtr', 'Daily Time Record', 'Print or export your official OJT DTR.', $user['name'] ?? 'Student', $user['profile_pic'] ?? null);
?>
<div class="no-print">
    <div class="mb-5 flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-sm md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="flex items-center gap-2 text-xl font-bold"><?= ui_icon('file', 'h-5 w-5 text-green-600'); ?>Daily Time Record</h1>
            <p class="text-sm text-slate-500">Official DTR uses approved logs only. Download creates a PDF file directly.</p>
        </div>
        <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
            <a href="dashboard.php" class="rounded-xl border border-slate-200 px-4 py-2 text-center text-sm font-semibold text-slate-700"><?= icon_label('dashboard', 'Dashboard'); ?></a>
            <button onclick="window.print()" class="rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white"><?= icon_label('print', 'Print DTR'); ?></button>
            <a href="<?= h('../../controllers/user/download_dtr.php?' . http_build_query(['month' => $month, 'type' => $official ? 'official' : 'all'])); ?>" class="rounded-xl bg-slate-900 px-4 py-2 text-center text-sm font-semibold text-white"><?= icon_label('download', 'Download PDF'); ?></a>
        </div>
    </div>

    <form method="GET" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-3">
        <label class="text-sm font-semibold text-slate-700">Month
            <input type="month" name="month" value="<?= h($month); ?>" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
        </label>
        <label class="text-sm font-semibold text-slate-700">Report Type
            <select name="type" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                <option value="official" <?= $official ? 'selected' : ''; ?>>Official approved logs</option>
                <option value="all" <?= !$official ? 'selected' : ''; ?>>All logs preview</option>
            </select>
        </label>
        <button class="self-end rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('filter', 'Apply Filter'); ?></button>
    </form>
</div>

<section class="mobile-dtr-list no-print space-y-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= h(date('F Y', strtotime($start))); ?></div>
        <h2 class="mt-1 text-lg font-bold text-slate-950"><?= h($user['name'] ?? 'Student Trainee'); ?></h2>
        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-xs font-semibold uppercase text-slate-500">Total Hours</div>
                <div class="mt-1 text-xl font-bold text-slate-900"><?= number_format($total, 2); ?></div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-xs font-semibold uppercase text-slate-500">Report Type</div>
                <div class="mt-1 text-sm font-bold text-slate-900"><?= $official ? 'Official' : 'All Logs'; ?></div>
            </div>
        </div>
    </div>

    <div class="space-y-3">
        <?php foreach ($dtrDays as $item): ?>
            <article class="rounded-2xl bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Day <?= (int)$item['day']; ?></div>
                        <h3 class="mt-1 text-base font-bold text-slate-900"><?= h($item['date_label']); ?></h3>
                    </div>
                    <?= $item['status'] !== '' ? status_badge($item['status']) : '<span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500">No log</span>'; ?>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs font-semibold text-slate-500">AM</div>
                        <div class="mt-1 font-semibold text-slate-900"><?= h($item['am_in'] ?: '--'); ?> - <?= h($item['am_out'] ?: '--'); ?></div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs font-semibold text-slate-500">PM</div>
                        <div class="mt-1 font-semibold text-slate-900"><?= h($item['pm_in'] ?: '--'); ?> - <?= h($item['pm_out'] ?: '--'); ?></div>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between rounded-xl bg-green-50 px-3 py-2 text-sm">
                    <span class="font-semibold text-green-700">Hours</span>
                    <span class="font-bold text-green-900"><?= $item['hours'] ? number_format($item['hours'], 2) : '0.00'; ?></span>
                </div>
                <?php if ($item['remarks'] !== ''): ?>
                    <p class="mt-3 text-sm text-slate-600"><?= h($item['remarks']); ?></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<main class="desktop-dtr-sheet print-page mx-auto mb-10 min-h-[297mm] w-full max-w-[210mm] bg-white p-4 shadow-xl sm:p-8">
    <div class="text-center">
        <div class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">OJT Attendance Monitoring System</div>
        <h2 class="mt-1 text-2xl font-extrabold uppercase text-slate-950">Daily Time Record</h2>
        <p class="text-sm text-slate-600">For the month of <?= h(date('F Y', strtotime($start))); ?></p>
    </div>

    <div class="mt-8 grid gap-x-8 gap-y-3 text-xs sm:grid-cols-2 sm:text-sm">
        <div class="flex gap-2"><span class="w-32 font-semibold">Student Name:</span><span class="flex-1 border-b border-slate-900"><?= h($user['name'] ?? ''); ?></span></div>
        <div class="flex gap-2"><span class="w-28 font-semibold">Student ID:</span><span class="flex-1 border-b border-slate-900"><?= h($user['student_id'] ?: $user['id']); ?></span></div>
        <div class="flex gap-2"><span class="w-32 font-semibold">Course:</span><span class="flex-1 border-b border-slate-900"><?= h($user['course'] ?? ''); ?></span></div>
        <div class="flex gap-2"><span class="w-28 font-semibold">Major:</span><span class="flex-1 border-b border-slate-900"><?= h($user['major'] ?? ''); ?></span></div>
    </div>

    <table class="mt-8 w-full border-collapse text-[10px] sm:text-[11px]">
        <thead>
            <tr>
                <th rowspan="2" class="border border-slate-900 p-1.5">Day</th>
                <th colspan="2" class="border border-slate-900 p-1.5">AM</th>
                <th colspan="2" class="border border-slate-900 p-1.5">PM</th>
                <th rowspan="2" class="border border-slate-900 p-1.5">Hours</th>
                <th rowspan="2" class="border border-slate-900 p-1.5">Status</th>
                <th rowspan="2" class="border border-slate-900 p-1.5">Remarks</th>
            </tr>
            <tr>
                <th class="border border-slate-900 p-1.5">Arrival</th>
                <th class="border border-slate-900 p-1.5">Departure</th>
                <th class="border border-slate-900 p-1.5">Arrival</th>
                <th class="border border-slate-900 p-1.5">Departure</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dtrDays as $item): ?>
                <tr>
                    <td class="border border-slate-900 p-1 text-center font-semibold"><?= (int)$item['day']; ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['am_in']); ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['am_out']); ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['pm_in']); ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['pm_out']); ?></td>
                    <td class="border border-slate-900 p-1 text-center font-semibold"><?= $item['hours'] ? number_format($item['hours'], 2) : ''; ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['status']); ?></td>
                    <td class="border border-slate-900 p-1"><?= h($item['remarks']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" class="border border-slate-900 p-2 text-right font-bold">Monthly Total Hours</td>
                <td class="border border-slate-900 p-2 text-center font-bold"><?= number_format($total, 2); ?></td>
                <td colspan="2" class="border border-slate-900 p-2"></td>
            </tr>
        </tbody>
    </table>

    <div class="mt-8 text-xs leading-6 text-slate-800">
        I certify that the entries above are true and correct based on the trainee records submitted through the OJT Digital Logbook System.
    </div>

    <div class="mt-16 flex flex-col gap-12 text-center text-xs sm:flex-row sm:justify-between">
        <div class="w-64">
            <div class="border-t border-slate-900 pt-2 font-semibold uppercase"><?= h($user['name'] ?? 'Student Trainee'); ?></div>
            <div class="text-slate-500">Student Trainee Signature / Date</div>
        </div>
        <div class="w-64">
            <div class="border-t border-slate-900 pt-2 font-semibold uppercase">OJT Supervisor</div>
            <div class="text-slate-500">Supervisor/Admin Signature / Date</div>
        </div>
    </div>

    <div class="mt-10 text-center text-[10px] text-slate-500">
        Generated on <?= h(date('F d, Y h:i A')); ?> | <?= $official ? 'Official approved logs only' : 'All logs preview'; ?>
    </div>
</main>
<?php dashboard_shell_end(); ?>
