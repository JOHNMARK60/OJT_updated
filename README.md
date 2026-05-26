# OJT Final System

This is a PHP and MySQL based OJT monitoring system for managing student trainees, daily activity logs, rendered hours, DTR reports, notifications, archived accounts, and administrator review workflows.

## OOP Assessment

This system follows Object-Oriented Programming principles by organizing the most important parts of the application into classes. The project uses objects to represent major responsibilities such as database connection, user account management, and daily log handling. This makes the system easier to understand because each class has a clear purpose.

The system follows OOP through these core classes:

- `config/database.php` contains the `Database` class, which manages the database connection, creates the needed tables, adds indexes, and prepares table relationships.
- `classes/user.php` contains the `User` class, which manages user-related actions such as creating accounts, logging in, reading user records, updating users, archiving users, and restoring archived accounts.
- `classes/log.php` contains the `Log` class, which handles the creation of student daily activity logs.

### OOP Principles Followed

#### Encapsulation

The system uses encapsulation by grouping related data and behavior inside classes. For example, the `User` class keeps user actions like `create()`, `login()`, `read()`, `update()`, `delete()`, and `restore()` in one place. The `Database` class also keeps database connection and schema setup logic together instead of spreading it across the whole project.

#### Abstraction

The system uses abstraction by hiding complex logic behind simple methods. Other parts of the system can call `$database->getConnection()` without needing to know all the internal steps for creating the database, checking tables, adding columns, indexes, and foreign keys.

#### Modularity

The system is modular because features are separated into different files and responsibilities. User-related behavior is handled by the `User` class, database setup is handled by the `Database` class, reusable functions are placed in helpers, and page actions are handled by controllers. This makes the system easier to maintain and update.

#### Reusability

The system follows reusability because the same classes and helper functions are used in different parts of the project. For example, the database connection class is reused by admin pages, student pages, controllers, and helpers. The authentication, notification, CSRF, and DTR helper functions also prevent repeated code.

#### Single Responsibility

The system follows the single responsibility idea by giving each major file a focused task. The `Database` class focuses on database work, the `User` class focuses on user accounts, notification helpers focus on notifications, and DTR helpers focus on attendance and report calculations.

In simple terms, this system follows OOP because it uses classes and objects to organize the main logic of the application. The code is written in a way that makes the system easier to manage, especially as features like users, logs, DTR reports, notifications, and archives grow.

## Main Features

### Authentication

- Users log in using email and password.
- Passwords are stored using PHP password hashing.
- Sessions are regenerated after login for safer session handling.
- Users are redirected based on role:
  - Admins go to `views/admin/admin_dashboard.php`.
  - Students go to `views/user/dashboard.php`.
- Archived or inactive accounts are blocked from logging in.
- Logout closes the active activity session and destroys the PHP session.

### Role-Based Access

- Admin-only pages use `require_role('admin')`.
- Student-only pages use `require_role('student')`.
- Shared authentication checks are handled in `helpers/auth_helper.php`.

### Default Admin

The system can create a default administrator if no active admin exists.

Default credentials are configured in `config/app.php`:

- Email: `admin@ojt.local`
- Password: `ChangeMe123!`

These can be changed with environment variables:

- `DEFAULT_ADMIN_NAME`
- `DEFAULT_ADMIN_EMAIL`
- `DEFAULT_ADMIN_PASSWORD`

Change the default password before using the system in production.

### Email Notifications

Account approval emails use SMTP when mail environment variables are configured. For Gmail, create a Gmail App Password and set:

- `MAIL_HOST=smtp.gmail.com`
- `MAIL_PORT=587`
- `MAIL_ENCRYPTION=tls`
- `MAIL_USERNAME=your-gmail-address@gmail.com`
- `MAIL_PASSWORD=your-gmail-app-password`
- `MAIL_FROM=your-gmail-address@gmail.com`
- `MAIL_FROM_NAME=OJT Management System`

If SMTP is not configured, the app falls back to PHP `mail()`. On local Laragon installs, PHP `mail()` often cannot send unless a mail server is configured.

### SLSU Network Guard

`config/network_guard.php` restricts browser access to allowed local or private network IP ranges.

Allowed examples:

- `127.0.0.1`
- `::1`
- `10.0.0.0/16`
- `192.168.0.0/16`
- `172.16.0.0/12`

If the visitor is outside the allowed network, the system returns a `403` access denied response.

### Admin Dashboard

The admin dashboard shows system summary data such as:

- Total students
- Active students
- Total admins
- Pending logs
- Approved logs
- Rejected logs
- Total approved rendered hours
- Recent pending logs
- Recent audit logs

