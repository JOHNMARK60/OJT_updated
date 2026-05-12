<?php

return [
    'default_admin_name' => getenv('DEFAULT_ADMIN_NAME') ?: 'System Administrator',
    'default_admin_email' => getenv('DEFAULT_ADMIN_EMAIL') ?: 'admin@ojt.local',
    'default_admin_password' => getenv('DEFAULT_ADMIN_PASSWORD') ?: 'ChangeMe123!',
    'idle_timeout_seconds' => (int)(getenv('IDLE_TIMEOUT_SECONDS') ?: 900),
    'upload_max_bytes' => 2 * 1024 * 1024,
];
