<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireStudent();

$attempt_id = $_GET['attempt_id'] ?? 0;
$auto_submit = isset($_GET['auto']);

// Fetch attempt
$stmt = $pdo->prepare("
    SELECT a.*, t.total_questions
    FROM attempts a
    JOIN tests t ON a.test_id = t.id
    WHERE a.id = ? AND a.user_id = ? AND a.status = 'active'
");
$stmt->execute([$attempt_id, getUserId()]);
$attempt = $stmt->fetch();

if (!$attempt) {
    header('Location: index.php');
    exit;
}

// Mark as submitted
$stmt = $pdo->prepare("UPDATE attempts SET status = 'submitted', submitted_at = NOW() WHERE id = ?");
$stmt->execute([$attempt_id]);

// Calculate score
$stmt = $pdo->prepare("
    SELECT 
        q.subject,
        q.correct_option,
        q.correct_numeric,
        q.type,
        r.selected_option,
        r.numeric_answer
    FROM responses r
    JOIN questions q ON r.question_id = q.id
    WHERE r.attempt_id = ?
");
$stmt->execute([$attempt_id]);
$responses = $stmt->fetchAll();

$scores = ['PHY' => 0, 'CHE' => 0, 'MATH' => 0];
$correct = 0;
$wrong = 0;
$unattempted = 0;

foreach ($responses as $r) {
    $is_correct = false;
    $is_attempted = false;
    
    if ($r['type'] === 'MCQ' && $r['selected_option']) {
        $is_attempted = true;
        $is_correct = ($r['selected_option'] === $r['correct_option']);
    } elseif ($r['type'] === 'NUM' && $r['numeric_answer'] !== null) {
        $is_attempted = true;
        $is_correct = (abs($r['numeric_answer'] - $r['correct_numeric']) < 0.01);
    }
    
    if ($is_attempted) {
        if ($is_correct) {
            $scores[$r['subject']] += 4;
            $correct++;
        } else {
            $scores[$r['subject']] -= 1;
            $wrong++;
        }
    } else {
        $unattempted++;
    }
}

$total_score = array_sum($scores);

// Save result
$stmt = $pdo->prepare("
    INSERT INTO results (attempt_id, user_id, test_id, total_score, physics_score, chemistry_score, math_score, correct_count, wrong_count, unattempted_count)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $attempt_id,
    getUserId(),
    $attempt['test_id'],
    $total_score,
    $scores['PHY'],
    $scores['CHE'],
    $scores['MATH'],
    $correct,
    $wrong,
    $unattempted
]);

header("Location: result.php?attempt_id=$attempt_id");
exit;
