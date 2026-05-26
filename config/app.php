<?php

return [
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Singapore',
    'default_admin_name' => getenv('DEFAULT_ADMIN_NAME') ?: 'System Administrator',
    'default_admin_email' => getenv('DEFAULT_ADMIN_EMAIL') ?: 'admin@ojt.local',
    'default_admin_password' => getenv('DEFAULT_ADMIN_PASSWORD') ?: 'ChangeMe123!',
    'idle_timeout_seconds' => (int)(getenv('IDLE_TIMEOUT_SECONDS') ?: 900),
    'upload_max_bytes' => 2 * 1024 * 1024,
    'student_id_upload_max_bytes' => 3 * 1024 * 1024,
    'mail_from' => getenv('MAIL_FROM') ?: 'no-reply@ojt.local',
    'mail_from_name' => getenv('MAIL_FROM_NAME') ?: 'OJT Management System',
    'mail_host' => getenv('MAIL_HOST') ?: '',
    'mail_port' => (int)(getenv('MAIL_PORT') ?: 587),
    'mail_username' => getenv('MAIL_USERNAME') ?: '',
    'mail_password' => getenv('MAIL_PASSWORD') ?: '',
    'mail_encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',
];
