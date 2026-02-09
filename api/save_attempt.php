<?php
require_once '../config/config.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$response_id = $data['response_id'] ?? 0;

if (!$response_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid response ID']);
    exit;
}

// Verify ownership
$stmt = $pdo->prepare("
    SELECT r.* FROM responses r
    JOIN attempts a ON r.attempt_id = a.id
    WHERE r.id = ? AND a.user_id = ? AND a.status = 'active'
");
$stmt->execute([$response_id, getUserId()]);
$response = $stmt->fetch();

if (!$response) {
    echo json_encode(['success' => false, 'error' => 'Response not found']);
    exit;
}

// Update response
$updates = [];
$params = [];

if (isset($data['selected_option'])) {
    $updates[] = "selected_option = ?";
    $params[] = $data['selected_option'];
}

if (isset($data['numeric_answer'])) {
    $updates[] = "numeric_answer = ?";
    $params[] = $data['numeric_answer'];
}

if (isset($data['visited'])) {
    $updates[] = "visited = ?";
    $params[] = $data['visited'];
}

if (isset($data['marked_for_review'])) {
    $updates[] = "marked_for_review = ?";
    $params[] = $data['marked_for_review'];
}

if (!empty($updates)) {
    $params[] = $response_id;
    $sql = "UPDATE responses SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

echo json_encode(['success' => true]);
