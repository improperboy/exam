<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireStudent();

$test_id = $_GET['test_id'] ?? 0;
$is_retake = isset($_GET['retake']);

// Fetch test details
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ? AND status = 'published'");
$stmt->execute([$test_id]);
$test = $stmt->fetch();

if (!$test) {
    header('Location: index.php');
    exit;
}

// Check if already attempted
$stmt = $pdo->prepare("SELECT id, status FROM attempts WHERE user_id = ? AND test_id = ?");
$stmt->execute([getUserId(), $test_id]);
$existing_attempt = $stmt->fetch();

// If retake is requested, delete previous attempts and results
if ($is_retake && $existing_attempt) {
    // Delete previous attempts (cascade will handle responses and results)
    $stmt = $pdo->prepare("DELETE FROM attempts WHERE user_id = ? AND test_id = ?");
    $stmt->execute([getUserId(), $test_id]);
    $existing_attempt = null;
}

// If already attempted and not a retake, redirect
if ($existing_attempt && !$is_retake) {
    if ($existing_attempt['status'] === 'active') {
        header("Location: exam.php?attempt_id={$existing_attempt['id']}");
    } else {
        header('Location: index.php');
    }
    exit;
}

// Handle start test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $started_at = date('Y-m-d H:i:s');
    $ends_at = date('Y-m-d H:i:s', strtotime("+{$test['duration_minutes']} minutes"));
    
    $stmt = $pdo->prepare("INSERT INTO attempts (user_id, test_id, started_at, ends_at, status) VALUES (?, ?, ?, ?, 'active')");
    $stmt->execute([getUserId(), $test_id, $started_at, $ends_at]);
    $attempt_id = $pdo->lastInsertId();
    
    // Initialize responses for all questions
    $stmt = $pdo->prepare("SELECT id FROM questions WHERE test_id = ?");
    $stmt->execute([$test_id]);
    $questions = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("INSERT INTO responses (attempt_id, question_id) VALUES (?, ?)");
    foreach ($questions as $q) {
        $stmt->execute([$attempt_id, $q['id']]);
    }
    
    header("Location: exam.php?attempt_id=$attempt_id");
    exit;
}

$pageTitle = 'Start Test';
include 'includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-6"><?= htmlspecialchars($test['title']) ?></h1>
        
        <div class="bg-blue-50 border-l-4 border-blue-500 p-6 mb-6">
            <h2 class="text-xl font-bold text-blue-900 mb-4">Test Instructions</h2>
            <ul class="space-y-2 text-gray-700">
                <li>✓ Total Questions: <strong><?= $test['total_questions'] ?></strong></li>
                <li>✓ Duration: <strong><?= $test['duration_minutes'] ?> minutes</strong></li>
                <li>✓ Subjects: Physics (25), Chemistry (25), Mathematics (25)</li>
                <li>✓ Marking Scheme: +4 for correct, -1 for wrong, 0 for unattempted</li>
            </ul>
        </div>
        
        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 mb-6">
            <h3 class="font-bold text-yellow-900 mb-2">Important Guidelines</h3>
            <ul class="space-y-2 text-sm text-gray-700">
                <li>• The test will auto-submit when time expires</li>
                <li>• You can navigate between questions using the question palette</li>
                <li>• Use "Save & Next" to save your answer and move forward</li>
                <li>• Use "Mark for Review" to flag questions for later</li>
                <li>• Use "Clear Response" to remove your selected answer</li>
                <li>• You can switch between subjects using the tabs</li>
            </ul>
        </div>
        
        <div class="bg-gray-50 p-6 rounded-lg mb-6">
            <h3 class="font-bold text-gray-800 mb-3">Question Palette Legend</h3>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-sm">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-gray-300 rounded flex items-center justify-center font-bold">1</div>
                    <span>Not Visited</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-red-500 text-white rounded flex items-center justify-center font-bold">2</div>
                    <span>Not Answered</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-green-500 text-white rounded flex items-center justify-center font-bold">3</div>
                    <span>Answered</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-purple-500 text-white rounded flex items-center justify-center font-bold">4</div>
                    <span>Marked</span>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-gradient-to-br from-green-500 to-purple-500 text-white rounded flex items-center justify-center font-bold">5</div>
                    <span>Answered & Marked</span>
                </div>
            </div>
        </div>
        
        <form method="POST" class="text-center">
            <button type="submit" class="bg-green-600 text-white px-12 py-4 rounded-lg hover:bg-green-700 transition font-bold text-lg">
                I am ready to begin
            </button>
        </form>
        
        <div class="mt-6 text-center">
            <a href="index.php" class="text-gray-600 hover:underline">← Back to Dashboard</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
