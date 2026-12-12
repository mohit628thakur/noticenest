# DBMS MINI PROJECT

**Session:** July – Dec 2026  
**Project Title:** NoticeNest — Online Notice Board Management System

---

| Project Information | Details |
| :--- | :--- |
| **Course** | Database Management Systems (DBMS) |
| **Student Team** | Mohit Thakur (0827CS241155) and Mayank Singh Thakur (0827CS241148) |
| **Platform** | MariaDB 11.4 / MySQL, Core PHP 8.3 (PDO), HTML5, CSS3, Bootstrap 5, jQuery & AJAX |
| **Live Link** | https://noticenest-z00p.onrender.com |

---

## 1. Problem Statement and Objectives

Traditional physical notice boards in colleges and educational institutions are difficult to search, easily overcrowded, inaccessible to students off-campus, and prone to outdated or missing circulars. Students often miss important department-specific announcements, examination schedules, or event updates.

**NoticeNest** replaces physical notice boards with a centralized, normalized relational database and web application where administrators publish categorized, department-targeted notices with PDF attachments and students can search, filter, view, and download them in real time.

**Objectives:**
- Maintain accurate master records for users (administrators and students), notice categories, and academic departments.
- Allow administrators to create, edit, and delete notices with PDF attachments and expiration dates.
- Enable students to select their department and filter between department-specific and general campus notices.
- Enforce referential integrity, unique constraints, and password hashing (`password_hash()` / `password_verify()`).
- Demonstrate SQL constraints, multi-table `JOIN`s, `GROUP BY` aggregation, parameterized prepared statements, and AJAX-driven retrieval.

---

## 2. Functional Scope and Modules

| Module | Expected Implementation / Demonstration |
| :--- | :--- |
| **Authentication & Role Management** | Student registration with department selection; Admin & Student login using `password_verify()`; session-based role protection (`requireAuth()`, `requireAjaxAuth()`). |
| **Notice Management (Admin CRUD)** | Add, edit, and AJAX-delete notices; assign category and department; set publish and expiry dates; upload, replace, or remove validated PDF attachments (max 5 MB). |
| **Student Portal & Department Feed** | Welcome banner with department preference selector (`My Department`); quick feed filters (*All Notices*, *My Dept + General*, *My Dept Only*, *General Notices*); live AJAX search and category/department filters; full notice details and secure PDF download. |
| **Reports & Admin Dashboard** | Live summary cards (Total Notices, Active Notices, Expired Notices, Total Students), category-wise notice breakdown, interactive Notices Explorer with Quick View modal, and Student List. |

---

## 3. Business Rules and Assumptions

1. Every user has a unique `email` and a `role` (`'admin'` or `'student'`).
2. Public registration (`register.php`) strictly creates `'student'` accounts and requires selecting an academic department (`id > 1`). Administrator accounts are provisioned securely via `database/seed_admin.php`.
3. Every notice belongs to exactly one category (`categories.id`), one target department (`departments.id`, defaulting to `1` = *All Departments* for general notices), and one creator (`users.id`).
4. Active vs. expired status is derived dynamically by comparing `notices.expiry_date` with `CURDATE()` (`expiry_date >= CURDATE()` is Active; `expiry_date < CURDATE()` is Expired), avoiding inconsistent stored status flags.
5. Server-side validation rejects notices where `expiry_date < publish_date` and rejects non-PDF or oversized (> 5 MB) file uploads.

---

## 4. ER Diagram and Cardinality

```mermaid
erDiagram
    CATEGORIES {
        int id PK
        varchar category_name UK
    }
    DEPARTMENTS {
        int id PK
        varchar department_name UK
    }
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        int department_id FK
        timestamp created_at
    }
    NOTICES {
        int id PK
        varchar title
        text description
        int category_id FK
        int department_id FK
        varchar attachment
        date publish_date
        date expiry_date
        int created_by FK
        timestamp created_at
    }

    CATEGORIES ||--o{ NOTICES : "categorizes (1:N)"
    DEPARTMENTS ||--o{ NOTICES : "targets (1:N)"
    DEPARTMENTS ||--o{ USERS : "enrolls (1:N)"
    USERS ||--o{ NOTICES : "publishes (1:N)"
```

*Figure 1. Logical ER representation (`PK` = primary key, `FK` = foreign key, `UK` = unique key). Relationship `1 : N` indicates one-to-many.*

