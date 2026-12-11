# NoticeNest — Online Notice Board Management System

NoticeNest is a simple, responsive, and beginner-friendly **Online Notice Board Management System** built with Core PHP, MySQL, Bootstrap 5, jQuery, and AJAX. It replaces traditional physical notice boards with a centralized digital portal where college administrators can publish notices and students can search, filter, view, and download PDF attachments.

---

## Features

- **Administrator Portal**
  - Secure login with `password_verify()` and session-based role protection.
  - Dashboard overview: Total Notices, Active Notices, Expired Notices, and Total Students.
  - Add, edit, and delete notices (with AJAX deletion).
  - Upload PDF attachments (validated by extension, MIME type, and 5 MB max size).
  - Assign categories and expiration dates.
  - View registered students.

- **Student Portal**
  - Student registration and login.
  - Welcome banner and Latest Announcements section.
  - Live AJAX search by title and category filtering without page reloads.
  - Toggle to include expired notices.
  - Detailed notice view and secure PDF download.

- **Default Notice Categories**
  - Examination, Events, Holidays, Admissions, Results, General Announcements.

---

## Required Software

- **XAMPP** (includes Apache, PHP 8.x+, MySQL / MariaDB, and phpMyAdmin)
- A modern web browser (Chrome, Edge, Firefox, etc.)

---

## Installation & Setup (XAMPP)

### 1. Place Project in `htdocs`
Copy the `noticenest` folder into your XAMPP `htdocs` directory:
```text
C:\xampp\htdocs\noticenest
```
*(Important: Keep the folder name as `noticenest` so all `/noticenest/...` URLs work out of the box.)*

### 2. Start Apache & MySQL
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL**.

### 3. Create Database & Import SQL via phpMyAdmin
1. Open your browser and go to `http://localhost/phpmyadmin`.
2. Click **Import** (or create a database named `notice_board` and select it).
3. Choose the file:
   `noticenest/database/notice_board.sql`
4. Click **Go** / **Import** to create the `notice_board` database, tables (`users`, `categories`, `notices`), and default categories.

### 4. Configure Database Credentials
Open `config/database.php` and verify your MySQL settings (default XAMPP values are pre-configured):
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'notice_board');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 5. Create Default Administrator Account (Seed Script)
Run the secure seed script once to create the default administrator account using `password_hash()`:
- Open in browser: `http://localhost/noticenest/database/seed_admin.php`
- Or via CLI: `php database/seed_admin.php`

*(Optional: Set `NOTICENEST_ADMIN_EMAIL` and `NOTICENEST_ADMIN_PASSWORD` environment variables before running the seed script, or delete `database/seed_admin.php` after setup.)*

### 6. Run the Application
Open your browser and visit:
```text
http://localhost/noticenest/
```

---

## Default Admin Login Credentials

- **Email:** `admin@noticenest.edu`
- **Password:** `Admin@1234`

*(Change the password or remove `database/seed_admin.php` before deploying to a live server.)*

---

## Project Structure

```text
noticenest/
├── index.php
├── login.php
├── register.php
├── logout.php
├── download.php
├── README.md
├── admin/
│   ├── dashboard.php
│   ├── add_notice.php
│   ├── manage_notices.php
│   ├── edit_notice.php
│   ├── students.php
│   └── includes/
│       ├── header.php
│       ├── sidebar.php
│       └── footer.php
├── student/
│   ├── dashboard.php
│   ├── notice_details.php
│   └── includes/
│       ├── header.php
│       └── footer.php
├── ajax/
│   ├── search_notices.php
│   ├── filter_notices.php
│   └── delete_notice.php
├── config/
│   ├── database.php
│   ├── auth.php
│   ├── upload.php
│   └── notices_query.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   └── images/
├── uploads/
│   └── notices/
└── database/
    ├── notice_board.sql
    └── seed_admin.php
```
