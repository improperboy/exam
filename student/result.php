<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireStudent();

$attempt_id = $_GET['attempt_id'] ?? 0;

// Fetch result
$stmt = $pdo->prepare("
    SELECT r.*, t.title, t.test_code, t.id as test_id, a.submitted_at
    FROM results r
    JOIN attempts a ON r.attempt_id = a.id
    JOIN tests t ON r.test_id = t.id
    WHERE r.attempt_id = ? AND r.user_id = ?
");
$stmt->execute([$attempt_id, getUserId()]);
$result = $stmt->fetch();

if (!$result) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Test Result';
include 'includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-lg p-8">
        <div class="text-center mb-8">
            <div class="text-6xl mb-4">🎉</div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Test Completed!</h1>
            <p class="text-gray-600"><?= htmlspecialchars($result['title']) ?></p>
            <p class="text-sm text-gray-500">Submitted on <?= date('d M Y, h:i A', strtotime($result['submitted_at'])) ?></p>
        </div>
        
        <!-- Total Score -->
        <div class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-lg p-8 text-center mb-6">
            <div class="text-5xl font-bold mb-2"><?= number_format($result['total_score'], 2) ?></div>
            <div class="text-xl">Total Score</div>
        </div>
        
        <!-- Subject-wise Scores -->
        <div class="grid md:grid-cols-3 gap-4 mb-6">
            <div class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-red-700"><?= number_format($result['physics_score'], 2) ?></div>
                <div class="text-gray-700 font-medium mt-2">Physics</div>
            </div>
            <div class="bg-green-50 border border-green-200 rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-green-700"><?= number_format($result['chemistry_score'], 2) ?></div>
                <div class="text-gray-700 font-medium mt-2">Chemistry</div>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 text-center">
                <div class="text-3xl font-bold text-blue-700"><?= number_format($result['math_score'], 2) ?></div>
                <div class="text-gray-700 font-medium mt-2">Mathematics</div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="bg-gray-50 rounded-lg p-6 mb-6">
            <h3 class="font-bold text-gray-800 mb-4">Performance Summary</h3>
            <div class="grid md:grid-cols-3 gap-4">
                <div class="text-center">
                    <div class="text-3xl font-bold text-green-600"><?= $result['correct_count'] ?></div>
                    <div class="text-gray-600 text-sm mt-1">Correct</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-red-600"><?= $result['wrong_count'] ?></div>
                    <div class="text-gray-600 text-sm mt-1">Wrong</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-gray-600"><?= $result['unattempted_count'] ?></div>
                    <div class="text-gray-600 text-sm mt-1">Unattempted</div>
                </div>
            </div>
        </div>
        
        <!-- Accuracy -->
        <?php 
        $attempted = $result['correct_count'] + $result['wrong_count'];
        $accuracy = $attempted > 0 ? ($result['correct_count'] / $attempted) * 100 : 0;
        ?>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-gray-700 font-medium">Accuracy</div>
                    <div class="text-sm text-gray-600"><?= $result['correct_count'] ?> correct out of <?= $attempted ?> attempted</div>
                </div>
                <div class="text-3xl font-bold text-blue-700"><?= number_format($accuracy, 1) ?>%</div>
            </div>
        </div>
        
        <div class="text-center space-x-4">
            <a href="index.php" class="inline-block bg-gray-600 text-white px-8 py-3 rounded-lg hover:bg-gray-700 transition font-medium">
                Back to Dashboard
            </a>
            <a href="start-test.php?test_id=<?= $result['test_id'] ?>&retake=1" 
               class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 transition font-medium"
               onclick="return confirm('Are you sure you want to retake this test? Your current score will be replaced with the new attempt.')">
                🔄 Retake Test
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
