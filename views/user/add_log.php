<?php
session_start();
require_once "../../config/database.php";
require_once "../../helpers/auth_helper.php";
require_once "../../helpers/csrf_helper.php";
require_once "../../helpers/ui_helper.php";
require_role('student');
csrf_bootstrap();

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
sync_activity_session_timer($db, $user_id);
$today = db_current_date($db);
$log_date = $_GET['log_date'] ?? $today;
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

$seconds = activity_session_seconds_for_date($db, $user_id, $log_date);
$auto_hours = round($seconds / 3600, 2);
$daily_target_hours = 8.0;
$target_difference = round($auto_hours - $daily_target_hours, 2);
$target_status = $target_difference > 0
    ? number_format($target_difference, 2) . 'h overtime'
    : ($target_difference === 0.0 ? 'Target met' : number_format(abs($target_difference), 2) . 'h remaining');

layout_head('Add Daily Log | OJT');
dashboard_shell_start('student', 'add', 'Add Daily Log', 'Submit your activity for review using your current rendered hours.', $user_data['name'] ?? ($_SESSION['name'] ?? 'Student'), $user_data['profile_pic'] ?? null);
?>

<section class="mx-auto max-w-3xl rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
    <div class="mb-6">
        <h2 class="flex items-center gap-2 text-lg font-bold text-slate-900"><?= ui_icon('plus', 'h-5 w-5 text-green-600'); ?>New Activity Log</h2>
        <p class="text-sm text-slate-500">Document the work you completed today. Submitted logs will be marked pending until reviewed.</p>
    </div>

    <form action="../../controllers/user/save_log.php" method="POST" class="space-y-5" data-swal-confirm data-swal-title="Submit daily log?" data-swal-text="Your log will be sent to admin for review." data-swal-icon="question" data-swal-confirm-text="Submit log">
        <?= csrf_field(); ?>
        <label class="block text-sm font-semibold text-slate-700">Date of Activity
            <input type="date" name="log_date" id="logDate" value="<?= h($log_date); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        </label>

        <label class="block text-sm font-semibold text-slate-700">Task Done / Activity
            <textarea name="task_done" rows="6" placeholder="What tasks did you complete today?" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500"></textarea>
        </label>

        <label class="block text-sm font-semibold text-slate-700">Hours Rendered
            <div class="mt-2 flex items-center gap-3 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-green-700">
                <?= ui_icon('clock', 'h-5 w-5 shrink-0'); ?>
                <input type="number" step="0.01" name="hours_rendered" id="hoursRendered" value="<?= h(number_format($auto_hours, 2, '.', '')); ?>" readonly class="w-full bg-transparent text-sm font-bold outline-none">
            </div>
            <span id="dailyTargetNote" class="mt-2 block text-xs text-slate-500">Based on session time for <?= h(date('M d, Y', strtotime($log_date))); ?>. Daily target: <?= number_format($daily_target_hours, 2); ?>h, <?= h($target_status); ?>.</span>
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:flex-wrap sm:justify-end">
            <a href="dashboard.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('x', 'Cancel'); ?></a>
            <button type="submit" class="rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('save', 'Submit Log Entry'); ?></button>
        </div>
    </form>
</section>

<script>
const logDateInput = document.getElementById('logDate');
const hoursRenderedInput = document.getElementById('hoursRendered');
const dailyTargetNote = document.getElementById('dailyTargetNote');

function refreshDailyHours() {
    if (!logDateInput?.value) return;

    fetch('../../controllers/user/daily_hours.php?date=' + encodeURIComponent(logDateInput.value), {
        headers: { 'Accept': 'application/json' }
    })
        .then((response) => response.ok ? response.json() : null)
        .then((data) => {
            if (!data) return;
            hoursRenderedInput.value = data.hours;
            dailyTargetNote.textContent = 'Based on session time for ' + data.date_label + '. Daily target: ' + data.target_hours + 'h, ' + data.status_label + '.';
        })
        .catch(() => {});
}

logDateInput?.addEventListener('change', refreshDailyHours);
refreshDailyHours();
setInterval(refreshDailyHours, 30000);
</script>

<?php dashboard_shell_end(); ?>
