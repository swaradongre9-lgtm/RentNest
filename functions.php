<?php
require_once __DIR__ . "/config.php";

function inr($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/* ---------- CATEGORIES WITH COUNT ---------- */
function getCategoriesWithCounts($conn) {
    $sql = "
        SELECT 
            c.id,
            c.name,              --  FIXED (was slug)
            COUNT(p.id) AS count
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        GROUP BY c.id, c.name
        ORDER BY c.name ASC
    ";

    $result = mysqli_query($conn, $sql);
    $categories = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }

    return $categories;
}



/* ---------- TOTAL PRODUCTS ---------- */
function getTotalProducts($conn) {
    $res = mysqli_query($conn, "SELECT COUNT(*) total FROM products");
    return mysqli_fetch_assoc($res)['total'];
}

/* ---------- PAGINATED PRODUCTS ---------- */
function getProductsPaginated($conn, $limit, $offset) {
    $sql = "
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    return mysqli_fetch_all(mysqli_query($conn,$sql), MYSQLI_ASSOC);
}

/* ---------- CATEGORY PRODUCTS ---------- */
function getProductsByCategoryPaginated($conn, $categoryId, $limit, $offset) {
    $stmt = $conn->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.category_id = ?
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $categoryId, $limit, $offset);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- TOTAL PRODUCTS BY CATEGORY ---------- */
function getTotalProductsByCategory($conn, $categoryId) {
    $stmt = $conn->prepare("SELECT COUNT(*) total FROM products WHERE category_id=?");
    $stmt->bind_param("i", $categoryId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}