### Table 1. Relationship and Cardinality

| Relationship | Cardinality | Interpretation |
| :--- | :---: | :--- |
| `CATEGORIES → NOTICES` | `1 : N` | One category classifies zero or more notices. |
| `DEPARTMENTS → NOTICES` | `1 : N` | One department (or *All Departments*) is targeted by zero or more notices. |
| `DEPARTMENTS → USERS` | `1 : N` | One department has zero or more enrolled students. |
| `USERS → NOTICES` | `1 : N` | One administrator may publish many notices over time. |

---

## 5. ER-to-Relational Conversion

Each strong entity (`users`, `categories`, `departments`, `notices`) becomes a relational table with an auto-incrementing unsigned integer primary key. For every `1 : N` relationship, the primary key of the "1" side is placed as a foreign key on the "N" side (`notices.category_id`, `notices.department_id`, `notices.created_by`, and `users.department_id`).

### Table 2. Tables & Keys

| Entity / Table | Primary Key | Foreign Keys | Important Constraints |
| :--- | :--- | :--- | :--- |
| `users` | `id` | `department_id → departments(id)` | `email` UNIQUE; `role` ENUM(`'admin'`, `'student'`) |
| `categories` | `id` | — | `category_name` UNIQUE |
| `departments` | `id` | — | `department_name` UNIQUE |
| `notices` | `id` | `category_id → categories(id)`; `department_id → departments(id)`; `created_by → users(id)` | `NOT NULL` on title, description, dates; indexed on `(publish_date, expiry_date)` |

---

## 6. Normalization Rationale

The database schema satisfies **Third Normal Form (3NF)**:
- **1NF (First Normal Form):** All attributes are atomic (single-valued columns; no repeating groups or comma-separated department lists).
- **2NF (Second Normal Form):** Every table uses a single-column surrogate primary key (`id`), eliminating any possibility of partial functional dependency.
- **3NF (Third Normal Form):** Category names, department names, and author names are stored only once in `categories`, `departments`, and `users` rather than being duplicated in `notices`. Active/expired notice status is computed dynamically from `expiry_date` and `CURDATE()`, preventing update anomalies.

---

## 7. Relational Schema and Implementation (MySQL / MariaDB)

```sql
CREATE DATABASE IF NOT EXISTS `notice_board`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `notice_board`;

CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`department_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'student') NOT NULL DEFAULT 'student',
  `department_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_department` (`department_id`),
  CONSTRAINT `fk_users_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `publish_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notices_category` (`category_id`),
  KEY `idx_notices_department` (`department_id`),
  KEY `idx_notices_created_by` (`created_by`),
  KEY `idx_notices_dates` (`publish_date`, `expiry_date`),
  CONSTRAINT `fk_notices_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_notices_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_notices_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 8. Test Data for Live Demonstration

```sql
-- Default Categories
INSERT IGNORE INTO `categories` (`id`, `category_name`) VALUES
  (1, 'Examination'), (2, 'Events'), (3, 'Holidays'),
  (4, 'Admissions'), (5, 'Results'), (6, 'General Announcements');

-- Default Departments
INSERT IGNORE INTO `departments` (`id`, `department_name`) VALUES
  (1, 'All Departments'), (2, 'Computer Science (CSE)'),
  (3, 'Information Technology (IT)'), (4, 'Electronics & Comm. (ECE)'),
  (5, 'Mechanical Engineering (ME)'), (6, 'Civil Engineering (CE)'),
  (7, 'MBA & Management');

-- Sample Notice
INSERT INTO `notices`
  (`title`, `description`, `category_id`, `department_id`, `attachment`, `publish_date`, `expiry_date`, `created_by`)
VALUES
  ('Semester Exam Schedule 2026', 'End semester exams begin next month.', 1, 1, NULL, '2026-12-10', '2026-12-24', 1);
```

**Integrity Checks to Demonstrate:**
- Inserting a duplicate `email` into `users` fails due to `uq_users_email` (`UNIQUE`).
- Inserting a notice with a non-existent `category_id`, `department_id`, or `created_by` fails due to `FOREIGN KEY` constraints.
- Submitting `expiry_date < publish_date` or a non-PDF upload is rejected by server-side PHP validation before reaching SQL execution.
- All queries use PDO prepared statements (`?` placeholders) to prevent SQL injection.

