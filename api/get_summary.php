<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Get total income, expenses, and balance
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
    SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as balance
    FROM transactions WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$summary = $stmt->fetch();

// Get expenses by category
$stmt = $pdo->prepare("SELECT category, SUM(amount) as total 
    FROM transactions 
    WHERE user_id = ? AND type = 'expense' 
    GROUP BY category");
$stmt->execute([$_SESSION['user_id']]);
$expensesByCategory = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get monthly data (last 6 months)
$monthlyData = [];
$currentDate = new DateTime();
for ($i = 0; $i < 6; $i++) {
    $month = $currentDate->format('Y-m');
    $monthName = $currentDate->format('M');
    
    $stmt = $pdo->prepare("SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
        FROM transactions 
        WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?");
    $stmt->execute([$_SESSION['user_id'], $month]);
    $monthData = $stmt->fetch();
    
    $monthlyData[$monthName] = [
        'income' => $monthData['income'] ? floatval($monthData['income']) : 0,
        'expense' => $monthData['expense'] ? floatval($monthData['expense']) : 0
    ];
    
    $currentDate->modify('-1 month');
}

echo json_encode([
    'success' => true, 
    'summary' => [
        'total_income' => $summary['total_income'] ? floatval($summary['total_income']) : 0,
        'total_expense' => $summary['total_expense'] ? floatval($summary['total_expense']) : 0,
        'balance' => $summary['balance'] ? floatval($summary['balance']) : 0,
        'expense_by_category' => $expensesByCategory,
        'monthly_data' => $monthlyData
    ]
]);
?>