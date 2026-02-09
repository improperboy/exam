<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireAdmin();

$pageTitle = 'Dashboard';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as count FROM tests");
$total_tests = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM tests WHERE status = 'published'");
$published_tests = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$total_students = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM attempts WHERE status = 'submitted'");
$total_attempts = $stmt->fetch()['count'];

// Recent tests
$stmt = $pdo->query("SELECT * FROM tests ORDER BY created_at DESC LIMIT 5");
$recent_tests = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm">Total Tests</p>
                <p class="text-3xl font-bold text-gray-800"><?= $total_tests ?></p>
            </div>
            <div class="text-4xl">📝</div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm">Published Tests</p>
                <p class="text-3xl font-bold text-green-600"><?= $published_tests ?></p>
            </div>
            <div class="text-4xl">✅</div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm">Total Students</p>
                <p class="text-3xl font-bold text-blue-600"><?= $total_students ?></p>
            </div>
            <div class="text-4xl">👨‍🎓</div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm">Total Attempts</p>
                <p class="text-3xl font-bold text-purple-600"><?= $total_attempts ?></p>
            </div>
            <div class="text-4xl">📊</div>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow">
    <div class="p-6 border-b">
        <h2 class="text-xl font-bold text-gray-800">Recent Tests</h2>
    </div>
    <div class="p-6">
        <?php if (empty($recent_tests)): ?>
            <p class="text-gray-600 text-center py-8">No tests created yet</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-3 px-4">Test Code</th>
                            <th class="text-left py-3 px-4">Title</th>
                            <th class="text-left py-3 px-4">Questions</th>
                            <th class="text-left py-3 px-4">Duration</th>
                            <th class="text-left py-3 px-4">Status</th>
                            <th class="text-left py-3 px-4">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_tests as $test): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-3 px-4 font-mono text-sm"><?= htmlspecialchars($test['test_code']) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($test['title']) ?></td>
                                <td class="py-3 px-4"><?= $test['total_questions'] ?></td>
                                <td class="py-3 px-4"><?= $test['duration_minutes'] ?> min</td>
                                <td class="py-3 px-4">
                                    <?php if ($test['status'] === 'published'): ?>
                                        <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">Published</span>
                                    <?php else: ?>
                                        <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded text-xs font-medium">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-sm text-gray-600"><?= date('d M Y', strtotime($test['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
