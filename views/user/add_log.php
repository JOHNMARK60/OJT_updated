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
$user_id = $_SESSION['user_id'];
sync_activity_session_timer($db, $user_id);
$today = db_current_date($db);
$log_date = $today;
$logDateObject = DateTime::createFromFormat('!Y-m-d', (string)$log_date);
$dateErrors = DateTime::getLastErrors();
$hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

if (!$logDateObject || $hasDateErrors) {
    $log_date = $today;
} else {
    $log_date = $logDateObject->format('Y-m-d');
}

$stmt = $db->prepare("SELECT rendered_seconds, name, profile_pic FROM users WHERE id = :uid");
$stmt->execute([':uid' => $user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$today_log_stmt = $db->prepare("SELECT * FROM daily_logs WHERE user_id = :uid AND log_date = :log_date LIMIT 1");
$today_log_stmt->execute([':uid' => $user_id, ':log_date' => $log_date]);
$today_log = $today_log_stmt->fetch(PDO::FETCH_ASSOC) ?: null;
$already_submitted_today = $today_log && dtr_log_has_daily_activity($today_log);
$auto_minutes = $today_log ? dtr_log_rendered_minutes($today_log) : 0;
$auto_display_minutes = dtr_display_daily_minutes($auto_minutes);
$daily_target_minutes = dtr_daily_target_minutes();
$target_difference = $auto_minutes - $daily_target_minutes;
$target_status = $target_difference > 0
    ? dtr_format_minutes($target_difference) . ' overtime'
    : ($target_difference === 0 ? 'Target met' : dtr_format_minutes(abs($target_difference)) . ' remaining');

layout_head('Add Daily Log | OJT');
dashboard_shell_start('student', 'add', 'Add Daily Log', 'Submit one daily activity using today\'s server date.', $user_data['name'] ?? ($_SESSION['name'] ?? 'Student'), $user_data['profile_pic'] ?? null);
?>

<section class="mx-auto max-w-3xl rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
    <div class="mb-6">
        <h2 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('plus', 'h-5 w-5 text-green-600'); ?>New Activity Log</h2>
        <p class="text-sm text-slate-500">Document the work you completed today. Daily logs are automatically approved.</p>
    </div>

    <?php if ($already_submitted_today): ?>
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
            You already submitted your daily log for today. You may edit it from My Daily Logs.
        </div>
    <?php endif; ?>

    <form action="../../controllers/user/save_log.php" method="POST" class="space-y-5" data-swal-confirm data-swal-title="Submit daily log?" data-swal-text="This will save today's daily activity as approved." data-swal-icon="question" data-swal-confirm-text="Submit log">
        <?= csrf_field(); ?>
        <label class="block text-sm font-semibold text-slate-700">Date of Activity
            <input type="date" id="logDate" value="<?= h($log_date); ?>" readonly disabled class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 outline-none">
        </label>

        <label class="block text-sm font-semibold text-slate-700">Task Done / Activity
            <textarea name="task_done" rows="6" placeholder="What tasks did you complete today?" required <?= $already_submitted_today ? 'disabled' : ''; ?> class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500 disabled:bg-slate-50 disabled:text-slate-400"><?= h($already_submitted_today ? ($today_log['task_done'] ?: $today_log['activity']) : ''); ?></textarea>
        </label>

        <label class="block text-sm font-semibold text-slate-700">Total Rendered Time
            <div class="mt-2 flex items-center gap-3 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-green-700">
                <?= ui_icon('clock', 'h-5 w-5 shrink-0'); ?>
                <input type="text" id="hoursRendered" value="<?= h(dtr_format_minutes($auto_display_minutes)); ?>" readonly class="w-full bg-transparent text-sm font-bold outline-none">
            </div>
            <span id="dailyTargetNote" class="mt-2 block text-xs text-slate-500">Based on attendance for <?= h(date('M d, Y', strtotime($log_date))); ?>. Daily target: <?= h(dtr_format_minutes($daily_target_minutes)); ?>, <?= h($target_status); ?>.</span>
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:flex-wrap sm:justify-end">
            <a href="dashboard.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('x', 'Cancel'); ?></a>
            <a href="my_daily_logs.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('history', 'My Daily Logs'); ?></a>
            <button type="submit" <?= $already_submitted_today ? 'disabled' : ''; ?> class="rounded-xl px-4 py-3 text-sm font-semibold <?= $already_submitted_today ? 'cursor-not-allowed bg-slate-200 text-slate-500' : 'bg-green-600 text-white'; ?>"><?= icon_label('save', 'Submit Log Entry'); ?></button>
        </div>
    </form>
</section>

<script>
const logDateInput = document.getElementById('logDate');
const hoursRenderedInput = document.getElementById('hoursRendered');
const dailyTargetNote = document.getElementById('dailyTargetNote');

function refreshDailyHours() {
    fetch('../../controllers/user/daily_hours.php', {
        headers: { 'Accept': 'application/json' }
    })
        .then((response) => response.ok ? response.json() : null)
        .then((data) => {
            if (!data) return;
            hoursRenderedInput.value = data.rendered_time;
            dailyTargetNote.textContent = 'Based on attendance for ' + data.date_label + '. Daily target: ' + data.target_time + ', ' + data.status_label + '.';
        })
        .catch(() => {});
}

refreshDailyHours();
setInterval(refreshDailyHours, 30000);
</script>

<?php dashboard_shell_end(); ?>
