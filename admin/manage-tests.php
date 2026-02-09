<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireAdmin();

$pageTitle = 'Manage Tests';
$success = '';
$error = '';

// Handle create test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $test_code = trim($_POST['test_code'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $duration = intval($_POST['duration_minutes'] ?? 180);
    $total_questions = intval($_POST['total_questions'] ?? 75);
    $status = $_POST['status'] ?? 'draft';
    
    if ($test_code && $title) {
        $stmt = $pdo->prepare("INSERT INTO tests (test_code, title, duration_minutes, total_questions, status) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$test_code, $title, $duration, $total_questions, $status])) {
            $success = 'Test created successfully!';
        } else {
            $error = 'Failed to create test. Test code might already exist.';
        }
    }
}

// Handle publish/unpublish
if (isset($_GET['action']) && isset($_GET['id'])) {
    $test_id = intval($_GET['id']);
    if ($_GET['action'] === 'publish') {
        $pdo->prepare("UPDATE tests SET status = 'published' WHERE id = ?")->execute([$test_id]);
        $success = 'Test published successfully!';
    } elseif ($_GET['action'] === 'unpublish') {
        $pdo->prepare("UPDATE tests SET status = 'draft' WHERE id = ?")->execute([$test_id]);
        $success = 'Test unpublished successfully!';
    } elseif ($_GET['action'] === 'delete') {
        $pdo->prepare("DELETE FROM tests WHERE id = ?")->execute([$test_id]);
        $success = 'Test deleted successfully!';
    }
}

// Fetch all tests
$stmt = $pdo->query("
    SELECT t.*, 
           (SELECT COUNT(*) FROM questions WHERE test_id = t.id) as question_count,
           (SELECT COUNT(*) FROM attempts WHERE test_id = t.id) as attempt_count
    FROM tests t
    ORDER BY t.created_at DESC
");
$tests = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Create Test Form -->
<div class="bg-white rounded-lg shadow mb-6">
    <div class="p-6 border-b">
        <h2 class="text-xl font-bold text-gray-800">Create New Test</h2>
    </div>
    <div class="p-6">
        <form method="POST" class="grid md:grid-cols-2 gap-4">
            <input type="hidden" name="action" value="create">
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Test Code *</label>
                <input type="text" name="test_code" required 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="JEE2024JAN_S1">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Title *</label>
                <input type="text" name="title" required 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="JEE Main 2024 January Shift 1">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Duration (minutes)</label>
                <input type="number" name="duration_minutes" value="180" 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Total Questions</label>
                <input type="number" name="total_questions" value="75" 
                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Status</label>
                <select name="status" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition font-medium">
                    Create Test
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tests List -->
<div class="bg-white rounded-lg shadow">
    <div class="p-6 border-b">
        <h2 class="text-xl font-bold text-gray-800">All Tests</h2>
    </div>
    <div class="p-6">
        <?php if (empty($tests)): ?>
            <p class="text-gray-600 text-center py-8">No tests created yet</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-3 px-4">Test Code</th>
                            <th class="text-left py-3 px-4">Title</th>
                            <th class="text-left py-3 px-4">Questions</th>
                            <th class="text-left py-3 px-4">Attempts</th>
                            <th class="text-left py-3 px-4">Status</th>
                            <th class="text-left py-3 px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tests as $test): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-3 px-4 font-mono text-sm"><?= htmlspecialchars($test['test_code']) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($test['title']) ?></td>
                                <td class="py-3 px-4"><?= $test['question_count'] ?> / <?= $test['total_questions'] ?></td>
                                <td class="py-3 px-4"><?= $test['attempt_count'] ?></td>
                                <td class="py-3 px-4">
                                    <?php if ($test['status'] === 'published'): ?>
                                        <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">Published</span>
                                    <?php else: ?>
                                        <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded text-xs font-medium">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex space-x-2">
                                        <?php if ($test['status'] === 'draft'): ?>
                                            <a href="?action=publish&id=<?= $test['id'] ?>" 
                                               class="text-green-600 hover:underline text-sm">Publish</a>
                                        <?php else: ?>
                                            <a href="?action=unpublish&id=<?= $test['id'] ?>" 
                                               class="text-orange-600 hover:underline text-sm">Unpublish</a>
                                        <?php endif; ?>
                                        <a href="?action=delete&id=<?= $test['id'] ?>" 
                                           onclick="return confirm('Delete this test? All questions and attempts will be removed.')"
                                           class="text-red-600 hover:underline text-sm">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
