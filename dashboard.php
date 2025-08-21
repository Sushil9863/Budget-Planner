<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get user info with error handling
$user = null;
try {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // User not found, redirect to login
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    // Handle database error
    error_log("Database error: " . $e->getMessage());
    $user = ['username' => 'User'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Budget Planner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .span-item {
            color: #b0afb1ff;
        }
        .chart-container {
            position: relative;
            height: 250px;
            width: 100%;
        }
    </style>
</head>
<body class="bg-gray-900 min-h-screen">
    <header class="bg-gray-800 shadow-lg">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-purple-400">Budget Planner</h1>
            <div class="flex items-center space-x-4">
                <span class="text-gray-300">Welcome, <?php echo htmlspecialchars($user['username'] ?? 'User'); ?></span>
                <a href="api/logout.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md">Logout</a>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-4 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column - Input Forms -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Add Transaction Form -->
                <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
                    <h2 class="text-xl font-semibold text-purple-300 mb-4">Add Transaction</h2>
                    <form id="transactionForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Type</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type" value="income" checked class="text-purple-500">
                                    <span class="span-item ml-2">Income</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type" value="expense" class="text-purple-500">
                                    <span class="span-item ml-2">Expense</span>
                                </label>
                            </div>
                        </div>
                        <div>
                            <label for="amount" class="block text-sm font-medium text-gray-300 mb-1">Amount</label>
                            <input type="number" id="amount" step="0.01" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p id="amountError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="category" class="block text-sm font-medium text-gray-300 mb-1">Category</label>
                            <select id="category" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="">Select Category</option>
                                <!-- Income Categories -->
                                <option value="salary" class="type-income">Salary</option>
                                <option value="freelance" class="type-income">Freelance</option>
                                <option value="investment" class="type-income">Investment</option>
                                <option value="gift" class="type-income">Gift</option>
                                <option value="other_income" class="type-income">Other Income</option>
                                <!-- Expense Categories -->
                                <option value="housing" class="type-expense">Housing</option>
                                <option value="utilities" class="type-expense">Utilities</option>
                                <option value="food" class="type-expense">Food</option>
                                <option value="transportation" class="type-expense">Transportation</option>
                                <option value="entertainment" class="type-expense">Entertainment</option>
                                <option value="healthcare" class="type-expense">Healthcare</option>
                                <option value="other_expense" class="type-expense">Other Expense</option>
                            </select>
                            <p id="categoryError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-300 mb-1">Description</label>
                            <input type="text" id="description" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p id="descriptionError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="date" class="block text-sm font-medium text-gray-300 mb-1">Date</label>
                            <input type="date" id="date" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p id="dateError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <button type="submit" 
                            class="w-full bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-md transition duration-200">
                            Add Transaction
                        </button>
                    </form>
                </div>

                <!-- Set Budget Form -->
                <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
                    <h2 class="text-xl font-semibold text-purple-300 mb-4">Set Monthly Budget</h2>
                    <form id="budgetForm" class="space-y-4">
                        <div>
                            <label for="budgetCategory" class="block text-sm font-medium text-gray-300 mb-1">Category</label>
                            <select id="budgetCategory" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="">Select Category</option>
                                <option value="housing">Housing</option>
                                <option value="utilities">Utilities</option>
                                <option value="food">Food</option>
                                <option value="transportation">Transportation</option>
                                <option value="entertainment">Entertainment</option>
                                <option value="healthcare">Healthcare</option>
                                <option value="other_expense">Other Expense</option>
                            </select>
                            <p id="budgetCategoryError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="budgetAmount" class="block text-sm font-medium text-gray-300 mb-1">Budget Amount</label>
                            <input type="number" id="budgetAmount" step="0.01" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p id="budgetAmountError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <div>
                            <label for="budgetMonth" class="block text-sm font-medium text-gray-300 mb-1">Month</label>
                            <input type="month" id="budgetMonth" required 
                                class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p id="budgetMonthError" class="text-red-400 text-sm mt-1 hidden"></p>
                        </div>
                        <button type="submit" 
                            class="w-full bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-md transition duration-200">
                            Set Budget
                        </button>
                    </form>
                </div>
            </div>

            <!-- Middle Column - Summary and Transactions -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Financial Summary -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
                        <h3 class="text-sm font-medium text-gray-400">Total Income</h3>
                        <p class="text-2xl font-bold text-green-400" id="totalIncome">$0.00</p>
                    </div>
                    <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
                        <h3 class="text-sm font-medium text-gray-400">Total Expenses</h3>
                        <p class="text-2xl font-bold text-red-400" id="totalExpense">$0.00</p>
                    </div>
                    <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
                        <h3 class="text-sm font-medium text-gray-400">Balance</h3>
                        <p class="text-2xl font-bold text-blue-400" id="balance">$0.00</p>
                    </div>
                </div>

                <!-- Charts -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
                        <h3 class="text-lg font-semibold text-purple-300 mb-4 text-center">Expense Distribution</h3>
                        <div class="chart-container">
                            <canvas id="expenseChart"></canvas>
                        </div>
                    </div>
                    <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
                        <h3 class="text-lg font-semibold text-purple-300 mb-4 text-center">Income vs Expenses</h3>
                        <div class="chart-container">
                            <canvas id="incomeExpenseChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Transactions List -->
                <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-semibold text-purple-300">Recent Transactions</h2>
                        <button id="toggleFilters" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1 rounded-md text-sm">
                            Show Filters
                        </button>
                    </div>
                    
                    <!-- Filter Section (Initially Hidden) -->
                    <div id="filterSection" class="mb-4 p-4 bg-gray-700 rounded-lg hidden">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Start Date</label>
                                <input type="date" id="filterStartDate" class="w-full bg-gray-600 border border-gray-500 rounded-md py-2 px-3 text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">End Date</label>
                                <input type="date" id="filterEndDate" class="w-full bg-gray-600 border border-gray-500 rounded-md py-2 px-3 text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Category</label>
                                <select id="filterCategory" class="w-full bg-gray-600 border border-gray-500 rounded-md py-2 px-3 text-white">
                                    <option value="">All Categories</option>
                                    <!-- Options will be populated by JavaScript -->
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end space-x-2">
                            <button id="applyFilters" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-md text-sm">
                                Apply Filters
                            </button>
                            <button id="clearFilters" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm">
                                Clear Filters
                            </button>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full table-auto">
                            <thead>
                                <tr class="text-left text-gray-400 text-sm border-b border-gray-700">
                                    <th class="pb-2">Date</th>
                                    <th class="pb-2">Description</th>
                                    <th class="pb-2">Category</th>
                                    <th class="pb-2">Amount</th>
                                    <th class="pb-2">Type</th>
                                    <th class="pb-2">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="transactionsList">
                                <!-- Transactions will be populated here -->
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Show More Button (Initially Hidden) -->
                    <div id="showMoreContainer" class="mt-4 text-center hidden">
                        <button id="showAllTransactions" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded-md text-sm">
                            Show All Transactions
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize charts
        const expenseCtx = document.getElementById('expenseChart').getContext('2d');
        const incomeExpenseCtx = document.getElementById('incomeExpenseChart').getContext('2d');
        
        const expenseChart = new Chart(expenseCtx, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        '#8b5cf6', '#ec4899', '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#6366f1'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#e5e7eb'
                        }
                    }
                }
            }
        });

        const incomeExpenseChart = new Chart(incomeExpenseCtx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'Income',
                        data: [],
                        backgroundColor: '#10b981'
                    },
                    {
                        label: 'Expenses',
                        data: [],
                        backgroundColor: '#ef4444'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e5e7eb'
                        }
                    },
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: '#e5e7eb',
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        labels: {
                            color: '#e5e7eb'
                        }
                    }
                }
            }
        });

        // Variables to track filtering state
        let showingAllTransactions = false;
        let currentFilters = {
            startDate: null,
            endDate: null,
            category: null
        };

        // Function to update income vs expense chart
        function updateIncomeExpenseChart(monthlyData) {
            // Check if we have valid data
            if (!monthlyData || Object.keys(monthlyData).length === 0) {
                console.error('No monthly data available for the chart');
                return;
            }

            // Extract months and data from the API response
            const months = Object.keys(monthlyData);
            const incomeData = months.map(month => monthlyData[month].income || 0);
            const expenseData = months.map(month => monthlyData[month].expense || 0);
            
            // Update the chart
            incomeExpenseChart.data.labels = months;
            incomeExpenseChart.data.datasets[0].data = incomeData;
            incomeExpenseChart.data.datasets[1].data = expenseData;
            incomeExpenseChart.update();
        }

        // Function to load transactions with optional filters
        function loadTransactions(showAll = false) {
            const params = new URLSearchParams();
            
            // Add filters to params if they exist
            if (currentFilters.startDate) {
                params.append('start_date', currentFilters.startDate);
            }
            if (currentFilters.endDate) {
                params.append('end_date', currentFilters.endDate);
            }
            if (currentFilters.category) {
                params.append('category', currentFilters.category);
            }
            
            // Add limit parameter if not showing all
            if (!showAll && !(currentFilters.startDate || currentFilters.endDate || currentFilters.category)) {
                params.append('limit', 5);
            }
            
            fetch('api/get_transactions.php?' + params.toString())
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayTransactions(data.transactions);
                    
                    // Show/hide "Show All" button based on whether we're filtering
                    const hasFilters = currentFilters.startDate || currentFilters.endDate || currentFilters.category;
                    const showMoreContainer = document.getElementById('showMoreContainer');
                    
                    if (!showAll && data.transactions.length >= 5 && !hasFilters) {
                        showMoreContainer.classList.remove('hidden');
                    } else {
                        showMoreContainer.classList.add('hidden');
                    }
                } else {
                    console.error('Error loading transactions:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Function to display transactions
        function displayTransactions(transactions) {
            const transactionsList = document.getElementById('transactionsList');
            transactionsList.innerHTML = '';
            
            if (transactions.length === 0) {
                transactionsList.innerHTML = `
                    <tr>
                        <td colspan="6" class="py-4 text-center text-gray-400">No transactions found</td>
                    </tr>
                `;
                return;
            }
            
            transactions.forEach(transaction => {
                const row = document.createElement('tr');
                row.className = 'border-t border-gray-700 transaction-item';
                
                const typeClass = transaction.type === 'income' ? 'text-green-400' : 'text-red-400';
                const sign = transaction.type === 'income' ? '+' : '-';
                
                // Format date
                const dateObj = new Date(transaction.date);
                const formattedDate = dateObj.toLocaleDateString();
                
                row.innerHTML = `
                    <td class="py-3">${formattedDate}</td>
                    <td class="py-3">${transaction.description}</td>
                    <td class="py-3 capitalize">${transaction.category.replace('_', ' ')}</td>
                    <td class="py-3 ${typeClass}">${sign}$${parseFloat(transaction.amount).toFixed(2)}</td>
                    <td class="py-3 capitalize">${transaction.type}</td>
                    <td class="py-3">
                        <button class="text-red-500 hover:text-red-400 delete-btn" data-id="${transaction.id}">Delete</button>
                    </td>
                `;
                
                transactionsList.appendChild(row);
            });
            
            // Add event listeners to delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = parseInt(this.getAttribute('data-id'));
                    deleteTransaction(id);
                });
            });
        }

        // Function to load summary
        function loadSummary() {
            fetch('api/get_summary.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('totalIncome').textContent = `$${data.summary.total_income.toFixed(2)}`;
                    document.getElementById('totalExpense').textContent = `$${data.summary.total_expense.toFixed(2)}`;
                    document.getElementById('balance').textContent = `$${data.summary.balance.toFixed(2)}`;
                    
                    // Update expense chart
                    updateExpenseChart(data.summary.expense_by_category);
                    
                    // Update income vs expense chart
                    updateIncomeExpenseChart(data.summary.monthly_data);
                } else {
                    console.error('Error loading summary:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Function to update expense chart
        function updateExpenseChart(expenseData) {
            const labels = [];
            const data = [];
            
            for (const [category, amount] of Object.entries(expenseData)) {
                if (amount > 0) {
                    labels.push(category.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()));
                    data.push(amount);
                }
            }
            
            expenseChart.data.labels = labels;
            expenseChart.data.datasets[0].data = data;
            expenseChart.update();
        }

        // Function to delete a transaction
        function deleteTransaction(id) {
            if (!confirm('Are you sure you want to delete this transaction?')) return;
            
            fetch('api/delete_transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadTransactions();
                    loadSummary();
                } else {
                    alert('Error deleting transaction: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        // Function to populate category filter
        function populateCategoryFilter() {
            const categoryFilter = document.getElementById('filterCategory');
            const categories = [
                'salary', 'freelance', 'investment', 'gift', 'other_income',
                'housing', 'utilities', 'food', 'transportation', 'entertainment', 'healthcare', 'other_expense'
            ];
            
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
                categoryFilter.appendChild(option);
            });
        }

        // Load transactions and summary on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set default date values (current month)
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            
            document.getElementById('filterStartDate').value = firstDay.toISOString().split('T')[0];
            document.getElementById('filterEndDate').value = lastDay.toISOString().split('T')[0];
            
            // Populate category filter
            populateCategoryFilter();
            
            // Load initial transactions (limited to 5)
            loadTransactions(false);
            
            // Load summary
            loadSummary();
            
            // Set today's date as default for transaction form
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('date').value = today;
            
            // Set current month as default for budget
            const year = now.getFullYear();
            const month = (now.getMonth() + 1).toString().padStart(2, '0');
            document.getElementById('budgetMonth').value = `${year}-${month}`;
            
            // Toggle filter section
            document.getElementById('toggleFilters').addEventListener('click', function() {
                const filterSection = document.getElementById('filterSection');
                filterSection.classList.toggle('hidden');
                this.textContent = filterSection.classList.contains('hidden') ? 'Show Filters' : 'Hide Filters';
            });
            
            // Apply filters
            document.getElementById('applyFilters').addEventListener('click', function() {
                currentFilters.startDate = document.getElementById('filterStartDate').value;
                currentFilters.endDate = document.getElementById('filterEndDate').value;
                currentFilters.category = document.getElementById('filterCategory').value;
                
                loadTransactions(true); // Show all transactions when filtering
            });
            
            // Clear filters
            document.getElementById('clearFilters').addEventListener('click', function() {
                document.getElementById('filterStartDate').value = '';
                document.getElementById('filterEndDate').value = '';
                document.getElementById('filterCategory').value = '';
                
                currentFilters = {
                    startDate: null,
                    endDate: null,
                    category: null
                };
                
                loadTransactions(false); // Show limited transactions when no filters
            });
            
            // Show all transactions
            document.getElementById('showAllTransactions').addEventListener('click', function() {
                loadTransactions(true);
            });
        });

        // Event listener for transaction form
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const type = document.querySelector('input[name="type"]:checked').value;
            const amount = parseFloat(document.getElementById('amount').value);
            const category = document.getElementById('category').value;
            const description = document.getElementById('description').value;
            const date = document.getElementById('date').value;
            
            // Reset errors
            document.getElementById('amountError').classList.add('hidden');
            document.getElementById('categoryError').classList.add('hidden');
            document.getElementById('descriptionError').classList.add('hidden');
            document.getElementById('dateError').classList.add('hidden');
            
            // Validation
            let isValid = true;
            
            if (!amount || amount <= 0) {
                document.getElementById('amountError').textContent = 'Please enter a valid amount';
                document.getElementById('amountError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!category) {
                document.getElementById('categoryError').textContent = 'Please select a category';
                document.getElementById('categoryError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!description.trim()) {
                document.getElementById('descriptionError').textContent = 'Please enter a description';
                document.getElementById('descriptionError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!date) {
                document.getElementById('dateError').textContent = 'Please select a date';
                document.getElementById('dateError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!isValid) return;
            
            // Submit form via AJAX
            const formData = new FormData();
            formData.append('type', type);
            formData.append('amount', amount);
            formData.append('category', category);
            formData.append('description', description);
            formData.append('date', date);
            
            fetch('api/add_transaction.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reset form
                    this.reset();
                    document.querySelector('input[name="type"][value="income"]').checked = true;
                    
                    // Set today's date as default
                    const today = new Date().toISOString().split('T')[0];
                    document.getElementById('date').value = today;
                    
                    // Reload data
                    loadTransactions();
                    loadSummary();
                } else {
                    alert('Error adding transaction: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });

        // Event listener for budget form
        document.getElementById('budgetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const category = document.getElementById('budgetCategory').value;
            const amount = parseFloat(document.getElementById('budgetAmount').value);
            const month = document.getElementById('budgetMonth').value;
            
            // Reset errors
            document.getElementById('budgetCategoryError').classList.add('hidden');
            document.getElementById('budgetAmountError').classList.add('hidden');
            document.getElementById('budgetMonthError').classList.add('hidden');
            
            // Validation
            let isValid = true;
            
            if (!category) {
                document.getElementById('budgetCategoryError').textContent = 'Please select a category';
                document.getElementById('budgetCategoryError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!amount || amount <= 0) {
                document.getElementById('budgetAmountError').textContent = 'Please enter a valid amount';
                document.getElementById('budgetAmountError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!month) {
                document.getElementById('budgetMonthError').textContent = 'Please select a month';
                document.getElementById('budgetMonthError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!isValid) return;
            
            // Submit form via AJAX
            const formData = new FormData();
            formData.append('category', category);
            formData.append('amount', amount);
            formData.append('month', month);
            
            fetch('api/set_budget.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Budget set successfully!');
                    this.reset();
                    
                    // Set current month as default
                    const now = new Date();
                    const year = now.getFullYear();
                    const month = (now.getMonth() + 1).toString().padStart(2, '0');
                    document.getElementById('budgetMonth').value = `${year}-${month}`;
                } else {
                    alert('Error setting budget: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });

        // Filter category options based on transaction type
        document.querySelectorAll('input[name="type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const type = this.value;
                const categorySelect = document.getElementById('category');
                const options = categorySelect.querySelectorAll('option');
                
                options.forEach(opt => {
                    if (opt.value === '') return;
                    
                    if (opt.classList.contains(`type-${type}`)) {
                        opt.style.display = 'block';
                    } else {
                        opt.style.display = 'none';
                    }
                });
                
                // Reset selected value
                categorySelect.value = '';
            });
        });
    </script>
</body>
</html>