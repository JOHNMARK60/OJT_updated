<?php

require_once __DIR__ . '/csrf_helper.php';
require_once __DIR__ . '/notification_helper.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function app_asset_profile($filename) {
    $file = $filename ?: 'default.png';
    return '../../assets/uploads/profiles/' . h($file);
}

function ui_icon($name, $class = 'h-5 w-5') {
    $icons = [
        'dashboard' => '<path d="M3.5 13.5h7v7h-7z"/><path d="M13.5 3.5h7v17h-7z"/><path d="M3.5 3.5h7v7h-7z"/>',
        'users' => '<path d="M16 19c0-2.2-1.8-4-4-4H7c-2.2 0-4 1.8-4 4"/><path d="M9.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z"/><path d="M21 19c0-1.8-1.1-3.3-2.7-3.8"/><path d="M16.5 4.2a3.5 3.5 0 0 1 0 6.6"/>',
        'clipboard' => '<path d="M9 4h6l1 2h3v15H5V6h3z"/><path d="M9 10h6"/><path d="M9 14h6"/><path d="M9 18h3"/>',
        'file' => '<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/><path d="M9 13h6"/><path d="M9 17h4"/>',
        'shield' => '<path d="M12 3 5 6v5c0 4.5 2.8 8.4 7 10 4.2-1.6 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/>',
        'logout' => '<path d="M10 17 15 12l-5-5"/><path d="M15 12H3"/><path d="M21 4v16h-7"/>',
        'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
        'settings' => '<path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/><path d="M4.9 15.1 3.5 17.5l3 3 2.4-1.4"/><path d="M15.1 19.1l2.4 1.4 3-3-1.4-2.4"/><path d="M19.1 8.9l1.4-2.4-3-3-2.4 1.4"/><path d="M8.9 4.9 6.5 3.5l-3 3 1.4 2.4"/>',
        'search' => '<path d="m21 21-4.3-4.3"/><path d="M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z"/>',
        'chart' => '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 16V9"/><path d="M12 16V6"/><path d="M16 16v-4"/>',
        'clock' => '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z"/><path d="M12 7v5l3 2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'x' => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
        'edit' => '<path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17z"/><path d="m14 7 3 3"/>',
        'trash' => '<path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M6 7l1 14h10l1-14"/><path d="M9 7V4h6v3"/>',
        'save' => '<path d="M5 3h12l2 2v16H5z"/><path d="M8 3v6h8"/><path d="M8 17h8"/>',
        'lock' => '<path d="M6 10h12v11H6z"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'upload' => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/>',
        'user' => '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'mail' => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>',
        'id' => '<path d="M4 5h16v14H4z"/><path d="M8 10h4"/><path d="M8 14h8"/><path d="M15.5 10h.01"/>',
        'phone' => '<path d="M8 3h8l1 4-3 1c1 2.3 2.7 4 5 5l1-3 4 1v8c0 1-1 2-2 2C11.5 21 3 12.5 3 4c0-1 1-1 2-1z"/>',
        'calendar' => '<path d="M5 5h14v16H5z"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M5 10h14"/>',
        'filter' => '<path d="M4 5h16l-6 7v6l-4 2v-8z"/>',
        'print' => '<path d="M7 9V3h10v6"/><path d="M7 17H5a2 2 0 0 1-2-2v-4h18v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/>',
        'download' => '<path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M5 20h14"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5V21"/><path d="M8 7h8"/>',
        'key' => '<path d="M14 7a5 5 0 1 0-4 4.9L12 14h3v3h3v3h3v-4.5z"/><path d="M7 7h.01"/>',
        'graduation' => '<path d="m3 9 9-5 9 5-9 5z"/><path d="M7 12v4c2.8 2 7.2 2 10 0v-4"/><path d="M21 9v6"/>',
        'menu' => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'external' => '<path d="M14 3h7v7"/><path d="M10 14 21 3"/><path d="M21 14v7H3V3h7"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>',
        'eye_off' => '<path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 13.4 13.4"/><path d="M9.9 4.3A10.5 10.5 0 0 1 12 4c6.5 0 10 8 10 8a17.8 17.8 0 0 1-3 4.2"/><path d="M6.6 6.6C3.7 8.5 2 12 2 12s3.5 8 10 8c1.4 0 2.7-.3 3.8-.8"/>',
    ];

    $path = $icons[$name] ?? '<path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z"/>';
    return '<svg xmlns="http://www.w3.org/2000/svg" class="' . h($class) . '" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">' . $path . '</svg>';
}