---

## 9. CRUD Implementation and Transaction Workflow

| Operation | SQL Demonstration |
| :--- | :--- |
| **Create** | `INSERT INTO notices (title, description, category_id, department_id, attachment, publish_date, expiry_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?);` |
| **Read** | `SELECT n.*, c.category_name, d.department_name, u.name AS author_name FROM notices n INNER JOIN categories c ON n.category_id = c.id INNER JOIN departments d ON n.department_id = d.id INNER JOIN users u ON n.created_by = u.id WHERE n.title LIKE ?;` |
| **Update** | `UPDATE notices SET title = ?, description = ?, category_id = ?, department_id = ?, attachment = ?, publish_date = ?, expiry_date = ? WHERE id = ?;` |
| **Delete** | `DELETE FROM notices WHERE id = ?;` *(also deletes the associated PDF file from `uploads/notices/` via `deleteNoticePdf()`)* |

---

## 10. Secure Notice Publishing and PDF Upload Workflow

When an administrator submits `admin/add_notice.php`:
1. **Authentication & CSRF Check:** `requireAuth('admin')` verifies the admin session and `verifyCsrfToken()` validates the form token.
2. **Referential Validation:** Server verifies that `category_id` exists in `categories` and `department_id` exists in `departments`, and that `expiry_date >= publish_date`.
3. **PDF Validation (`handlePdfUpload()`):** Checks `UPLOAD_ERR_OK`, enforces `MAX_PDF_SIZE_BYTES` (5 MB), checks `.pdf` extension, and verifies `application/pdf` MIME type via `finfo`.
4. **Parameterized Insert & Redirect:** Inserts the notice via PDO prepared statement and redirects cleanly to `admin/manage_notices.php`.

---

## 11. Student Department Feed & AJAX Retrieval

Students can filter notices without page reloads via `ajax/search_notices.php` and `ajax/filter_notices.php`, both backed by `fetchFilteredNotices()` in `config/notices_query.php`:

```sql
SELECT n.id, n.title, n.description, n.category_id, n.department_id, n.attachment,
       n.publish_date, n.expiry_date, n.created_at,
       c.category_name, d.department_name, u.name AS author_name,
       (n.expiry_date < CURDATE()) AS is_expired
FROM notices n
INNER JOIN categories c ON n.category_id = c.id
INNER JOIN departments d ON n.department_id = d.id
INNER JOIN users u ON n.created_by = u.id
WHERE n.expiry_date >= CURDATE()
  AND n.department_id IN (?, 1) -- 'My Dept + General' feed mode
ORDER BY n.publish_date DESC, n.created_at DESC;
```

**Core Application Functions:** `getDBConnection()`, `requireAuth()`, `requireAjaxAuth()`, `handlePdfUpload()`, `deleteNoticePdf()`, `fetchFilteredNotices()`.  
*Flow:* `UI Input / Filter Pill → jQuery AJAX Request → PHP Validation & Auth → Parameterized SQL Query → JSON Response → Dynamic DOM Update / Alert`.

---

## 12. Reporting: SQL Queries and Expected Output

### Report A — Admin Dashboard Summary Counts
```sql
SELECT
  (SELECT COUNT(*) FROM notices) AS total_notices,
  (SELECT COUNT(*) FROM notices WHERE expiry_date >= CURDATE()) AS active_notices,
  (SELECT COUNT(*) FROM notices WHERE expiry_date < CURDATE()) AS expired_notices,
  (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_students;
```

### Report B — Category-Wise Notice Distribution (`LEFT JOIN` + `GROUP BY`)
```sql
SELECT c.id, c.category_name, COUNT(n.id) AS notice_count
FROM categories c
LEFT JOIN notices n ON n.category_id = c.id
GROUP BY c.id, c.category_name
ORDER BY c.id ASC;
```

### Report C — Student Department & Category Filtered Report (Parameterized)
```sql
SELECT n.id, n.title, c.category_name, d.department_name, n.publish_date, n.expiry_date
FROM notices n
INNER JOIN categories c ON n.category_id = c.id
INNER JOIN departments d ON n.department_id = d.id
WHERE n.category_id = ? AND n.department_id IN (?, 1)
ORDER BY n.publish_date DESC;
```

---

## 13. Verification / Testing Checklist

