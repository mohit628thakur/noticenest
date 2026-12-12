<?php
/**
 * Database Connection Configuration (PDO)
 * Supports:
 *   1. Render PostgreSQL via DATABASE_URL (automatic schema + admin seed on first boot)
 *   2. MySQL / MariaDB via DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS (XAMPP / cloud MySQL)
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'notice_board');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

function initializePostgresSchemaIfNeeded(PDO $pdo): void
{
    $exists = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
    if ($exists !== null) {
        // Ensure attachment_data column exists on already-initialized databases
        $pdo->exec("ALTER TABLE notices ADD COLUMN IF NOT EXISTS attachment_data BYTEA DEFAULT NULL");
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS departments (
            id SERIAL PRIMARY KEY,
            department_name VARCHAR(100) NOT NULL UNIQUE
        );
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'student' CHECK (role IN ('admin', 'student')),
            department_id INT DEFAULT NULL REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS categories (
            id SERIAL PRIMARY KEY,
            category_name VARCHAR(100) NOT NULL UNIQUE
        );
        CREATE TABLE IF NOT EXISTS notices (
            id SERIAL PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            category_id INT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
            department_id INT NOT NULL DEFAULT 1 REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE,
            attachment VARCHAR(255) DEFAULT NULL,
            attachment_data BYTEA DEFAULT NULL,
            publish_date DATE NOT NULL,
            expiry_date DATE NOT NULL,
            created_by INT NOT NULL REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        INSERT INTO categories (id, category_name) VALUES
            (1, 'Examination'), (2, 'Events'), (3, 'Holidays'),
            (4, 'Admissions'), (5, 'Results'), (6, 'General Announcements')
        ON CONFLICT DO NOTHING;
        INSERT INTO departments (id, department_name) VALUES
            (1, 'All Departments'), (2, 'Computer Science (CSE)'),
            (3, 'Information Technology (IT)'), (4, 'Electronics & Comm. (ECE)'),
            (5, 'Mechanical Engineering (ME)'), (6, 'Civil Engineering (CE)'),
            (7, 'MBA & Management')
        ON CONFLICT DO NOTHING;
        SELECT setval(pg_get_serial_sequence('categories', 'id'), COALESCE((SELECT MAX(id) FROM categories), 1));
        SELECT setval(pg_get_serial_sequence('departments', 'id'), COALESCE((SELECT MAX(id) FROM departments), 1));
    ");

    $adminEmail = getenv('NOTICENEST_ADMIN_EMAIL') ?: 'admin@noticenest.edu';
    $adminPassword = getenv('NOTICENEST_ADMIN_PASSWORD') ?: 'Admin@1234';
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?) ON CONFLICT DO NOTHING');
    $stmt->execute(['System Administrator', $adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT), 'admin']);
}

function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $databaseUrl = getenv('DATABASE_URL');
        try {
            if ($databaseUrl) {
                $parts = parse_url($databaseUrl);
                $host = $parts['host'] ?? 'localhost';
                $port = $parts['port'] ?? 5432;
                $db   = ltrim($parts['path'] ?? '', '/');
                $user = $parts['user'] ?? '';
                $pass = $parts['pass'] ?? '';
                $dsn  = "pgsql:host={$host};port={$port};dbname={$db};sslmode=require";
                $pdo  = new PDO($dsn, $user, $pass, $options);
                initializePostgresSchemaIfNeeded($pdo);
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            }
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            die('Database connection error. Please check config/database.php or environment variables.');
        }
    }

    return $pdo;
}
