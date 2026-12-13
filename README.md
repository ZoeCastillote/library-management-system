# STI eLM Library Management System

A PHP 8+ / MySQL web application for student borrowers and administrator-librarians. It uses MySQLi prepared statements, password hashing, session-based role checks, CSRF tokens, and the STI blue/yellow theme.

## 1. Requirements

- PHP 8.0 or newer with `mysqli` enabled
- MySQL 5.7+ or MariaDB 10.4+
- Apache, Nginx, XAMPP, Laragon, or another PHP-capable web server
- PHP's `mysqlnd` driver for `mysqli_stmt_get_result()`

## 2. Install the database

1. Start the web server and MySQL service.
2. Open phpMyAdmin or a MySQL client.
3. Import `database.sql`. It creates the `library_management` database and its five application tables.

## 3. Configure the connection

The default local settings in `config/db.php` are:

- Host: `127.0.0.1`
- User: `root`
- Password: empty
- Database: `library_management`
- Port: `3306`

For a different setup, define the environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, and `DB_PORT`. Set `APP_BASE_URL` to the folder URL where the project is hosted. The default is `/library-management-system`. `APP_TIMEZONE` defaults to `Asia/Manila`; set it to match your institution and database server.

Example: place the project folder at `htdocs/library-management-system`, then open `http://localhost/library-management-system/auth/register.php`.

## 4. Create the first administrator

1. Register an account through the student registration page.
2. In phpMyAdmin or a MySQL client, promote that account using its email address:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your-admin-email@example.com';
```

3. Sign out and sign in again. The account will now open the administrator dashboard.

Public registration always creates a `student` account. Do not expose administrator promotion to public users.

## 5. Use the system

- Students register, sign in, request available books, view their borrowings, and submit appointment requests.
- Administrators add/edit/archive catalog books, approve/reject borrowing requests, process returns, manage appointments, view reports, and update library settings.
- The default borrowing period is 14 days. The administrator can change the period under Settings; the overdue fine is `DAILY_FINE_RATE` (₱15.00 per day) in `config/db.php`.

## 6. Deployment notes

- Use a dedicated database account with only the permissions the app needs; do not use the MySQL root account in production.
- Set a strong database password, enable HTTPS, and set `APP_BASE_URL` to the exact public path.
- Keep `config/db.php` outside public web access where possible, or deny direct web access to the `config/` directory at the web-server level.
- Configure PHP error logging and keep display errors disabled in production.
- Back up the database regularly. Review institutional privacy, retention, and fine policies before using real student records.

This project is a complete academic implementation, but production deployment still requires environment-specific hardening, operational testing, and a security review.
