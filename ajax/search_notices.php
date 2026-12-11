<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/notices_query.php';

requireAjaxAuth();

$search         = trim($_GET['q'] ?? '');
$categoryId     = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;
$departmentId   = filter_input(INPUT_GET, 'department_id', FILTER_VALIDATE_INT) ?: null;
$includeExpired = isset($_GET['include_expired']) && $_GET['include_expired'] === '1';
$scope          = isset($_GET['scope']) && in_array($_GET['scope'], ['all', 'my_dept', 'my_dept_only', 'general'], true)
    ? $_GET['scope']
    : 'all';
$userDeptId     = !empty($_SESSION['user_department_id']) ? (int) $_SESSION['user_department_id'] : null;

try {
    $notices = fetchFilteredNotices($search, $categoryId, $includeExpired, null, $departmentId, $scope, $userDeptId);
    echo json_encode([
        'success' => true,
        'count'   => count($notices),
        'notices' => $notices,
    ]);
} catch (Throwable $e) {
    error_log('Search notices error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to search notices. Please try again.',
    ]);
}
