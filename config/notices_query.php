<?php
/**
 * Shared Notice Query Helper for Student Dashboard & AJAX Endpoints
 */

require_once __DIR__ . '/database.php';

/**
 * Fetch notices filtered by search title, category, department, and status.
 *
 * @param string $search
 * @param int|null $categoryId
 * @param bool $includeExpired
 * @param string|null $status Optional explicit status filter: 'active', 'expired', or 'all'
 * @param int|null $departmentId Optional department filter
 * @return array
 */
function fetchFilteredNotices(
    string $search = '',
    ?int $categoryId = null,
    bool $includeExpired = false,
    ?string $status = null,
    ?int $departmentId = null,
    string $scope = 'all',
    ?int $userDepartmentId = null
): array {
    $pdo = getDBConnection();

    $sql = 'SELECT n.id, n.title, n.description, n.category_id, n.department_id, n.attachment,
                   n.publish_date, n.expiry_date, n.created_at,
                   c.category_name, d.department_name, u.name AS author_name,
                   CASE WHEN n.expiry_date < CURRENT_DATE THEN 1 ELSE 0 END AS is_expired
            FROM notices n
            INNER JOIN categories c ON n.category_id = c.id
            INNER JOIN departments d ON n.department_id = d.id
            INNER JOIN users u ON n.created_by = u.id
            WHERE 1=1';

    $params = [];

    $effectiveStatus = $status ?? ($includeExpired ? 'all' : 'active');
    if ($effectiveStatus === 'active') {
        $sql .= ' AND n.expiry_date >= CURRENT_DATE';
    } elseif ($effectiveStatus === 'expired') {
        $sql .= ' AND n.expiry_date < CURRENT_DATE';
    }

    if ($search !== '') {
        $sql .= ' AND LOWER(n.title) LIKE LOWER(?)';
        $params[] = '%' . $search . '%';
    }

    if ($categoryId !== null && $categoryId > 0) {
        $sql .= ' AND n.category_id = ?';
        $params[] = $categoryId;
    }

    if ($departmentId !== null && $departmentId > 0) {
        $sql .= ' AND n.department_id = ?';
        $params[] = $departmentId;
    } elseif ($scope === 'general') {
        $sql .= ' AND n.department_id = 1';
    } elseif ($scope === 'my_dept' && $userDepartmentId !== null && $userDepartmentId > 1) {
        $sql .= ' AND n.department_id IN (?, 1)';
        $params[] = $userDepartmentId;
    } elseif ($scope === 'my_dept_only' && $userDepartmentId !== null && $userDepartmentId > 1) {
        $sql .= ' AND n.department_id = ?';
        $params[] = $userDepartmentId;
    }

    $sql .= ' ORDER BY n.publish_date DESC, n.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}
