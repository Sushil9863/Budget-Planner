<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'];
$amount = floatval($_POST['amount']);
$category = $_POST['category'];
$description = trim($_POST['description']);
$date = $_POST['date'];

// Validation
if (!in_array($type, ['income', 'expense'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid transaction type']);
    exit;
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
    exit;
}

if (empty($category)) {
    echo json_encode(['success' => false, 'message' => 'Category is required']);
    exit;
}

if (empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Description is required']);
    exit;
}

if (empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Date is required']);
    exit;
}

// Add transaction
$stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, category, description, date) VALUES (?, ?, ?, ?, ?, ?)");
$success = $stmt->execute([$_SESSION['user_id'], $type, $amount, $category, $description, $date]);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Transaction added successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add transaction']);
}
?>