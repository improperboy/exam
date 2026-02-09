<?php
require_once 'config/config.php';
require_once 'config/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/index.php');
    } else {
        header('Location: student/index.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JEE Main CBT Simulator</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="container mx-auto px-4 py-16">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-5xl font-bold text-indigo-900 mb-4">JEE Main CBT Simulator</h1>
            <p class="text-xl text-gray-700 mb-12">Practice for JEE Main with our realistic Computer-Based Test platform</p>
            
            <div class="grid md:grid-cols-2 gap-8 mb-12">
                <div class="bg-white rounded-lg shadow-lg p-8 hover:shadow-xl transition">
                    <div class="text-6xl mb-4">👨‍🎓</div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Student Portal</h2>
                    <p class="text-gray-600 mb-6">Take tests, view results, and track your progress</p>
                    <a href="student/login.php" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 transition">
                        Student Login
                    </a>
                </div>
                
                <div class="bg-white rounded-lg shadow-lg p-8 hover:shadow-xl transition">
                    <div class="text-6xl mb-4">👨‍💼</div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Admin Portal</h2>
                    <p class="text-gray-600 mb-6">Manage tests, questions, and view analytics</p>
                    <a href="admin/login.php" class="inline-block bg-indigo-600 text-white px-8 py-3 rounded-lg hover:bg-indigo-700 transition">
                        Admin Login
                    </a>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-4">Features</h3>
                <div class="grid md:grid-cols-3 gap-6 text-left">
                    <div>
                        <div class="text-3xl mb-2">⏱️</div>
                        <h4 class="font-bold text-gray-800 mb-2">Real-time Timer</h4>
                        <p class="text-gray-600 text-sm">Auto-submit when time expires</p>
                    </div>
                    <div>
                        <div class="text-3xl mb-2">🎨</div>
                        <h4 class="font-bold text-gray-800 mb-2">Question Palette</h4>
                        <p class="text-gray-600 text-sm">5 color-coded states for easy navigation</p>
                    </div>
                    <div>
                        <div class="text-3xl mb-2">📊</div>
                        <h4 class="font-bold text-gray-800 mb-2">Detailed Results</h4>
                        <p class="text-gray-600 text-sm">Subject-wise score breakdown</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
