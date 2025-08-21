<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;
$category = isset($_GET['category']) ? $_GET['category'] : null;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : null;

$query = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if ($startDate) {
    $query .= " AND date >= ?";
    $params[] = $startDate;
}

if ($endDate) {
    $query .= " AND date <= ?";
    $params[] = $endDate;
}

if ($category) {
    $query .= " AND category = ?";
    $params[] = $category;
}

$query .= " ORDER BY date DESC, created_at DESC";

if ($limit) {
    $query .= " LIMIT ?";
    $params[] = $limit;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

echo json_encode(['success' => true, 'transactions' => $transactions]);
?>