Main file:

- `views/admin/admin_dashboard.php`

### User Management

Admins can:

- Create student and admin accounts.
- Search users by name, email, or student ID.
- Filter users by role and status.
- Edit user name, email, role, and status.
- Archive users instead of permanently deleting them.
- Restore archived users.

Important files:

- `views/admin/user_management.php`
- `views/admin/edit_user.php`
- `views/admin/archive_users.php`
- `controllers/user/create.php`
- `controllers/admin/update_user.php`
- `controllers/user/delete_user.php`
- `controllers/admin/restore_user.php`
- `classes/user.php`

### Archive Users

Deleting a user performs a soft delete.

The system keeps:

- Profile data
- Daily logs
- Timer sessions
- Audit logs
- Archive reason
- Admin who archived the user

Archived users are hidden from active user lists and blocked from login, but their records remain available in the archive view.

### Student Dashboard

Students can view:

- Rendered time
- Timer status
- Daily activity summary
- Recent logs
- DTR-related information

The activity timer starts when the student logs in and is synced while the student uses the system.

Main file:

- `views/user/dashboard.php`

### Activity Session Timer

The system tracks rendered time using the `activity_sessions` table.

Timer behavior:

- A session starts when a user logs in.
- Time is synced while the user is active.
- The session is closed on logout.
- Duration is stored in seconds.
- The user's total rendered seconds are updated in the `users` table.
- Timer data is used for daily logs and DTR reports.

Important functions are in `helpers/auth_helper.php`:

- `start_activity_session()`
- `sync_activity_session_timer()`
- `activity_session_snapshot()`
- `activity_session_seconds_for_date()`
- `close_activity_session()`

### Daily Logs

Students can submit or update one daily log per date.

Daily logs include:

- Log date
- Activity or task done
- Rendered hours
- AM in
- AM out
- PM in
- PM out
- Review status
- Admin comment

When a student saves a log:

1. The timer is synced.
2. Rendered hours for the selected date are calculated.
3. AM/PM attendance fields are derived from activity sessions.
4. The log is inserted or updated.
5. Admins receive a notification.
6. An audit log is recorded.

Important files:

- `views/user/add_log.php`
- `views/user/view_logs.php`
- `controllers/user/save_log.php`
- `helpers/dtr_helper.php`

### Admin Log Review

Admins can review student daily logs.

They can:

- View pending, approved, rejected, or all logs.
- Approve logs.
- Reject logs.
- Add an admin comment.
- Notify the student about the result.

Important files:

- `views/admin/pending_logs.php`
- `controllers/admin/review_log.php`

### DTR Reports

The system builds Daily Time Record reports from daily logs and activity sessions.

Students can:

- View their own DTR.
- Download their DTR as PDF.
- Print their DTR.

Admins can:

- View DTR reports for students.
- Filter reports by month and student.
- Download student DTR reports as PDF.

Important files:

- `views/user/dtr.php`
- `views/user/print_dtr.php`
- `views/admin/dtr_reports.php`
- `controllers/user/download_dtr.php`
- `controllers/admin/download_dtr.php`
- `helpers/dtr_helper.php`
- `helpers/pdf_helper.php`

### Notifications

The notification system supports:

- Student notifications
- Admin notifications
- Role-targeted notifications
- Unread counts
- Recent notification dropdown
- Mark one notification as read
- Mark all notifications as read

Examples:

- Admins are notified when students submit or update logs.
- Students are notified when logs are approved or rejected.
- Users are notified about profile updates.

Important files:

- `helpers/notification_helper.php`
- `controllers/user/notifications.php`

### Audit Logs

Important actions are recorded in `audit_logs`.

Audit entries can include:

- User ID
- Action name
- Details
- IP address
- User agent
- Timestamp

Admins can view audit logs from:

- `views/admin/audit_logs.php`

Audit logging is handled by:

- `audit_log()` in `helpers/auth_helper.php`

### Profile and Account Settings

Students can manage their account details.

Available actions:

- Update personal information
- Change password
- Upload profile picture

Profile picture upload validates file type and size.

Important files:

- `views/user/account_settings.php`
- `controllers/user/update_info.php`
- `controllers/user/change_password.php`
- `controllers/user/update_profile_pic.php`

### Password Reset

Users can request a password reset.

The system stores password reset records with:

- User ID
- Token hash
- Expiration date
- Used date

Important files:

- `views/user/forgot_password.php`
- `views/user/reset_password.php`
- `controllers/user/reset_request.php`
- `controllers/user/reset_submit.php`

### CSRF Protection

Forms use CSRF tokens to reduce cross-site request forgery risk.

