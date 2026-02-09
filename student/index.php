<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireStudent();

$pageTitle = 'Dashboard';

// Fetch published tests with attempt status
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        a.id as attempt_id,
        a.status as attempt_status,
        a.started_at,
        a.submitted_at,
        r.total_score
    FROM tests t
    LEFT JOIN attempts a ON t.id = a.test_id AND a.user_id = ?
    LEFT JOIN results r ON a.id = r.attempt_id
    WHERE t.status = 'published'
    ORDER BY t.created_at DESC
");
$stmt->execute([getUserId()]);
$tests = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Welcome, <?= htmlspecialchars(getUserName()) ?>!</h1>
        <p class="text-gray-600 mt-2">Select a test to begin your practice</p>
    </div>
    
    <?php if (empty($tests)): ?>
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <div class="text-6xl mb-4">📝</div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">No Tests Available</h2>
            <p class="text-gray-600">Check back later for published tests</p>
        </div>
    <?php else: ?>
        <div class="grid gap-6">
            <?php foreach ($tests as $test): ?>
                <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($test['title']) ?></h3>
                            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                                <span>📝 <?= $test['total_questions'] ?> Questions</span>
                                <span>⏱️ <?= $test['duration_minutes'] ?> Minutes</span>
                                <span>🔢 Code: <?= htmlspecialchars($test['test_code']) ?></span>
                            </div>
                            
                            <?php if ($test['attempt_id']): ?>
                                <?php if ($test['attempt_status'] === 'submitted'): ?>
                                    <div class="mt-3">
                                        <span class="inline-block bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">
                                            ✓ Completed - Score: <?= number_format($test['total_score'], 2) ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-3">
                                        <span class="inline-block bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-medium">
                                            ⏸️ In Progress
                                        </span>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-4 md:mt-0 md:ml-6">
                            <?php if (!$test['attempt_id']): ?>
                                <a href="start-test.php?test_id=<?= $test['id'] ?>" 
                                   class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                                    Start Test
                                </a>
                            <?php elseif ($test['attempt_status'] === 'active'): ?>
                                <a href="exam.php?attempt_id=<?= $test['attempt_id'] ?>" 
                                   class="inline-block bg-orange-600 text-white px-6 py-3 rounded-lg hover:bg-orange-700 transition font-medium">
                                    Resume Test
                                </a>
                            <?php else: ?>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <a href="result.php?attempt_id=<?= $test['attempt_id'] ?>" 
                                       class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-medium text-center">
                                        View Result
                                    </a>
                                    <a href="start-test.php?test_id=<?= $test['id'] ?>&retake=1" 
                                       class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium text-center"
                                       onclick="return confirm('Are you sure you want to retake this test? Your current score will be replaced.')">
                                        🔄 Retake
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
