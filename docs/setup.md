# OJT System Setup

## Default Admin

The application creates a default admin only when no active admin account exists.

Set these environment variables before first login if you want different credentials:

- `DEFAULT_ADMIN_NAME`
- `DEFAULT_ADMIN_EMAIL`
- `DEFAULT_ADMIN_PASSWORD`

Fallback local defaults:

- Email: `admin@ojt.local`
- Password: `ChangeMe123!`

Change these values for production and create another admin after first login.

## Database Migration

Run the SQL migrations against the `ojt_final` database before using the full system:

- `migrations/001_ojt_system_improvements.sql`
- `migrations/002_notifications.sql`
- `migrations/003_timer_archive.sql`

The database connection now creates the `ojt_final` database and required core tables automatically if they are missing, then adds the timer/archive columns needed by newer features. Running the migrations is still recommended for a clean setup and for environments where you want schema changes applied explicitly.
