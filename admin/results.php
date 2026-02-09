<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireAdmin();

$pageTitle = 'View Results';

// Fetch all results
$stmt = $pdo->query("
    SELECT 
        r.*,
        u.name as student_name,
        u.email as student_email,
        t.title as test_title,
        t.test_code,
        a.submitted_at
    FROM results r
    JOIN users u ON r.user_id = u.id
    JOIN tests t ON r.test_id = t.id
    JOIN attempts a ON r.attempt_id = a.id
    ORDER BY a.submitted_at DESC
");
$results = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="bg-white rounded-lg shadow">
    <div class="p-6 border-b">
        <h2 class="text-xl font-bold text-gray-800">All Test Results</h2>
    </div>
    <div class="p-6">
        <?php if (empty($results)): ?>
            <p class="text-gray-600 text-center py-8">No results available yet</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-3 px-4">Student</th>
                            <th class="text-left py-3 px-4">Test</th>
                            <th class="text-left py-3 px-4">Total Score</th>
                            <th class="text-left py-3 px-4">Physics</th>
                            <th class="text-left py-3 px-4">Chemistry</th>
                            <th class="text-left py-3 px-4">Math</th>
                            <th class="text-left py-3 px-4">Correct</th>
                            <th class="text-left py-3 px-4">Wrong</th>
                            <th class="text-left py-3 px-4">Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $result): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="font-medium"><?= htmlspecialchars($result['student_name']) ?></div>
                                    <div class="text-xs text-gray-600"><?= htmlspecialchars($result['student_email']) ?></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium"><?= htmlspecialchars($result['test_code']) ?></div>
                                    <div class="text-xs text-gray-600"><?= htmlspecialchars($result['test_title']) ?></div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-lg text-indigo-600"><?= number_format($result['total_score'], 2) ?></span>
                                </td>
                                <td class="py-3 px-4"><?= number_format($result['physics_score'], 2) ?></td>
                                <td class="py-3 px-4"><?= number_format($result['chemistry_score'], 2) ?></td>
                                <td class="py-3 px-4"><?= number_format($result['math_score'], 2) ?></td>
                                <td class="py-3 px-4 text-green-600"><?= $result['correct_count'] ?></td>
                                <td class="py-3 px-4 text-red-600"><?= $result['wrong_count'] ?></td>
                                <td class="py-3 px-4 text-xs text-gray-600">
                                    <?= date('d M Y, h:i A', strtotime($result['submitted_at'])) ?>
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
