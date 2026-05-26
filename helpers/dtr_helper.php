<?php

if (!function_exists('dtr_month_bounds')) {
    function dtr_month_bounds($month) {
        if (!preg_match('/^\d{4}-\d{2}$/', (string)$month)) {
            $month = date('Y-m');
        }

        $selectedMonth = DateTime::createFromFormat('!Y-m-d', $month . '-01');
        $dateErrors = DateTime::getLastErrors();
        $hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

        if (!$selectedMonth || $hasDateErrors) {
            $month = date('Y-m');
            $selectedMonth = DateTime::createFromFormat('!Y-m-d', $month . '-01');
        }

        return [
            'month' => $selectedMonth->format('Y-m'),
            'start' => $selectedMonth->format('Y-m-01'),
            'end' => $selectedMonth->format('Y-m-t'),
            'days_in_month' => (int)$selectedMonth->format('t'),
            'label' => $selectedMonth->format('F Y'),
        ];
    }
}

if (!function_exists('dtr_format_time')) {
    function dtr_format_time($value, $format = 'h:i A') {
        if ($value === null || $value === '') {
            return '';
        }

        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return '';
        }

        return date($format, $timestamp);
    }
}

if (!function_exists('dtr_time_period')) {
    function dtr_time_period($value) {
        if ($value === null || $value === '') {
            return '';
        }

        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return '';
        }

        return date('A', $timestamp);
    }
}

if (!function_exists('dtr_place_time')) {
    function dtr_place_time(array &$fields, $value, $direction, $overwrite = false, $format = 'h:i A') {
        $formatted = dtr_format_time($value, $format);
        if ($formatted === '') {
            return;
        }

        $period = dtr_time_period($value);
        if ($period === 'AM') {
            $target = $direction === 'out' ? 'am_out' : 'am_in';
        } elseif ($period === 'PM') {
            $target = $direction === 'out' ? 'pm_out' : 'pm_in';
        } else {
            return;
        }

        if ($overwrite || ($fields[$target] ?? '') === '') {
            $fields[$target] = $formatted;
        }
    }
}

if (!function_exists('dtr_blank_attendance_fields')) {
    function dtr_blank_attendance_fields() {
        return [
            'am_in' => '',
            'am_out' => '',
            'pm_in' => '',
            'pm_out' => '',
        ];
    }
}

if (!function_exists('dtr_activity_session_attendance_fields')) {
    function dtr_activity_session_attendance_fields(PDO $db, $userId, $date, $format = 'h:i A') {
        $fields = dtr_blank_attendance_fields();

        $dateObject = DateTime::createFromFormat('!Y-m-d', (string)$date);
        $dateErrors = DateTime::getLastErrors();
        $hasDateErrors = $dateErrors && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);
        if ((int)$userId <= 0 || !$dateObject || $hasDateErrors) {
            return $fields;
        }

        $start = $dateObject->format('Y-m-d 00:00:00');
        $end = $dateObject->modify('+1 day')->format('Y-m-d 00:00:00');

        $stmt = $db->prepare("SELECT
                GREATEST(login_time, :start_at) AS interval_start,
                CASE
                    WHEN logout_time IS NOT NULL OR COALESCE(status, 'active') = 'paused' THEN LEAST(
                        CASE
                            WHEN logout_time IS NOT NULL THEN logout_time
                            ELSE COALESCE(pause_time, updated_at, NOW())
                        END,
                        DATE_SUB(:end_at, INTERVAL 1 SECOND)
                    )
                    ELSE NULL
                END AS interval_end
            FROM activity_sessions
            WHERE user_id = :uid
                AND COALESCE(status, 'active') <> 'duplicate_closed'
                AND login_time < :end_at_filter
                AND CASE
                        WHEN logout_time IS NOT NULL THEN logout_time
                        WHEN COALESCE(status, 'active') = 'paused' THEN COALESCE(pause_time, updated_at, NOW())
                        ELSE NOW()
                    END > :start_at_filter
            ORDER BY login_time ASC, id ASC");
        $stmt->execute([
            ':uid' => (int)$userId,
            ':start_at' => $start,
            ':end_at' => $end,
            ':start_at_filter' => $start,
            ':end_at_filter' => $end,
        ]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $session) {
            if (!empty($session['interval_start'])) {
                dtr_place_time($fields, $session['interval_start'], 'in', false, $format);
            }

            if (!empty($session['interval_end'])) {
                dtr_place_time($fields, $session['interval_end'], 'out', true, $format);
            }
        }

        return $fields;
    }
}

