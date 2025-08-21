<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Budget Planner</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
    <div class="bg-gray-800 p-8 rounded-xl shadow-lg w-full max-w-md">
        <h1 class="text-2xl font-bold text-center text-purple-400 mb-2">Budget Planner</h1>
        <h2 class="text-xl font-semibold text-center text-white mb-6">Login to Your Account</h2>
        
        <form id="loginForm" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-1">Username</label>
                <input type="text" id="username" name="username" required 
                    class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                <p id="usernameError" class="text-red-400 text-sm mt-1 hidden"></p>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Password</label>
                <input type="password" id="password" name="password" required 
                    class="w-full bg-gray-700 border border-gray-600 rounded-md py-2 px-3 text-white focus:outline-none focus:ring-2 focus:ring-purple-500">
                <p id="passwordError" class="text-red-400 text-sm mt-1 hidden"></p>
            </div>
            
            <button type="submit" 
                class="w-full bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-md transition duration-200">
                Login
            </button>
            
            <p class="text-center text-gray-400">
                Don't have an account? 
                <a href="register.php" class="text-purple-400 hover:text-purple-300">Register here</a>
            </p>
        </form>
        
        <div id="message" class="mt-4 text-center hidden"></div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            // Reset errors
            document.getElementById('usernameError').classList.add('hidden');
            document.getElementById('passwordError').classList.add('hidden');
            
            // Validation
            let isValid = true;
            
            if (!username.trim()) {
                document.getElementById('usernameError').textContent = 'Username is required';
                document.getElementById('usernameError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!password) {
                document.getElementById('passwordError').textContent = 'Password is required';
                document.getElementById('passwordError').classList.remove('hidden');
                isValid = false;
            } else if (password.length < 6) {
                document.getElementById('passwordError').textContent = 'Password must be at least 6 characters';
                document.getElementById('passwordError').classList.remove('hidden');
                isValid = false;
            }
            
            if (!isValid) return;
            
            // Submit form via AJAX
            const formData = new FormData();
            formData.append('username', username);
            formData.append('password', password);
            
            fetch('api/login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageEl = document.getElementById('message');
                messageEl.classList.remove('hidden');
                
                if (data.success) {
                    messageEl.textContent = 'Login successful! Redirecting...';
                    messageEl.classList.add('text-green-400');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1000);
                } else {
                    messageEl.textContent = data.message;
                    messageEl.classList.add('text-red-400');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('message').textContent = 'An error occurred. Please try again.';
                document.getElementById('message').classList.remove('hidden');
                document.getElementById('message').classList.add('text-red-400');
            });
        });
    </script>
</body>
</html>