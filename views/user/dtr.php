<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/ui_helper.php";
require_once "../../helpers/dtr_helper.php";

require_role('student');

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');
$official = ($_GET['type'] ?? 'official') !== 'all';

$stmt_user = $db->prepare("SELECT * FROM users WHERE id = :uid");
$stmt_user->execute([':uid' => $user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC) ?: [];

$dtr = build_dtr_month_rows($db, $user_id, $month, $official);
$month = $dtr['month'];
$start = $dtr['start'];
$end = $dtr['end'];
$dtrDays = $dtr['rows'];
$total = $dtr['total'];
$totalMinutes = (int)($dtr['total_minutes'] ?? dtr_minutes_from_hours($total));
$dailyTargetHours = $dtr['daily_target_hours'];
$dailyTargetMinutes = (int)($dtr['daily_target_minutes'] ?? dtr_minutes_from_hours($dailyTargetHours));
$loggedDays = $dtr['logged_days'];
$targetMetDays = $dtr['target_met_days'];
$targetRemainingTotal = $dtr['target_remaining_total'];
$targetRemainingMinutes = (int)($dtr['target_remaining_minutes'] ?? dtr_minutes_from_hours($targetRemainingTotal));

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
                <div class="text-xs font-semibold uppercase text-slate-500">Total Rendered Time</div>
                <div class="mt-1 text-xl font-bold text-slate-900"><?= h(dtr_format_minutes($totalMinutes)); ?></div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-xs font-semibold uppercase text-slate-500">Daily Target</div>
                <div class="mt-1 text-xl font-bold text-slate-900"><?= h(dtr_format_minutes($dailyTargetMinutes)); ?></div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-xs font-semibold uppercase text-slate-500">Target Met</div>
                <div class="mt-1 text-xl font-bold text-slate-900"><?= (int)$targetMetDays; ?>/<?= (int)$loggedDays; ?></div>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="text-xs font-semibold uppercase text-slate-500">Remaining</div>
                <div class="mt-1 text-xl font-bold text-slate-900"><?= h(dtr_format_minutes($targetRemainingMinutes)); ?></div>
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
                    <span class="font-semibold text-green-700">Total Rendered Time / Target</span>
                    <span class="font-bold text-green-900"><?= h($item['hours_target']); ?></span>
                </div>
                <div class="mt-2 text-right text-xs font-semibold <?= h($item['target_class']); ?>"><?= h($item['target_label']); ?></div>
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
        <p class="text-xs text-slate-500">Daily target: <?= h(dtr_format_minutes($dailyTargetMinutes)); ?></p>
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
                <th rowspan="2" class="border border-slate-900 p-1.5">Total Rendered Time / Target</th>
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
                    <td class="border border-slate-900 p-1 text-center font-semibold"><?= $item['has_log'] ? h($item['hours_target']) : ''; ?></td>
                    <td class="border border-slate-900 p-1 text-center"><?= h($item['status']); ?></td>
                    <td class="border border-slate-900 p-1"><?= h($item['remarks']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" class="border border-slate-900 p-2 text-right font-bold">Monthly Total Rendered Time</td>
                <td class="border border-slate-900 p-2 text-center font-bold"><?= h(dtr_format_minutes($totalMinutes)); ?></td>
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
