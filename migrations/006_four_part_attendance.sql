SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'morning_time_in'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN morning_time_in TIME NULL AFTER time_out', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'morning_time_out'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN morning_time_out TIME NULL AFTER morning_time_in', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'afternoon_time_in'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN afternoon_time_in TIME NULL AFTER morning_time_out', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'daily_logs' AND COLUMN_NAME = 'afternoon_time_out'
);
SET @sql := IF(@column_exists = 0, 'ALTER TABLE daily_logs ADD COLUMN afternoon_time_out TIME NULL AFTER afternoon_time_in', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE daily_logs
SET morning_time_in = COALESCE(morning_time_in, am_in),
    morning_time_out = COALESCE(morning_time_out, am_out),
    afternoon_time_in = COALESCE(afternoon_time_in, pm_in),
    afternoon_time_out = COALESCE(afternoon_time_out, pm_out);

UPDATE daily_logs
SET morning_time_in = COALESCE(morning_time_in, time_in),
    morning_time_out = COALESCE(morning_time_out, time_out),
    am_in = COALESCE(am_in, time_in),
    am_out = COALESCE(am_out, time_out)
WHERE time_in IS NOT NULL
    AND time_out IS NOT NULL
    AND TIME_TO_SEC(time_in) < 43200
    AND TIME_TO_SEC(time_out) < 43200;

UPDATE daily_logs
SET afternoon_time_in = COALESCE(afternoon_time_in, time_in),
    afternoon_time_out = COALESCE(afternoon_time_out, time_out),
    pm_in = COALESCE(pm_in, time_in),
    pm_out = COALESCE(pm_out, time_out)
WHERE time_in IS NOT NULL
    AND time_out IS NOT NULL
    AND TIME_TO_SEC(time_in) >= 43200
    AND TIME_TO_SEC(time_out) >= 43200;

UPDATE daily_logs
SET am_in = COALESCE(am_in, morning_time_in),
    am_out = COALESCE(am_out, morning_time_out),
    pm_in = COALESCE(pm_in, afternoon_time_in),
    pm_out = COALESCE(pm_out, afternoon_time_out),
    time_in = COALESCE(time_in, morning_time_in, afternoon_time_in),
    time_out = COALESCE(time_out, afternoon_time_out, morning_time_out);

UPDATE daily_logs
SET rendered_minutes = GREATEST(0,
        CASE
            WHEN morning_time_in IS NOT NULL
                AND morning_time_out IS NOT NULL
                AND morning_time_out > morning_time_in
            THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, morning_time_in), TIMESTAMP(log_date, morning_time_out))
            ELSE 0
        END
        +
        CASE
            WHEN afternoon_time_in IS NOT NULL
                AND afternoon_time_out IS NOT NULL
                AND afternoon_time_out > afternoon_time_in
            THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, afternoon_time_in), TIMESTAMP(log_date, afternoon_time_out))
            ELSE 0
        END
    ),
    hours_rendered = ROUND(GREATEST(0,
        CASE
            WHEN morning_time_in IS NOT NULL
                AND morning_time_out IS NOT NULL
                AND morning_time_out > morning_time_in
            THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, morning_time_in), TIMESTAMP(log_date, morning_time_out))
            ELSE 0
        END
        +
        CASE
            WHEN afternoon_time_in IS NOT NULL
                AND afternoon_time_out IS NOT NULL
                AND afternoon_time_out > afternoon_time_in
            THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(log_date, afternoon_time_in), TIMESTAMP(log_date, afternoon_time_out))
            ELSE 0
        END
    ) / 60, 2)
WHERE (morning_time_in IS NOT NULL AND morning_time_out IS NOT NULL)
    OR (afternoon_time_in IS NOT NULL AND afternoon_time_out IS NOT NULL);