function icon_label($icon, $label, $iconClass = 'h-4 w-4') {
    return '<span class="inline-flex items-center justify-center gap-2">' . ui_icon($icon, $iconClass) . '<span>' . h($label) . '</span></span>';
}

function sweetalert_messages_script($messages) {
    if (!$messages) {
        return '';
    }

    $items = array_map(function ($message) {
        return [
            'type' => $message[0],
            'message' => $message[1],
        ];
    }, $messages);
    $json = json_encode($items, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

    return '<script>
document.addEventListener("DOMContentLoaded", () => {
    const alerts = ' . ($json ?: '[]') . ';
    const titles = { success: "Success", error: "Error", warning: "Warning", info: "Notice" };
    const colors = { success: "#059669", error: "#dc2626", warning: "#d97706", info: "#2563eb" };
    const showAlert = (index) => {
        if (!alerts[index]) return;
        const item = alerts[index];
        if (!window.Swal) {
            window.alert(item.message);
            showAlert(index + 1);
            return;
        }
        Swal.fire({
            title: titles[item.type] || "Notice",
            text: item.message,
            icon: item.type || "info",
            confirmButtonColor: colors[item.type] || "#059669"
        }).then(() => showAlert(index + 1));
    };
    showAlert(0);
});
</script>';
}

function sweetalert_confirm_script() {
    return <<<'HTML'
<script>
(() => {
    const attachSweetAlertConfirmations = () => {
        document.querySelectorAll("form[data-swal-confirm]").forEach((form) => {
            if (form.dataset.swalBound === "1") return;
            form.dataset.swalBound = "1";

            const submitForm = (submitter) => {
                form.dataset.swalConfirmed = "1";

                if (submitter && typeof form.requestSubmit === "function") {
                    form.requestSubmit(submitter);
                    return;
                }

                if (submitter && submitter.name) {
                    const hidden = document.createElement("input");
                    hidden.type = "hidden";
                    hidden.name = submitter.name;
                    hidden.value = submitter.value;
                    form.appendChild(hidden);
                }

                HTMLFormElement.prototype.submit.call(form);
            };

            form.addEventListener("submit", (event) => {
                if (form.dataset.swalConfirmed === "1") return;

                event.preventDefault();
                const submitter = event.submitter;
                const icon = submitter?.dataset.swalIcon || form.dataset.swalIcon || "question";
                const confirmColor = submitter?.dataset.swalConfirmColor || form.dataset.swalConfirmColor || (icon === "warning" || icon === "error" ? "#dc2626" : "#059669");

                if (!window.Swal) {
                    submitForm(submitter);
                    return;
                }

                Swal.fire({
                    title: submitter?.dataset.swalTitle || form.dataset.swalTitle || "Are you sure?",
                    text: submitter?.dataset.swalText || form.dataset.swalText || "Please confirm before continuing.",
                    icon,
                    showCancelButton: true,
                    confirmButtonText: submitter?.dataset.swalConfirmText || form.dataset.swalConfirmText || "Yes, continue",
                    cancelButtonText: form.dataset.swalCancelText || "Cancel",
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: "#64748b",
                    reverseButtons: true,
                    focusCancel: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitForm(submitter);
                    }
                });
            });
        });
    };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", attachSweetAlertConfirmations);
    } else {
        attachSweetAlertConfirmations();
    }
})();
</script>
HTML;
}

function flash_messages() {
    $messages = [];
    foreach (['success', 'success_msg'] as $key) {
        if (array_key_exists($key, $_SESSION)) {
            $value = $_SESSION[$key];
            $messages[] = ['success', is_string($value) ? $value : 'Saved successfully.'];
            unset($_SESSION[$key]);
        }
    }
    foreach (['error', 'error_msg'] as $key) {
        if (array_key_exists($key, $_SESSION)) {
            $value = $_SESSION[$key];
            $messages[] = ['error', is_string($value) ? $value : 'Something went wrong.'];
            unset($_SESSION[$key]);
        }
    }
    foreach (['warning', 'warning_msg'] as $key) {
        if (array_key_exists($key, $_SESSION)) {
            $value = $_SESSION[$key];
            $messages[] = ['warning', is_string($value) ? $value : 'Please review this warning.'];
            unset($_SESSION[$key]);
        }
    }

    return sweetalert_messages_script($messages);
}

