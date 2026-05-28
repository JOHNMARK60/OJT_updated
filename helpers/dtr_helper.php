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

if (!function_exists('dtr_format_minutes')) {
    function dtr_format_minutes($minutes) {
        $minutes = max(0, (int)round((float)$minutes));
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs');
        }

        if ($remainingMinutes > 0 || !$parts) {
            $parts[] = $remainingMinutes . ' ' . ($remainingMinutes <= 1 ? 'min' : 'mins');
        }

        return implode(' ', $parts);
    }
}

if (!function_exists('dtr_minutes_from_hours')) {
    function dtr_minutes_from_hours($hours) {
        return max(0, (int)round(((float)$hours) * 60));
    }
}

if (!function_exists('dtr_minutes_from_seconds')) {
    function dtr_minutes_from_seconds($seconds) {
        return max(0, (int)floor(((int)$seconds) / 60));
    }
}

if (!function_exists('dtr_daily_target_minutes')) {
    function dtr_daily_target_minutes() {
        return 8 * 60;
    }
}

if (!function_exists('dtr_ojt_target_minutes')) {
    function dtr_ojt_target_minutes() {
        return 600 * 60;
    }
}

if (!function_exists('dtr_overtime_enabled')) {
    function dtr_overtime_enabled() {
        return in_array(strtolower((string)getenv('OJT_ALLOW_OVERTIME')), ['1', 'true', 'yes', 'on'], true);
    }
}

if (!function_exists('dtr_display_daily_minutes')) {
    function dtr_display_daily_minutes($minutes) {
        $minutes = max(0, (int)round((float)$minutes));
        return dtr_overtime_enabled() ? $minutes : min(dtr_daily_target_minutes(), $minutes);
    }
}

if (!function_exists('dtr_first_time_value')) {
    function dtr_first_time_value($log, array $columns) {
        if (!$log || !is_array($log)) {
            return null;
        }

        foreach ($columns as $column) {
            if (array_key_exists($column, $log) && $log[$column] !== null && $log[$column] !== '') {
                return $log[$column];
            }
        }

        return null;
    }
}

if (!function_exists('dtr_attendance_raw_fields')) {
    function dtr_attendance_raw_fields($log) {
        $fields = [
            'morning_time_in' => dtr_first_time_value($log, ['morning_time_in', 'am_in']),
            'morning_time_out' => dtr_first_time_value($log, ['morning_time_out', 'am_out']),
            'afternoon_time_in' => dtr_first_time_value($log, ['afternoon_time_in', 'pm_in']),
            'afternoon_time_out' => dtr_first_time_value($log, ['afternoon_time_out', 'pm_out']),
        ];

        if (!$log || !is_array($log) || array_filter($fields)) {
            return $fields;
        }

        if (!empty($log['time_in'])) {
            if (dtr_time_period($log['time_in']) === 'PM') {
                $fields['afternoon_time_in'] = $log['time_in'];
            } else {
                $fields['morning_time_in'] = $log['time_in'];
            }
        }

        if (!empty($log['time_out'])) {
            if (dtr_time_period($log['time_out']) === 'AM') {
                $fields['morning_time_out'] = $log['time_out'];
            } else {
                $fields['afternoon_time_out'] = $log['time_out'];
            }
        }

        return $fields;
    }
}