| Test Case | Expected Outcome | Verified Status |
| :--- | :--- | :---: |
| Student registration with department | New student inserted into `users` with hashed password & `department_id`; redirects to `login.php`. | Passed |
| Admin & Student login | `password_verify()` authenticates and routes to role-specific dashboard. | Passed |
| Add & Edit Notice (`admin/add_notice.php`, `edit_notice.php`) | Notice saved/updated in `notices` and redirects cleanly to `manage_notices.php`. | Passed |
| AJAX Delete Notice (`ajax/delete_notice.php`) | Notice removed from DB and table row removed without page reload. | Passed |
| Live Search & Category/Department Filters | `search_notices.php` and `filter_notices.php` return HTTP 200 JSON and update cards/rows dynamically. | Passed |
| Student Department Feed (`My Dept + General`, `My Dept Only`, `General Notices`) | Dynamically filters notices by student's saved `department_id` and `All Departments` (`1`). | Passed |
| Duplicate Email / Invalid Foreign Key | Rejected by `UNIQUE` and `FOREIGN KEY` constraints; referential integrity preserved. | Passed |

---

## 14. Expert Evaluation: Five-Minute Demonstration

1. **ER Diagram & Cardinality (1 min):** Present Figure 1 and explain `1 : N` links across `categories`, `departments`, `users`, and `notices`.
2. **Tables, Keys & 3NF (1 min):** Show `notice_board.sql` constraints (`PRIMARY KEY`, `UNIQUE`, `FOREIGN KEY`) and sample rows in MariaDB/phpMyAdmin.
3. **CRUD & Role-Based Workflows (2 min):** Log in as Admin (`admin@noticenest.edu`), add/edit/Quick-View/AJAX-delete a notice; register/log in as Student and test `My Dept + General` and live search.
4. **Reporting & Q&A (1 min):** Show Admin Dashboard stat counts, category-wise breakdown, and answer questions on 3NF and referential integrity.

---

## 15. Project Implementation Evidence

*Replace each placeholder below with a screenshot captured from your running **NoticeNest** application (`http://localhost/noticenest/`).*

- **Figure 2 — Application Modules / Admin Dashboard:** Capture `http://localhost/noticenest/admin/dashboard.php` showing sidebar navigation (*Dashboard*, *Manage Notices*, *Add New Notice*, *Student List*, *Logout*), summary stat cards, category pills, and *Notices Explorer*.
- **Figure 3 — CRUD Operations:** Capture `http://localhost/noticenest/admin/add_notice.php` and `manage_notices.php` showing notice creation/editing, department selection, and AJAX delete confirmation.
- **Figure 4 — Authentication & Institute Login Page:** Capture `http://localhost/noticenest/login.php` (with the HD Acropolis campus banner) and `register.php` (student registration with department selection).
- **Figure 5 — Student Dashboard, Search & Department Feed:** Capture `http://localhost/noticenest/student/dashboard.php` and `notice_details.php` showing *My Dept + General*, category/department filters, and notice cards.

---

## 16. Project Team Photograph and Details

*Insert a clear group photograph of all team members here (**Figure 6 — Group photograph**) before final submission.*

| Enrollment No. | Student Name | Sign |
| :--- | :--- | :--- |
| 0827CS241155 | Mohit Thakur | |
| 0827CS241148 | Mayank Singh Thakur | |

---

## PO / PSO Mapping — NoticeNest (Online Notice Board Management System)

| Activity / Module | PO / PSO Addressed |
| :--- | :--- |
| Requirement Analysis and Problem Identification | PO1, PO2, PSO2 |
| ER Diagram and Database Design | PO1, PO2, PO3, PSO3 |
| ER-to-Relational Schema Conversion | PO1, PO2, PO3, PSO3 |
| SQL Tables and Constraints (`users`, `categories`, `departments`, `notices`) | PO1, PO3, PO5, PSO1, PSO3 |
| Admin & Student Role Management | PO3, PO5, PSO2 |
| Notice CRUD Operations & PDF Handling | PO1, PO3, PO5, PSO1 |
| Department-Wise & Category Feed Filtering | PO2, PO3, PO5, PSO3 |
| Live AJAX Search, Dashboard Stats & Reporting | PO2, PO4, PO5, PSO2 |
| Testing and Validation | PO2, PO4, PSO3 |
| Team Collaboration and Documentation | PO8, PO9, PSO2 |
