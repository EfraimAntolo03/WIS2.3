<?php
/**
 * Shared Pagination Functions
 * Eliminates duplication across multiple files
 */

/**
 * Get paginated results
 * @param string $query Base query (without LIMIT/OFFSET, but can include ORDER BY)
 * @param array $params Query parameters
 * @param int $page Current page
 * @param int $perPage Items per page
 * @return array ['items' => array, 'totalItems' => int, 'totalPages' => int, 'page' => int]
 */
function getPaginatedResults($query, $params, $page = 1, $perPage = 10) {
    global $pdo;
    
    // Extract WHERE clause and build count query
    // Simple approach: count all rows matching the WHERE clause
    $countQuery = preg_replace('/SELECT.*?FROM/i', 'SELECT COUNT(*) FROM', $query);
    $countQuery = preg_replace('/ORDER BY.*$/i', '', $countQuery);
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalItems = (int)$countStmt->fetchColumn();
    
    // Calculate pagination
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    // Get paginated results
    $paginatedQuery = "$query LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($paginatedQuery);
    
    // Bind parameters
    $bindIndex = 1;
    foreach ($params as $param) {
        $stmt->bindValue($bindIndex, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $bindIndex++;
    }
    
    // Bind LIMIT and OFFSET
    $stmt->bindValue($bindIndex, $perPage, PDO::PARAM_INT);
    $bindIndex++;
    $stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $items = $stmt->fetchAll();
    
    return [
        'items' => $items,
        'totalItems' => $totalItems,
        'totalPages' => $totalPages,
        'page' => $page
    ];
}

/**
 * Render pagination controls
 * @param int $page Current page
 * @param int $totalPages Total pages
 * @param array $baseParams Base URL parameters
 * @param string $pageParamName Page parameter name (default: 'page')
 * @return string HTML for pagination
 */
function renderPagination($page, $totalPages, $baseParams = [], $pageParamName = 'page') {
    if ($totalPages <= 1) {
        return '';
    }
    
    $html = '<div class="d-flex justify-content-end mt-4 pagination-wrap align-items-center">';
    
    // Previous button
    if ($page > 1) {
        $prevParams = array_merge($baseParams, [$pageParamName => $page - 1]);
        $html .= '<a href="?' . http_build_query($prevParams) . '" class="btn pagination-prev me-2" role="button" aria-label="Previous page">&laquo; Previous</a>';
    } else {
        $html .= '<button class="btn pagination-prev me-2" disabled aria-disabled="true">&laquo; Previous</button>';
    }
    
    // Page indicator
    $html .= '<div class="page-center text-center mx-2">';
    $html .= '<span class="page-indicator" aria-live="polite" aria-atomic="true">' . $page . '</span>';
    $html .= '</div>';
    
    // Next button
    if ($page < $totalPages) {
        $nextParams = array_merge($baseParams, [$pageParamName => $page + 1]);
        $html .= '<a href="?' . http_build_query($nextParams) . '" class="btn pagination-next ms-2" role="button" aria-label="Next page">Next &raquo;</a>';
    } else {
        $html .= '<button class="btn pagination-next ms-2" disabled aria-disabled="true">Next &raquo;</button>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?>

