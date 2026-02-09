<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'JEE CBT' ?> - Student Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .nav-link { @apply px-4 py-2 rounded-lg transition; }
        .nav-link:hover { @apply bg-blue-50; }
        .nav-link.active { @apply bg-blue-100 text-blue-700 font-medium; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="index.php" class="text-xl font-bold text-indigo-900">JEE CBT</a>
                    <div class="hidden md:flex space-x-2">
                        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">Dashboard</a>
                        <a href="tests.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'tests.php' ? 'active' : '' ?>">My Tests</a>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">👨‍🎓 <?= htmlspecialchars(getUserName()) ?></span>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    <main class="container mx-auto px-4 py-8">