if (!function_exists('dtr_attendance_has_segment_fields')) {
    function dtr_attendance_has_segment_fields($log) {
        if (!$log || !is_array($log)) {
            return false;
        }

        foreach ([
            'morning_time_in',
            'morning_time_out',
            'afternoon_time_in',
            'afternoon_time_out',
            'am_in',
            'am_out',
            'pm_in',
            'pm_out',
        ] as $field) {
            if (!empty($log[$field])) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('dtr_attendance_segment_minutes')) {
    function dtr_attendance_segment_minutes($log) {
        if (!$log || !is_array($log)) {
            return 0;
        }

        $date = $log['log_date'] ?? date('Y-m-d');
        $fields = dtr_attendance_raw_fields($log);

        return dtr_time_diff_minutes($date, $fields['morning_time_in'], $fields['morning_time_out'])
            + dtr_time_diff_minutes($date, $fields['afternoon_time_in'], $fields['afternoon_time_out']);
    }
}

if (!function_exists('dtr_attendance_status_flags')) {
    function dtr_attendance_status_flags($log) {
        $fields = dtr_attendance_raw_fields($log);
        $hasMorningIn = !empty($fields['morning_time_in']);
        $hasMorningOut = !empty($fields['morning_time_out']);
        $hasAfternoonIn = !empty($fields['afternoon_time_in']);
        $hasAfternoonOut = !empty($fields['afternoon_time_out']);

        return [
            'has_morning_in' => $hasMorningIn,
            'has_morning_out' => $hasMorningOut,
            'has_afternoon_in' => $hasAfternoonIn,
            'has_afternoon_out' => $hasAfternoonOut,
            'can_morning_in' => !$hasMorningIn,
            'can_morning_out' => $hasMorningIn && !$hasMorningOut,
            'can_afternoon_in' => $hasMorningOut && !$hasAfternoonIn,
            'can_afternoon_out' => $hasAfternoonIn && !$hasAfternoonOut,
        ];
    }
}

if (!function_exists('dtr_time_diff_minutes')) {
    function dtr_time_diff_minutes($date, $startTime, $endTime) {
        if (!$date || !$startTime || !$endTime) {
            return 0;
        }

        $start = strtotime((string)$date . ' ' . (string)$startTime);
        $end = strtotime((string)$date . ' ' . (string)$endTime);
        if (!$start || !$end || $end <= $start) {
            return 0;
        }

        return (int)floor(($end - $start) / 60);
    }
}

if (!function_exists('dtr_log_rendered_minutes')) {
    function dtr_log_rendered_minutes($log) {
        if (!$log || !is_array($log)) {
            return 0;
        }

        if (dtr_attendance_has_segment_fields($log)) {
            $segmentMinutes = dtr_attendance_segment_minutes($log);
            if ($segmentMinutes > 0) {
                return $segmentMinutes;
            }
        }

        if (array_key_exists('rendered_minutes', $log) && $log['rendered_minutes'] !== null && $log['rendered_minutes'] !== '') {
            $storedMinutes = max(0, (int)$log['rendered_minutes']);
            if ($storedMinutes > 0) {
                return $storedMinutes;
            }
        }

        if (!empty($log['time_in']) && !empty($log['time_out'])) {
            return dtr_time_diff_minutes($log['log_date'] ?? date('Y-m-d'), $log['time_in'], $log['time_out']);
        }

        return dtr_minutes_from_hours($log['hours_rendered'] ?? 0);
    }
}

if (!function_exists('dtr_log_has_daily_activity')) {
    function dtr_log_has_daily_activity($log) {
        if (!$log || !is_array($log)) {
            return false;
        }

        return trim((string)($log['task_done'] ?? '')) !== '' || trim((string)($log['activity'] ?? '')) !== '';
    }
}

if (!function_exists('dtr_log_has_attendance')) {
    function dtr_log_has_attendance($log) {
        if (!$log || !is_array($log)) {
            return false;
        }

        foreach (['time_in', 'time_out', 'morning_time_in', 'morning_time_out', 'afternoon_time_in', 'afternoon_time_out', 'am_in', 'am_out', 'pm_in', 'pm_out'] as $field) {
            if (!empty($log[$field])) {
                return true;
            }
        }

        return dtr_log_rendered_minutes($log) > 0;
    }
}

if (!function_exists('dtr_period_column')) {
    function dtr_period_column($time, $direction) {
        $period = dtr_time_period($time);
        if ($period === 'AM') {
            return $direction === 'out' ? 'am_out' : 'am_in';
        }

        if ($period === 'PM') {
            return $direction === 'out' ? 'pm_out' : 'pm_in';
        }

        return null;
    }
}

if (!function_exists('dtr_today_attendance')) {
    function dtr_today_attendance(PDO $db, $userId) {
        $today = db_current_date($db);
        $stmt = $db->prepare("SELECT *
            FROM daily_logs
            WHERE user_id = :uid AND log_date = :today
            LIMIT 1");
        $stmt->execute([
            ':uid' => (int)$userId,
            ':today' => $today,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'log_date' => $today,
            'time_in' => null,
            'time_out' => null,
            'morning_time_in' => null,
            'morning_time_out' => null,
            'afternoon_time_in' => null,
            'afternoon_time_out' => null,
            'am_in' => null,
            'am_out' => null,
            'pm_in' => null,
            'pm_out' => null,
            'rendered_minutes' => 0,
            'hours_rendered' => 0,
            'status' => '',
        ];
    }
}

if (!function_exists('dtr_current_server_clock')) {
    function dtr_current_server_clock(PDO $db) {
        try {
            $stmt = $db->query("SELECT CURDATE() AS current_date, CURTIME() AS current_time, NOW() AS current_datetime");
            $clock = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            if (!empty($clock['current_date']) && !empty($clock['current_time']) && !empty($clock['current_datetime'])) {
                return $clock;
            }
        } catch (Throwable $e) {
            // Fall through to PHP server clock using the configured timezone.
        }

        return [
            'current_date' => date('Y-m-d'),
            'current_time' => date('H:i:s'),
            'current_datetime' => date('Y-m-d H:i:s'),
        ];
    }
}

if (!function_exists('dtr_attendance_action_label')) {
    function dtr_attendance_action_label($action) {
        $labels = [
            'morning_in' => 'Morning In',
            'morning_out' => 'Morning Out',
            'afternoon_in' => 'Afternoon In',
            'afternoon_out' => 'Afternoon Out',
        ];

        return $labels[$action] ?? 'Attendance';
    }
}

if (!function_exists('dtr_record_attendance_action')) {
    function dtr_record_attendance_action(PDO $db, $userId, $action) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return ['ok' => false, 'message' => 'Invalid user session.'];
        }

        if (!in_array($action, ['morning_in', 'morning_out', 'afternoon_in', 'afternoon_out'], true)) {
            return ['ok' => false, 'message' => 'Invalid attendance action.'];
        }

        $clock = dtr_current_server_clock($db);
        $label = dtr_attendance_action_label($action);

        try {
            $db->beginTransaction();
            $stmt = $db->prepare("SELECT *
                FROM daily_logs
                WHERE user_id = :uid AND log_date = :today
                LIMIT 1
                FOR UPDATE");
            $stmt->execute([
                ':uid' => $userId,
                ':today' => $clock['current_date'],
            ]);
            $log = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$log && $action !== 'morning_in') {
                $db->commit();
                return ['ok' => false, 'message' => 'Please record Morning In first.'];
            }

            $fields = dtr_attendance_raw_fields($log ?: []);
            if ($action === 'morning_in' && !empty($fields['morning_time_in'])) {
                $db->commit();
                return ['ok' => false, 'message' => 'Morning In is already recorded today.'];
            }
            if ($action === 'morning_out') {
                if (empty($fields['morning_time_in'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Please record Morning In before Morning Out.'];
                }
                if (!empty($fields['morning_time_out'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Morning Out is already recorded today.'];
                }
                if (dtr_time_diff_minutes($clock['current_date'], $fields['morning_time_in'], $clock['current_time']) <= 0) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Morning Out must be later than Morning In.'];
                }
            }
            if ($action === 'afternoon_in') {
                if (empty($fields['morning_time_out'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Please record Morning Out before Afternoon In.'];
                }
                if (!empty($fields['afternoon_time_in'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Afternoon In is already recorded today.'];
                }
            }
            if ($action === 'afternoon_out') {
                if (empty($fields['afternoon_time_in'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Please record Afternoon In before Afternoon Out.'];
                }
                if (!empty($fields['afternoon_time_out'])) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Afternoon Out is already recorded today.'];
                }
                if (dtr_time_diff_minutes($clock['current_date'], $fields['afternoon_time_in'], $clock['current_time']) <= 0) {
                    $db->commit();
                    return ['ok' => false, 'message' => 'Afternoon Out must be later than Afternoon In.'];
                }
            }

            $fieldMap = [
                'morning_in' => 'morning_time_in',
                'morning_out' => 'morning_time_out',
                'afternoon_in' => 'afternoon_time_in',
                'afternoon_out' => 'afternoon_time_out',
            ];
            $fields[$fieldMap[$action]] = $clock['current_time'];

            $minutes = dtr_time_diff_minutes($clock['current_date'], $fields['morning_time_in'], $fields['morning_time_out'])
                + dtr_time_diff_minutes($clock['current_date'], $fields['afternoon_time_in'], $fields['afternoon_time_out']);
            $hours = number_format($minutes / 60, 2, '.', '');
            $legacyTimeIn = (is_array($log) && !empty($log['time_in']))
                ? $log['time_in']
                : ($fields['morning_time_in'] ?: $fields['afternoon_time_in']);
            $legacyTimeOut = (is_array($log) && !empty($log['time_out'])) ? $log['time_out'] : null;
            if (!empty($fields['afternoon_time_out'])) {
                $legacyTimeOut = $fields['afternoon_time_out'];
            } elseif (!empty($fields['morning_time_out'])) {
                $legacyTimeOut = $fields['morning_time_out'];
            }

            if ($log) {
                $update = $db->prepare("UPDATE daily_logs
                    SET morning_time_in = :morning_time_in,
                        morning_time_out = :morning_time_out,
                        afternoon_time_in = :afternoon_time_in,
                        afternoon_time_out = :afternoon_time_out,
                        am_in = :morning_time_in,
                        am_out = :morning_time_out,
                        pm_in = :afternoon_time_in,
                        pm_out = :afternoon_time_out,
                        time_in = COALESCE(time_in, :time_in),
                        time_out = :time_out,
                        rendered_minutes = :minutes,
                        hours_rendered = :hours,
                        status = 'Approved',
                        reviewed_at = COALESCE(reviewed_at, :reviewed_at)
                    WHERE id = :id AND user_id = :uid");
                $update->execute([
                    ':morning_time_in' => $fields['morning_time_in'],
                    ':morning_time_out' => $fields['morning_time_out'],
                    ':afternoon_time_in' => $fields['afternoon_time_in'],
                    ':afternoon_time_out' => $fields['afternoon_time_out'],
                    ':time_in' => $legacyTimeIn,
                    ':time_out' => $legacyTimeOut,
                    ':minutes' => $minutes,
                    ':hours' => $hours,
                    ':reviewed_at' => $clock['current_datetime'],
                    ':id' => (int)$log['id'],
                    ':uid' => $userId,
                ]);
            } else {
                $insert = $db->prepare("INSERT INTO daily_logs
                        (user_id, log_date, time_in, morning_time_in, am_in, rendered_minutes, hours_rendered, status, reviewed_at)
                    VALUES
                        (:uid, :today, :time_in, :morning_time_in, :am_in, 0, 0, 'Approved', :reviewed_at)");
                $insert->execute([
                    ':uid' => $userId,
                    ':today' => $clock['current_date'],
                    ':time_in' => $clock['current_time'],
                    ':morning_time_in' => $clock['current_time'],
                    ':am_in' => $clock['current_time'],
                    ':reviewed_at' => $clock['current_datetime'],
                ]);
            }

            $db->commit();

            $message = $label . ' saved at ' . dtr_format_time($clock['current_time']) . '.';
            if (in_array($action, ['morning_out', 'afternoon_out'], true)) {
                $message .= ' Total Rendered Time: ' . dtr_format_minutes($minutes) . '.';
            }

            return [
                'ok' => true,
                'message' => $message,
                'rendered_minutes' => $minutes,
                'rendered_time' => dtr_format_minutes($minutes),
                'display_rendered_minutes' => dtr_display_daily_minutes($minutes),
                'display_rendered_time' => dtr_format_minutes(dtr_display_daily_minutes($minutes)),
                'date' => $clock['current_date'],
                'time' => $clock['current_time'],
                'action' => $action,
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return ['ok' => false, 'message' => 'Unable to save ' . $label . '. Please try again.'];
        }
    }
}

if (!function_exists('dtr_attendance_time_in')) {
    function dtr_attendance_time_in(PDO $db, $userId) {
        return dtr_record_attendance_action($db, $userId, 'morning_in');
    }
}

if (!function_exists('dtr_attendance_time_out')) {
    function dtr_attendance_time_out(PDO $db, $userId) {
        $log = dtr_today_attendance($db, $userId);
        $flags = dtr_attendance_status_flags($log);

        if ($flags['can_afternoon_out']) {
            return dtr_record_attendance_action($db, $userId, 'afternoon_out');
        }

        if ($flags['can_morning_out']) {
            return dtr_record_attendance_action($db, $userId, 'morning_out');
        }

        return ['ok' => false, 'message' => 'Please follow the attendance order: Morning In, Morning Out, Afternoon In, Afternoon Out.'];
    }
}

if (!function_exists('dtr_weekly_approved_rendered_minutes')) {
    function dtr_weekly_approved_rendered_minutes(PDO $db, $userId = null, $capDaily = true) {
        $where = ["YEARWEEK(log_date, 1) = YEARWEEK(CURDATE(), 1)", "status = 'Approved'"];
        $params = [];

        if ($userId !== null) {
            $where[] = "user_id = :uid";
            $params[':uid'] = (int)$userId;
        }

        $stmt = $db->prepare("SELECT DAYNAME(log_date) day_name,
                COALESCE(SUM(COALESCE(rendered_minutes, ROUND(hours_rendered * 60))), 0) total
            FROM daily_logs
            WHERE " . implode(' AND ', $where) . "
            GROUP BY DAYNAME(log_date), WEEKDAY(log_date)
            ORDER BY WEEKDAY(log_date)");
        $stmt->execute($params);
        $weekly = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $minutes = [];
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day) {
            $dayMinutes = max(0, (int)($weekly[$day] ?? 0));
            $minutes[] = $capDaily ? min(dtr_daily_target_minutes(), $dayMinutes) : $dayMinutes;
        }

        return $minutes;
    }
}

if (!function_exists('dtr_weekly_approved_rendered_hours')) {
    function dtr_weekly_approved_rendered_hours(PDO $db, $userId = null, $capDaily = true) {
        return array_map(
            fn($minutes) => round(((int)$minutes) / 60, 2),
            dtr_weekly_approved_rendered_minutes($db, $userId, $capDaily)
        );
    }
}

if (!function_exists('dtr_total_approved_rendered_minutes')) {
    function dtr_total_approved_rendered_minutes(PDO $db, $userId) {
        $stmt = $db->prepare("SELECT COALESCE(SUM(COALESCE(rendered_minutes, ROUND(hours_rendered * 60))), 0)
            FROM daily_logs
            WHERE user_id = :uid AND status = 'Approved'");
        $stmt->execute([':uid' => (int)$userId]);

        return max(0, (int)$stmt->fetchColumn());
    }
}

if (!function_exists('dtr_attendance_api_payload')) {
    function dtr_attendance_api_payload(PDO $db, $userId) {
        $today = dtr_today_attendance($db, $userId);
        $fields = dtr_attendance_raw_fields($today);
        $flags = dtr_attendance_status_flags($today);
        $todayMinutes = dtr_log_rendered_minutes($today);
        $targetMinutes = dtr_ojt_target_minutes();
        $totalMinutes = dtr_total_approved_rendered_minutes($db, $userId);

        return [
            'today' => [
                'date' => $today['log_date'] ?? db_current_date($db),
                'morning_time_in' => dtr_format_time($fields['morning_time_in']),
                'morning_time_out' => dtr_format_time($fields['morning_time_out']),
                'afternoon_time_in' => dtr_format_time($fields['afternoon_time_in']),
                'afternoon_time_out' => dtr_format_time($fields['afternoon_time_out']),
                'rendered_minutes' => $todayMinutes,
                'rendered_time' => dtr_format_minutes(dtr_display_daily_minutes($todayMinutes)),
                'actual_rendered_time' => dtr_format_minutes($todayMinutes),
                'status' => $today['status'] ?? '',
                'actions' => $flags,
            ],
            'weekly_approved_hours' => dtr_weekly_approved_rendered_hours($db, $userId, true),
            'target' => [
                'rendered_minutes' => $totalMinutes,
                'rendered_time' => dtr_format_minutes($totalMinutes),
                'target_minutes' => $targetMinutes,
                'target_time' => dtr_format_minutes($targetMinutes),
                'percent' => $targetMinutes > 0 ? min(100, round(($totalMinutes / $targetMinutes) * 100, 2)) : 0,
            ],
        ];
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
            ['morning_time_in', 'in'],
            ['morning_time_out', 'out'],
            ['afternoon_time_in', 'in'],
            ['afternoon_time_out', 'out'],
            ['am_in', 'in'],
            ['am_out', 'out'],
            ['pm_in', 'in'],
            ['pm_out', 'out'],
            ['time_in', 'in'],
            ['time_out', 'out'],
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
    function dtr_daily_target_status($minutes, $targetMinutes, $hasLog) {
        $minutes = max(0, (int)$minutes);
        $targetMinutes = max(0, (int)$targetMinutes);
        $renderedText = dtr_format_minutes($minutes);
        $targetText = dtr_format_minutes($targetMinutes);

        if (!$hasLog) {
            return [
                'hours_target' => '0 min / ' . $targetText,
                'label' => 'No log',
                'class' => 'text-slate-500',
            ];
        }

        $difference = $minutes - $targetMinutes;
        if ($difference > 0) {
            return [
                'hours_target' => $renderedText . ' / ' . $targetText,
                'label' => dtr_format_minutes($difference) . ' overtime',
                'class' => 'text-green-700',
            ];
        }

        if ($difference === 0) {
            return [
                'hours_target' => $renderedText . ' / ' . $targetText,
                'label' => 'Target met',
                'class' => 'text-green-700',
            ];
        }

        return [
            'hours_target' => $renderedText . ' / ' . $targetText,
            'label' => dtr_format_minutes(abs($difference)) . ' remaining',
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
        $totalMinutes = 0;
        $dailyTargetMinutes = dtr_daily_target_minutes();
        $loggedDays = 0;
        $targetMetDays = 0;
        $targetRemainingTotalMinutes = 0;

        for ($day = 1; $day <= $bounds['days_in_month']; $day++) {
            $date = date('Y-m-d', strtotime($bounds['start'] . ' +' . ($day - 1) . ' days'));
            $log = $logs[$date] ?? null;
            $minutes = $log ? dtr_log_rendered_minutes($log) : 0;
            $attendance = dtr_attendance_fields($log);
            $hasLog = (bool)$log && (dtr_log_has_daily_activity($log) || dtr_log_has_attendance($log));
            $targetStatus = dtr_daily_target_status($minutes, $dailyTargetMinutes, $hasLog);

            $totalMinutes += $minutes;
            if ($hasLog) {
                $loggedDays++;
                if ($minutes >= $dailyTargetMinutes) {
                    $targetMetDays++;
                } else {
                    $targetRemainingTotalMinutes += $dailyTargetMinutes - $minutes;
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
                'hours' => $minutes / 60,
                'minutes' => $minutes,
                'rendered_label' => dtr_format_minutes($minutes),
                'status' => $log['status'] ?? '',
                'remarks' => $log['admin_comment'] ?? '',
                'has_log' => $hasLog,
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
            'total' => $totalMinutes / 60,
            'total_minutes' => $totalMinutes,
            'daily_target_hours' => $dailyTargetMinutes / 60,
            'daily_target_minutes' => $dailyTargetMinutes,
            'logged_days' => $loggedDays,
            'target_met_days' => $targetMetDays,
            'target_remaining_total' => $targetRemainingTotalMinutes / 60,
            'target_remaining_minutes' => $targetRemainingTotalMinutes,
        ];
    }
}