Important helper:

- `helpers/csrf_helper.php`

Common functions:

- `csrf_bootstrap()`
- `csrf_token()`
- `csrf_field()`
- `csrf_check()`

### PDF Generation

DTR reports are generated as PDF documents using helper functions.

Important helper:

- `helpers/pdf_helper.php`

Common functions:

- `dtr_pdf_download()`
- `dtr_summary_pdf_download()`

## Database Tables

The database name is:

```text
ojt_final
```

Core tables:

- `users`
- `daily_logs`
- `activity_sessions`
- `audit_logs`
- `notifications`
- `password_resets`

### Table Purposes

`users`

Stores student and administrator accounts, profile data, rendered seconds, status, and archive information.

`daily_logs`

Stores student daily activity logs, rendered hours, attendance fields, review status, and admin comments.

`activity_sessions`

Stores login/logout timer sessions and rendered duration in seconds.

`audit_logs`

Stores important system actions for admin review.

`notifications`

Stores user and role-targeted notifications.

`password_resets`

Stores hashed reset tokens and expiration information.

### Relationships

The phpMyAdmin ERD/Designer relationships are:

- `daily_logs.user_id` references `users.id`
- `daily_logs.reviewed_by` references `users.id`
- `activity_sessions.user_id` references `users.id`
- `audit_logs.user_id` references `users.id`
- `notifications.user_id` references `users.id`
- `password_resets.user_id` references `users.id`
- `users.archived_by` references `users.id`

## How the System Works

### Admin Workflow

1. Admin logs in.
2. Admin dashboard shows system totals and recent activity.
3. Admin creates student or admin users.
4. Students log in and submit daily logs.
5. Admin opens Pending Logs.
6. Admin approves or rejects logs with optional comments.
7. The student receives a notification.
8. Admin can view DTR reports, audit logs, and archived users.

### Student Workflow

1. Student logs in.
2. The activity session timer starts.
3. Student views dashboard and rendered time.
4. Student adds a daily log.
5. The system calculates hours from activity sessions.
6. The log is submitted as Pending.
7. Admin reviews the log.
8. Student receives approval or rejection notification.
9. Student can view or download DTR reports.

### Timer to DTR Flow

1. Login creates or resumes an activity session.
2. Timer sync updates the current session duration.
3. Saving a daily log calculates rendered hours for the selected date.
4. DTR rows are built from daily logs and session attendance fields.
5. PDFs are generated from the DTR rows.

## Project Structure

```text
OJT_FINAL/
  assets/                 Frontend assets and uploads
  classes/                OOP classes such as User and Log
  config/                 App, database, and network configuration
  controllers/            Request handlers for admin and user actions
  docs/                   Extra setup documentation
  helpers/                Shared procedural helpers
  migrations/             SQL migration files
  views/                  Admin and student PHP views
  index.php               Entry redirect file
```

## Setup

1. Place the project in Laragon's web root.

```text
C:\laragon\www\OJT_FINAL
```

2. Start Apache and MySQL in Laragon.

3. Open the system in the browser.

```text
http://localhost/OJT_FINAL
```

4. Log in using the default admin account, or configure your own admin credentials through environment variables.

5. Optional: run the SQL migration files in order against `ojt_final`.

```text
migrations/001_ojt_system_improvements.sql
migrations/002_notifications.sql
migrations/003_timer_archive.sql
```

The `Database` class also creates the core database tables automatically when the application connects.

## Transfer Notes

When transferring the system to another laptop, the application files and database relationships will transfer through this project and the migrations. The exact visual arrangement of the ERD in phpMyAdmin Designer is stored separately in phpMyAdmin's own configuration database.

If the ERD opens but the tables are scattered, run this file in phpMyAdmin SQL:

```text
docs/phpmyadmin_erd_layout.sql
```

After running it, open:

```text
phpMyAdmin -> ojt_final -> Designer
```

The saved page named `ojt_final` will arrange the tables again.

## Security Notes

- Change the default admin password before real use.
- Keep the SLSU network guard enabled for restricted deployment.
- Use HTTPS in production.
- Keep database credentials private.
- Review upload permissions for profile pictures.
- Keep backups before changing schema or deleting records.

## Future OOP Enhancements

The system already follows OOP in its main structure. These future enhancements can make the OOP design even cleaner and easier to expand:

- Move procedural controller logic into controller classes.
- Move helper functions into service classes such as `AuthService`, `DtrService`, `NotificationService`, and `AuditService`.
- Add namespaces and Composer autoloading.
- Use repository classes for database access.
- Add interfaces for services that may change later.
- Keep views focused only on presentation.
