<?php
/**
 * Shared Report Query Helper (MySQL / MariaDB & PostgreSQL compatible)
 */
require_once __DIR__ . '/database.php';

/**
 * Fetch notices for monthly report generation.
 *
 * @param string $mode 'single_month' | 'previous_months' | 'all'
 * @param string $month 'YYYY-MM'
 * @param int|null $categoryId
 * @param int|null $departmentId
 * @return array{rows: array, label: string}
 */
function fetchMonthlyReportData(string $mode, string $month, ?int $categoryId = null, ?int $departmentId = null): array
{
    $pdo = getDBConnection();

    $sql = 'SELECT n.id, n.title, n.description, c.category_name, d.department_name,
                   u.name AS author_name, n.publish_date, n.expiry_date, n.attachment,
                   CASE WHEN n.expiry_date < CURRENT_DATE THEN 1 ELSE 0 END AS is_expired
            FROM notices n
            INNER JOIN categories c ON n.category_id = c.id
            INNER JOIN departments d ON n.department_id = d.id
            INNER JOIN users u ON n.created_by = u.id
            WHERE 1=1';
    $params = [];

    if ($mode === 'single_month' && preg_match('/^\d{4}-\d{2}$/', $month)) {
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));
        $sql .= ' AND n.publish_date >= ? AND n.publish_date <= ?';
        $params[] = $startDate;
        $params[] = $endDate;
        $label = date('F Y', strtotime($startDate));
    } elseif ($mode === 'previous_months') {
        $firstOfCurrentMonth = date('Y-m-01');
        $sql .= ' AND n.publish_date < ?';
        $params[] = $firstOfCurrentMonth;
        $label = 'All Previous Months (Before ' . date('F Y') . ')';
    } else {
        $label = 'All Published Notices';
    }

    if ($categoryId !== null && $categoryId > 0) {
        $sql .= ' AND n.category_id = ?';
        $params[] = $categoryId;
    }

    if ($departmentId !== null && $departmentId > 0) {
        $sql .= ' AND n.department_id = ?';
        $params[] = $departmentId;
    }

    $sql .= ' ORDER BY n.publish_date DESC, n.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return [
        'rows'  => $stmt->fetchAll(),
        'label' => $label,
    ];
}
