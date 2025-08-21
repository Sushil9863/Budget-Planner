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

$category = $_POST['category'];
$amount = floatval($_POST['amount']);
$month = $_POST['month'];

// Validation
if (empty($category)) {
    echo json_encode(['success' => false, 'message' => 'Category is required']);
    exit;
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
    exit;
}

if (empty($month)) {
    echo json_encode(['success' => false, 'message' => 'Month is required']);
    exit;
}

// Check if budget already exists for this category and month
$stmt = $pdo->prepare("SELECT id FROM budgets WHERE user_id = ? AND category = ? AND month_year = ?");
$stmt->execute([$_SESSION['user_id'], $category, $month]);

if ($stmt->rowCount() > 0) {
    // Update existing budget
    $stmt = $pdo->prepare("UPDATE budgets SET amount = ? WHERE user_id = ? AND category = ? AND month_year = ?");
    $success = $stmt->execute([$amount, $_SESSION['user_id'], $category, $month]);
} else {
    // Insert new budget
    $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category, amount, month_year) VALUES (?, ?, ?, ?)");
    $success = $stmt->execute([$_SESSION['user_id'], $category, $amount, $month]);
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Budget set successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to set budget']);
}
?>