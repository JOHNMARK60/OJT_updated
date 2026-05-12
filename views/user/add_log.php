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

$stmt = $db->prepare("SELECT rendered_seconds, name, profile_pic FROM users WHERE id = :uid");
$stmt->execute([':uid' => $user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$seconds = (int)($user_data['rendered_seconds'] ?? 0);
$auto_hours = round($seconds / 3600, 2);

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
            <input type="date" name="log_date" value="<?= h(date('Y-m-d')); ?>" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500">
        </label>

        <label class="block text-sm font-semibold text-slate-700">Task Done / Activity
            <textarea name="task_done" rows="6" placeholder="What tasks did you complete today?" required class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-green-500"></textarea>
        </label>

        <label class="block text-sm font-semibold text-slate-700">Hours Rendered
            <div class="mt-2 flex items-center gap-3 rounded-xl border border-green-100 bg-green-50 px-4 py-3 text-green-700">
                <?= ui_icon('clock', 'h-5 w-5 shrink-0'); ?>
                <input type="number" step="0.01" name="hours_rendered" value="<?= h($auto_hours); ?>" readonly class="w-full bg-transparent text-sm font-bold outline-none">
            </div>
            <span class="mt-2 block text-xs text-slate-500">Based on your active session timer.</span>
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:flex-wrap sm:justify-end">
            <a href="dashboard.php" class="rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-semibold text-slate-700"><?= icon_label('x', 'Cancel'); ?></a>
            <button type="submit" class="rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white"><?= icon_label('save', 'Submit Log Entry'); ?></button>
        </div>
    </form>
</section>

<?php dashboard_shell_end(); ?>