function status_badge($status) {
    $status = $status ?: 'Pending';
    $classes = [
        'Pending' => 'bg-yellow-100 text-yellow-700 ring-yellow-200',
        'Approved' => 'bg-green-100 text-green-700 ring-green-200',
        'Rejected' => 'bg-red-100 text-red-700 ring-red-200',
        'pending' => 'bg-yellow-100 text-yellow-700 ring-yellow-200',
        'approved' => 'bg-green-100 text-green-700 ring-green-200',
        'rejected' => 'bg-red-100 text-red-700 ring-red-200',
        'active' => 'bg-green-100 text-green-700 ring-green-200',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'archived' => 'bg-amber-100 text-amber-700 ring-amber-200',
    ];
    $class = $classes[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
    $label = in_array($status, ['pending', 'approved', 'rejected', 'active', 'inactive', 'archived'], true)
        ? ucfirst($status)
        : $status;
    return '<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ' . $class . '">' . h($label) . '</span>';
}

function stat_card($label, $value, $accent = 'green', $subtext = '', $icon = 'chart') {
    $colors = [
        'green' => 'from-green-500 to-emerald-500',
        'blue' => 'from-blue-500 to-cyan-500',
        'yellow' => 'from-yellow-400 to-amber-500',
        'red' => 'from-red-500 to-rose-500',
        'slate' => 'from-slate-700 to-slate-900',
        'violet' => 'from-violet-500 to-indigo-500',
    ];
    $gradient = $colors[$accent] ?? $colors['green'];
    return '
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">' . h($label) . '</p>
                    <p class="mt-2 break-words text-xl font-bold text-slate-900 sm:text-2xl">' . h($value) . '</p>
                    ' . ($subtext !== '' ? '<p class="mt-1 text-xs text-slate-500">' . h($subtext) . '</p>' : '') . '
                </div>
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br ' . $gradient . ' text-white shadow-sm">' . ui_icon($icon, 'h-5 w-5') . '</div>
            </div>
        </div>';
}

function layout_head($title) {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . h($title) . '</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        body { font-family: Poppins, sans-serif; }
        [data-dropdown-menu] { z-index: 60; }
        .mobile-dtr-list { display: none; }
        @media (max-width: 639px) {
            .mobile-dtr-list { display: block; }
            .desktop-dtr-sheet { display: none; }
        }
        @media print {
            .no-print { display: none !important; }
            .mobile-dtr-list { display: none !important; }
            .desktop-dtr-sheet { display: block !important; }
            body { background: #fff !important; }
            main { padding-left: 0 !important; }
            .print-page { box-shadow: none !important; border: 0 !important; margin: 0 !important; width: 100% !important; max-width: none !important; }
            @page { size: A4; margin: 12mm; }
        }
    </style>
</head>';
}

function sidebar_link($href, $label, $active = false, $icon = 'file') {
    $class = $active
        ? 'bg-green-600 text-white shadow-sm'
        : ($icon === 'logout'
            ? 'text-red-600 hover:bg-red-50 hover:text-red-700'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900');

    return '<a href="' . h($href) . '" title="' . h($label) . '" class="flex h-12 min-w-12 shrink-0 items-center justify-center gap-3 rounded-xl px-3 text-sm font-semibold transition lg:h-auto lg:w-full lg:min-w-0 lg:justify-start lg:px-4 lg:py-3 ' . $class . '">' . ui_icon($icon, 'h-5 w-5 shrink-0') . '<span class="hidden min-w-0 truncate lg:inline">' . h($label) . '</span></a>';
}

function notification_time_label($timestamp) {
    if (!$timestamp) {
        return '';
    }

    $time = strtotime($timestamp);
    if (!$time) {
        return h($timestamp);
    }

    $diff = time() - $time;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' hr ago';
    }
    return date('M d, Y', $time);
}

function notification_dropdown($notifications, $unreadCount) {
    $currentPath = '../../views/' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin/' : 'user/') . basename($_SERVER['SCRIPT_NAME']);
    $html = '<div class="relative" data-dropdown>
        <button type="button" data-dropdown-toggle aria-label="Notifications" class="relative grid h-11 w-11 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-green-200 hover:text-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
            ' . ui_icon('bell', 'h-5 w-5') .
            ($unreadCount > 0 ? '<span class="absolute -right-1 -top-1 min-w-5 rounded-full bg-red-600 px-1.5 py-0.5 text-center text-[10px] font-bold text-white">' . h(min($unreadCount, 99)) . '</span>' : '') . '
        </button>
        <div data-dropdown-menu class="absolute right-0 mt-3 hidden w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <div class="text-sm font-bold text-slate-900">Notifications</div>
                    <div class="text-xs text-slate-500">' . h($unreadCount) . ' unread</div>
                </div>
                <form method="POST" action="../../controllers/user/notifications.php">
                    ' . csrf_field() . '
                    <input type="hidden" name="action" value="mark_all">
                    <input type="hidden" name="redirect" value="' . h($currentPath) . '">
                    <button class="rounded-lg px-3 py-2 text-xs font-semibold text-green-700 hover:bg-green-50">Mark all as read</button>
                </form>
            </div>
            <div class="max-h-96 overflow-y-auto">';

    if (!$notifications) {
        $html .= '<div class="px-5 py-10 text-center text-sm text-slate-500">
            <div class="mx-auto mb-3 grid h-11 w-11 place-items-center rounded-xl bg-slate-100 text-slate-400">' . ui_icon('bell', 'h-5 w-5') . '</div>
            No notifications yet.
        </div>';
    }

    foreach ($notifications as $item) {
        $readClass = (int)$item['is_read'] === 0 ? 'bg-green-50/70' : 'bg-white';
        $dot = (int)$item['is_read'] === 0 ? '<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-green-600"></span>' : '<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-slate-200"></span>';
        $content = '<div class="flex gap-3 px-4 py-3 ' . $readClass . ' hover:bg-slate-50">' . $dot . '<div class="min-w-0 flex-1"><div class="text-sm font-semibold text-slate-900">' . h($item['title']) . '</div><p class="mt-1 line-clamp-2 text-xs text-slate-600">' . h($item['message']) . '</p><div class="mt-2 text-[11px] font-medium text-slate-400">' . h(notification_time_label($item['created_at'])) . '</div></div></div>';
        if (!empty($item['link'])) {
            $html .= '<a href="' . h($item['link']) . '">' . $content . '</a>';
        } else {
            $html .= $content;
        }
    }

    $html .= '</div>
        </div>
    </div>';

    return $html;
}

function profile_dropdown($role, $userName, $profilePic) {
    $isAdmin = $role === 'admin';
    $profileHref = $isAdmin ? 'edit_user.php?id=' . (int)($_SESSION['user_id'] ?? 0) : 'account_settings.php';
    $roleLabel = $isAdmin ? 'Administrator' : 'Student Trainee';
    $avatar = $profilePic
        ? '<img src="' . app_asset_profile($profilePic) . '" class="h-11 w-11 rounded-xl object-cover ring-2 ring-white shadow-sm" alt="Profile">'
        : '<div class="grid h-11 w-11 place-items-center rounded-xl bg-green-100 text-sm font-bold text-green-700">' . h(strtoupper(substr($userName ?: 'U', 0, 1))) . '</div>';

    return '<div class="relative" data-dropdown>
        <button type="button" data-dropdown-toggle class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-2 py-1.5 shadow-sm transition hover:border-green-200 focus:outline-none focus:ring-2 focus:ring-green-500" aria-label="Open user menu">
            ' . $avatar . '
            <span class="hidden text-right md:block">
                <span class="block text-sm font-semibold text-slate-900">' . h($userName) . '</span>
                <span class="block text-xs text-slate-500">' . h($roleLabel) . '</span>
            </span>
            ' . ui_icon('chevron', 'hidden h-4 w-4 text-slate-400 md:block') . '
        </button>
        <div data-dropdown-menu class="absolute right-0 mt-3 hidden w-[min(18rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="bg-green-600 px-5 py-4 text-white">
                <div class="text-sm font-bold">' . h($userName) . '</div>
                <div class="text-xs text-green-50">' . h($roleLabel) . '</div>
            </div>
            <div class="grid grid-cols-2 divide-x divide-y divide-slate-100 text-sm">
                <a href="' . h($profileHref) . '" class="flex flex-col items-center gap-2 px-4 py-5 font-medium text-slate-700 hover:bg-slate-50">' . ui_icon('user', 'h-6 w-6 text-slate-500') . '<span>Profile</span></a>
                <a href="' . h($isAdmin ? 'audit_logs.php' : 'view_logs.php') . '" class="flex flex-col items-center gap-2 px-4 py-5 font-medium text-slate-700 hover:bg-slate-50">' . ui_icon($isAdmin ? 'shield' : 'history', 'h-6 w-6 text-slate-500') . '<span>' . h($isAdmin ? 'Audit' : 'History') . '</span></a>
                <a href="' . h($isAdmin ? 'pending_logs.php' : 'dtr.php') . '" class="flex flex-col items-center gap-2 px-4 py-5 font-medium text-slate-700 hover:bg-slate-50">' . ui_icon($isAdmin ? 'clipboard' : 'file', 'h-6 w-6 text-slate-500') . '<span>' . h($isAdmin ? 'Logs' : 'DTR') . '</span></a>
                <a href="' . h($isAdmin ? 'dtr_reports.php' : 'account_settings.php') . '" class="flex flex-col items-center gap-2 px-4 py-5 font-medium text-slate-700 hover:bg-slate-50">' . ui_icon('settings', 'h-6 w-6 text-slate-500') . '<span>Settings</span></a>
            </div>
            <div class="border-t border-slate-100 p-4">
                <form method="POST" action="logout.php" data-swal-confirm data-swal-title="Are you sure you want to sign out?" data-swal-icon="question" data-swal-confirm-text="Sign out">
                    ' . csrf_field() . '
                    <button type="submit" class="inline-flex rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-100">' . icon_label('logout', 'Sign out') . '</button>
                </form>
            </div>
        </div>
    </div>';
}

function admin_header_search($active) {
    if (!in_array($active, ['users', 'archive', 'logs', 'audit'], true)) {
        return '';
    }

    $action = basename($_SERVER['SCRIPT_NAME']);
    $search = trim($_GET['search'] ?? '');
    $placeholders = [
        'users' => 'Search users...',
        'archive' => 'Search archive...',
        'logs' => 'Search logs...',
        'audit' => 'Search audit logs...',
    ];
    $placeholder = $placeholders[$active] ?? 'Search...';
    $hidden = '';

    if ($active === 'users') {
        foreach (['role', 'status'] as $key) {
            if (isset($_GET[$key])) {
                $hidden .= '<input type="hidden" name="' . h($key) . '" value="' . h($_GET[$key]) . '">';
            }
        }
    }

    if ($active === 'archive' && isset($_GET['role'])) {
        $hidden .= '<input type="hidden" name="role" value="' . h($_GET['role']) . '">';
    }

    if ($active === 'logs' && isset($_GET['status'])) {
        $hidden .= '<input type="hidden" name="status" value="' . h($_GET['status']) . '">';
    }

    if ($active === 'audit' && isset($_GET['course'])) {
        $hidden .= '<input type="hidden" name="course" value="' . h($_GET['course']) . '">';
    }

    return '<form method="GET" action="' . h($action) . '" class="order-last flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-sm transition focus-within:border-green-500 focus-within:ring-2 focus-within:ring-green-500/20 sm:order-none sm:w-auto">
        ' . ui_icon('search', 'h-4 w-4 text-slate-400') . '
        <input type="search" name="search" value="' . h($search) . '" placeholder="' . h($placeholder) . '" class="w-full bg-transparent text-sm text-slate-800 outline-none placeholder:text-slate-400 sm:w-44 lg:w-64">
        ' . $hidden . '
    </form>';
}

function dashboard_shell_start($role, $active, $title, $subtitle, $userName, $profilePic = null) {
    csrf_bootstrap();
    $isAdmin = $role === 'admin';
    $links = $isAdmin ? [
        ['admin_dashboard.php', 'Dashboard', 'dashboard', 'dashboard'],
        ['pending_users.php', 'Account Approval', 'approvals', 'shield'],
        ['user_management.php', 'Manage Users', 'users', 'users'],
        ['course_management.php', 'Courses', 'courses', 'graduation'],
        ['archive_users.php', 'Archive Users', 'archive', 'history'],
        ['pending_logs.php', 'Daily Logs', 'logs', 'clipboard'],
        ['dtr_reports.php', 'DTR Reports', 'dtr', 'file'],
        ['audit_logs.php', 'Audit Logs', 'audit', 'shield'],
    ] : [
        ['dashboard.php', 'Dashboard', 'dashboard', 'dashboard'],
        ['add_log.php', 'Add Daily Log', 'add', 'plus'],
        ['view_logs.php', 'Activity History', 'history', 'history'],
        ['dtr.php', 'DTR / Print Report', 'dtr', 'file'],
        ['account_settings.php', 'Account Settings', 'settings', 'settings'],
        ['my_daily_logs.php', 'My Daily Logs', 'my_logs', 'clipboard'],
    ];
    $notifications = [];
    $unreadCount = 0;
    try {
        $notificationDb = (new Database())->getConnection();
        if ($notificationDb instanceof PDO && !empty($_SESSION['user_id'])) {
            $notifications = notification_recent($notificationDb, (int)$_SESSION['user_id'], $role);
            $unreadCount = notification_unread_count($notificationDb, (int)$_SESSION['user_id'], $role);
        }
    } catch (Throwable $e) {
        $notifications = [];
        $unreadCount = 0;
    }

    echo '<body class="min-h-screen bg-slate-100 text-slate-900">
<div class="flex min-h-screen">
    <aside class="no-print fixed inset-x-0 bottom-0 z-30 h-16 border-t border-slate-200 bg-white px-2 py-2 lg:inset-x-auto lg:inset-y-0 lg:left-0 lg:h-auto lg:w-72 lg:border-r lg:border-t-0 lg:px-5 lg:py-6">
        <div class="hidden lg:mb-7 lg:flex lg:items-center lg:justify-start lg:gap-3 lg:px-2">
            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-green-600 text-sm font-bold text-white">' . ui_icon('book', 'h-6 w-6') . '</div>
            <div>
                <div class="text-sm font-bold text-slate-900">OJT Logbook</div>
                <div class="text-xs text-slate-500">' . ($isAdmin ? 'Admin Console' : 'Student Workspace') . '</div>
            </div>
        </div>
        <nav class="flex h-full items-center justify-start gap-1 overflow-x-auto lg:block lg:h-auto lg:space-y-1 lg:overflow-visible">';
    foreach ($links as $link) {
        echo sidebar_link($link[0], $link[1], $active === $link[2], $link[3]);
    }
    echo '</nav>
    </aside>
    <main class="min-w-0 flex-1 pb-20 lg:pb-0 lg:pl-72">
        <header class="no-print sticky top-0 z-20 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur sm:px-5 sm:py-4">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div class="min-w-0">
                    <h1 class="flex items-center gap-2 text-lg font-bold text-slate-900 sm:text-xl">' . ui_icon($isAdmin ? 'shield' : 'graduation', 'h-6 w-6 shrink-0 text-green-600') . '<span class="min-w-0 truncate">' . h($title) . '</span></h1>
                    <p class="text-sm text-slate-500">' . h($subtitle) . '</p>
                </div>
                <div class="flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto sm:gap-3">
                    ' . ($isAdmin ? admin_header_search($active) : '') . '
                    ' . notification_dropdown($notifications, $unreadCount) . '
                    ' . profile_dropdown($role, $userName, $profilePic) . '
                </div>
            </div>
        </header>
        <div class="p-4 sm:p-5 md:p-8">
            ' . flash_messages();
}

function dashboard_shell_end() {
    echo '</div></main></div>
<script>
document.querySelectorAll("[data-dropdown]").forEach((dropdown) => {
    const toggle = dropdown.querySelector("[data-dropdown-toggle]");
    const menu = dropdown.querySelector("[data-dropdown-menu]");
    if (!toggle || !menu) return;

    toggle.addEventListener("click", (event) => {
        event.stopPropagation();
        document.querySelectorAll("[data-dropdown-menu]").forEach((otherMenu) => {
            if (otherMenu !== menu) otherMenu.classList.add("hidden");
        });
        menu.classList.toggle("hidden");
    });

    menu.addEventListener("click", (event) => event.stopPropagation());
});

document.addEventListener("click", () => {
    document.querySelectorAll("[data-dropdown-menu]").forEach((menu) => menu.classList.add("hidden"));
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        document.querySelectorAll("[data-dropdown-menu]").forEach((menu) => menu.classList.add("hidden"));
    }
});
</script>
' . sweetalert_confirm_script() . '
</body></html>';
}