if (!function_exists('dtr_attendance_fields')) {
    function dtr_attendance_fields($log, array $sessionFields = []) {
        $fields = dtr_blank_attendance_fields();

        if (!$log) {
            return $fields;
        }

        $timeSources = [
            ['time_in', 'in'],
            ['time_out', 'out'],
            ['am_in', 'in'],
            ['am_out', 'out'],
            ['pm_in', 'in'],
            ['pm_out', 'out'],
        ];

        foreach ($timeSources as $source) {
            $column = $source[0];
            $direction = $source[1];

            if (!empty($log[$column])) {
                dtr_place_time($fields, $log[$column], $direction);
            }
        }

        foreach (dtr_blank_attendance_fields() as $key => $_) {
            if (($fields[$key] ?? '') === '' && !empty($sessionFields[$key])) {
                $fields[$key] = $sessionFields[$key];
            }
        }

        return $fields;
    }
}

if (!function_exists('dtr_daily_target_status')) {
    function dtr_daily_target_status($hours, $targetHours, $hasLog) {
        $hours = (float)$hours;
        $targetHours = (float)$targetHours;
        $hoursText = number_format($hours, 2);
        $targetText = number_format($targetHours, 2);

        if (!$hasLog) {
            return [
                'hours_target' => '0.00 / ' . $targetText,
                'label' => 'No log',
                'class' => 'text-slate-500',
            ];
        }

        $difference = round($hours - $targetHours, 2);
        if ($difference > 0) {
            return [
                'hours_target' => $hoursText . ' / ' . $targetText,
                'label' => number_format($difference, 2) . 'h overtime',
                'class' => 'text-green-700',
            ];
        }

        if ($difference === 0.0) {
            return [
                'hours_target' => $hoursText . ' / ' . $targetText,
                'label' => 'Target met',
                'class' => 'text-green-700',
            ];
        }

        return [
            'hours_target' => $hoursText . ' / ' . $targetText,
            'label' => number_format(abs($difference), 2) . 'h remaining',
            'class' => 'text-amber-700',
        ];
    }
}

if (!function_exists('build_dtr_month_rows')) {
    function build_dtr_month_rows(PDO $db, $userId, $month, $official = true) {
        $bounds = dtr_month_bounds($month);
        $userId = (int)$userId;
        $logs = [];

        if ($userId > 0) {
            $statusSql = $official ? "AND status = 'Approved'" : "";
            $stmt = $db->prepare("SELECT *
                FROM daily_logs
                WHERE user_id = :uid
                    AND log_date BETWEEN :start AND :end
                    $statusSql
                ORDER BY log_date ASC, id ASC");
            $stmt->execute([
                ':uid' => $userId,
                ':start' => $bounds['start'],
                ':end' => $bounds['end'],
            ]);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $log) {
                $logDate = (string)($log['log_date'] ?? '');
                if ($logDate !== '') {
                    $logs[$logDate] = $log;
                }
            }
        }

        $rows = [];
        $total = 0.0;
        $dailyTargetHours = 8.0;
        $loggedDays = 0;
        $targetMetDays = 0;
        $targetRemainingTotal = 0.0;

        for ($day = 1; $day <= $bounds['days_in_month']; $day++) {
            $date = date('Y-m-d', strtotime($bounds['start'] . ' +' . ($day - 1) . ' days'));
            $log = $logs[$date] ?? null;
            $hours = $log ? (float)($log['hours_rendered'] ?? 0) : 0.0;
            $sessionFields = $userId > 0 ? dtr_activity_session_attendance_fields($db, $userId, $date) : dtr_blank_attendance_fields();
            $attendance = dtr_attendance_fields($log, $sessionFields);
            $targetStatus = dtr_daily_target_status($hours, $dailyTargetHours, (bool)$log);

            $total += $hours;
            if ($log) {
                $loggedDays++;
                if ($hours >= $dailyTargetHours) {
                    $targetMetDays++;
                } else {
                    $targetRemainingTotal += $dailyTargetHours - $hours;
                }
            }

            $rows[] = [
                'day' => $day,
                'date' => $date,
                'date_label' => date('M d, Y', strtotime($date)),
                'am_in' => $attendance['am_in'],
                'am_out' => $attendance['am_out'],
                'pm_in' => $attendance['pm_in'],
                'pm_out' => $attendance['pm_out'],
                'hours' => $hours,
                'status' => $log['status'] ?? '',
                'remarks' => $log['admin_comment'] ?? '',
                'has_log' => (bool)$log,
                'log' => $log,
                'hours_target' => $targetStatus['hours_target'],
                'target_label' => $targetStatus['label'],
                'target_class' => $targetStatus['class'],
            ];
        }

        return [
            'month' => $bounds['month'],
            'start' => $bounds['start'],
            'end' => $bounds['end'],
            'days_in_month' => $bounds['days_in_month'],
            'label' => $bounds['label'],
            'rows' => $rows,
            'total' => $total,
            'daily_target_hours' => $dailyTargetHours,
            'logged_days' => $loggedDays,
            'target_met_days' => $targetMetDays,
            'target_remaining_total' => $targetRemainingTotal,
        ];
    }
}
