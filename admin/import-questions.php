<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireAdmin();

$pageTitle = 'Import Questions';
$success = '';
$error = '';

// Fetch all tests
$stmt = $pdo->query("SELECT id, test_code, title FROM tests ORDER BY created_at DESC");
$tests = $stmt->fetchAll();

// Handle CSV upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $test_id = intval($_POST['test_id'] ?? 0);
    
    if (!$test_id) {
        $error = 'Please select a test';
    } elseif ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload failed';
    } else {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        
        if ($handle) {
            // Skip header row
            $header = fgetcsv($handle);
            
            $imported = 0;
            $errors = [];
            
            $pdo->beginTransaction();
            
            try {
                while (($data = fgetcsv($handle)) !== false) {
                    if (count($data) < 9) continue;
                    
                    $subject = strtoupper(trim($data[0]));
                    $qno = intval($data[1]);
                    $type = strtoupper(trim($data[2]));
                    $question_text = trim($data[3]);
                    $option_a = trim($data[4] ?? '');
                    $option_b = trim($data[5] ?? '');
                    $option_c = trim($data[6] ?? '');
                    $option_d = trim($data[7] ?? '');
                    $correct = strtoupper(trim($data[8]));
                    $image_path = trim($data[9] ?? '');
                    
                    // Validation
                    if (!in_array($subject, ['PHY', 'CHE', 'MATH'])) {
                        $errors[] = "Row $qno: Invalid subject '$subject'";
                        continue;
                    }
                    
                    if (!in_array($type, ['MCQ', 'NUM'])) {
                        $errors[] = "Row $qno: Invalid type '$type'";
                        continue;
                    }
                    
                    // Insert question
                    $stmt = $pdo->prepare("
                        INSERT INTO questions (test_id, subject, qno, type, question_text, option_a, option_b, option_c, option_d, correct_option, image_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        type = VALUES(type),
                        question_text = VALUES(question_text),
                        option_a = VALUES(option_a),
                        option_b = VALUES(option_b),
                        option_c = VALUES(option_c),
                        option_d = VALUES(option_d),
                        correct_option = VALUES(correct_option),
                        image_path = VALUES(image_path)
                    ");
                    
                    $stmt->execute([
                        $test_id,
                        $subject,
                        $qno,
                        $type,
                        $question_text,
                        $option_a,
                        $option_b,
                        $option_c,
                        $option_d,
                        $correct,
                        $image_path ?: null
                    ]);
                    
                    $imported++;
                }
                
                $pdo->commit();
                $success = "Successfully imported $imported questions!";
                
                if (!empty($errors)) {
                    $error = implode('<br>', array_slice($errors, 0, 10));
                }
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Import failed: ' . $e->getMessage();
            }
            
            fclose($handle);
        }
    }
}

include 'includes/header.php';
?>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?= $success ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?= $error ?>
    </div>
<?php endif; ?>

<div class="grid md:grid-cols-2 gap-6">
    <!-- Upload Form -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b">
            <h2 class="text-xl font-bold text-gray-800">Upload CSV File</h2>
        </div>
        <div class="p-6">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Select Test *</label>
                    <select name="test_id" required 
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Choose Test --</option>
                        <?php foreach ($tests as $test): ?>
                            <option value="<?= $test['id'] ?>">
                                <?= htmlspecialchars($test['test_code']) ?> - <?= htmlspecialchars($test['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">CSV File *</label>
                    <input type="file" name="csv_file" accept=".csv" required 
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <p class="text-sm text-gray-600 mt-1">Max file size: 10MB</p>
                </div>
                
                <button type="submit" 
                        class="w-full bg-indigo-600 text-white py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    Import Questions
                </button>
            </form>
        </div>
    </div>
    
    <!-- CSV Format Guide -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b">
            <h2 class="text-xl font-bold text-gray-800">CSV Format Guide</h2>
        </div>
        <div class="p-6">
            <div class="bg-gray-50 rounded p-4 mb-4">
                <h3 class="font-bold text-gray-800 mb-2">Required Columns:</h3>
                <ul class="text-sm text-gray-700 space-y-1">
                    <li>• <strong>subject</strong>: PHY, CHE, or MATH</li>
                    <li>• <strong>qno</strong>: Question number (1-25)</li>
                    <li>• <strong>type</strong>: MCQ or NUM</li>
                    <li>• <strong>question_text</strong>: The question</li>
                    <li>• <strong>option_a</strong>: Option A text</li>
                    <li>• <strong>option_b</strong>: Option B text</li>
                    <li>• <strong>option_c</strong>: Option C text</li>
                    <li>• <strong>option_d</strong>: Option D text</li>
                    <li>• <strong>correct</strong>: A, B, C, or D</li>
                    <li>• <strong>image_path</strong>: (optional) filename</li>
                </ul>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded p-4">
                <h3 class="font-bold text-blue-900 mb-2">Example Row:</h3>
                <code class="text-xs text-gray-700 block overflow-x-auto">
                    PHY,1,MCQ,What is the SI unit of force?,Newton,Joule,Watt,Pascal,A,
                </code>
            </div>
            
            <div class="mt-4">
                <a href="../database/sample_questions.csv" download 
                   class="inline-block bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm">
                    Download Sample CSV
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
