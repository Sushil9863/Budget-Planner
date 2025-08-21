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

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? intval($data['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
    exit;
}

// Verify that the transaction belongs to the user
$stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$transaction = $stmt->fetch();

if (!$transaction) {
    echo json_encode(['success' => false, 'message' => 'Transaction not found']);
    exit;
}

// Delete transaction
$stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
$success = $stmt->execute([$id]);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Transaction deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete transaction']);
}
?>