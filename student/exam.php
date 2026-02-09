<?php
require_once '../config/config.php';
require_once '../config/auth.php';
requireStudent();

$attempt_id = $_GET['attempt_id'] ?? 0;

// Fetch attempt details
$stmt = $pdo->prepare("
    SELECT a.*, t.title, t.test_code, t.duration_minutes, t.total_questions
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

// Check if time expired
$now = new DateTime();
$ends_at = new DateTime($attempt['ends_at']);
if ($now > $ends_at) {
    // Auto-submit
    header("Location: submit.php?attempt_id=$attempt_id&auto=1");
    exit;
}

// Calculate remaining time
$remaining_seconds = $ends_at->getTimestamp() - $now->getTimestamp();

// Fetch all questions with responses
$stmt = $pdo->prepare("
    SELECT 
        q.*,
        r.id as response_id,
        r.selected_option,
        r.numeric_answer,
        r.visited,
        r.marked_for_review
    FROM questions q
    LEFT JOIN responses r ON q.id = r.question_id AND r.attempt_id = ?
    WHERE q.test_id = ?
    ORDER BY q.subject, q.qno
");
$stmt->execute([$attempt_id, $attempt['test_id']]);
$all_questions = $stmt->fetchAll();

// Group by subject
$questions_by_subject = [
    'PHY' => [],
    'CHE' => [],
    'MATH' => []
];

foreach ($all_questions as $q) {
    $questions_by_subject[$q['subject']][] = $q;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam - <?= htmlspecialchars($attempt['title']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { overflow-x: hidden; }
        .question-btn { 
            width: 40px; 
            height: 40px; 
            border-radius: 6px; 
            font-weight: bold; 
            font-size: 14px; 
            cursor: pointer; 
            transition: all 0.2s;
            border: 2px solid transparent;
        }
        .question-btn.not-visited { background-color: #d1d5db; color: #374151; }
        .question-btn.not-answered { background-color: #ef4444; color: white; }
        .question-btn.answered { background-color: #10b981; color: white; }
        .question-btn.marked { background-color: #a855f7; color: white; }
        .question-btn.answered-marked { 
            background: linear-gradient(135deg, #10b981 0%, #a855f7 100%); 
            color: white; 
        }
        .question-btn:hover { 
            transform: scale(1.05); 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .subject-tab { 
            padding: 12px 24px; 
            cursor: pointer; 
            transition: all 0.3s;
            border-radius: 8px 8px 0 0;
            font-weight: 600;
            font-size: 15px;
            margin-right: 4px;
            border: 2px solid transparent;
        }
        
        .subject-tab.physics { 
            background-color: #eff6ff;
            color: #1e40af;
        }
        .subject-tab.physics.active { 
            background-color: #2563eb;
            color: white;
            border-bottom: 4px solid #1e40af;
        }
        .subject-tab.physics:not(.active):hover { 
            background-color: #dbeafe;
        }
        
        .subject-tab.chemistry { 
            background-color: #f0fdf4;
            color: #15803d;
        }
        .subject-tab.chemistry.active { 
            background-color: #16a34a;
            color: white;
            border-bottom: 4px solid #15803d;
        }
        .subject-tab.chemistry:not(.active):hover { 
            background-color: #dcfce7;
        }
        
        .subject-tab.mathematics { 
            background-color: #fff7ed;
            color: #c2410c;
        }
        .subject-tab.mathematics.active { 
            background-color: #ea580c;
            color: white;
            border-bottom: 4px solid #c2410c;
        }
        .subject-tab.mathematics:not(.active):hover { 
            background-color: #ffedd5;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Top Bar -->
    <div class="bg-white shadow-md sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($attempt['title']) ?></h1>
                <p class="text-sm text-gray-600">Code: <?= htmlspecialchars($attempt['test_code']) ?></p>
            </div>
            <div class="flex items-center space-x-6">
                <div class="text-center">
                    <div class="text-2xl font-bold text-red-600" id="timer">00:00:00</div>
                    <div class="text-xs text-gray-600">Time Remaining</div>
                </div>
                <button onclick="confirmSubmit()" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition font-medium">
                    Submit Test
                </button>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Question Area -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-lg">
                    <!-- Subject Tabs -->
                    <div class="flex border-b-2 border-gray-200 bg-gray-50">
                        <div class="subject-tab physics active" data-subject="PHY" onclick="switchSubject('PHY')">
                            📘 Physics
                        </div>
                        <div class="subject-tab chemistry" data-subject="CHE" onclick="switchSubject('CHE')">
                            🧪 Chemistry
                        </div>
                        <div class="subject-tab mathematics" data-subject="MATH" onclick="switchSubject('MATH')">
                            📐 Mathematics
                        </div>
                    </div>

                    <!-- Question Content -->
                    <div class="p-6">
                        <div id="question-container">
                            <!-- Questions will be loaded here by JavaScript -->
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap gap-3 mt-6 pt-6 border-t">
                            <button onclick="markForReview()" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 transition">
                                Mark for Review
                            </button>
                            <button onclick="clearResponse()" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                                Clear Response
                            </button>
                            <button onclick="saveAndNext()" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition ml-auto">
                                Save & Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Question Palette -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-lg p-6 sticky top-24">
                    <h3 class="font-bold text-gray-800 mb-4">Question Palette</h3>
                    
                    <!-- Legend -->
                    <div class="grid grid-cols-2 gap-2 text-xs mb-4 pb-4 border-b">
                        <div class="flex items-center space-x-1">
                            <div class="w-6 h-6 bg-gray-300 rounded"></div>
                            <span>Not Visited</span>
                        </div>
                        <div class="flex items-center space-x-1">
                            <div class="w-6 h-6 bg-red-500 rounded"></div>
                            <span>Not Answered</span>
                        </div>
                        <div class="flex items-center space-x-1">
                            <div class="w-6 h-6 bg-green-500 rounded"></div>
                            <span>Answered</span>
                        </div>
                        <div class="flex items-center space-x-1">
                            <div class="w-6 h-6 bg-purple-500 rounded"></div>
                            <span>Marked</span>
                        </div>
                    </div>

                    <!-- Physics Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-bold text-blue-700 bg-blue-50 px-3 py-2 rounded mb-2">Physics</h4>
                        <div id="palette-PHY" class="grid grid-cols-5 gap-2">
                            <!-- Physics questions -->
                        </div>
                    </div>

                    <!-- Chemistry Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-bold text-green-700 bg-green-50 px-3 py-2 rounded mb-2">Chemistry</h4>
                        <div id="palette-CHE" class="grid grid-cols-5 gap-2">
                            <!-- Chemistry questions -->
                        </div>
                    </div>

                    <!-- Mathematics Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-bold text-orange-700 bg-orange-50 px-3 py-2 rounded mb-2">Mathematics</h4>
                        <div id="palette-MATH" class="grid grid-cols-5 gap-2">
                            <!-- Mathematics questions -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const attemptId = <?= $attempt_id ?>;
        let remainingSeconds = <?= $remaining_seconds ?>;
        let currentSubject = 'PHY';
        let currentQuestionIndex = 0;
        
        const questions = <?= json_encode($questions_by_subject) ?>;
        
        // Timer
        function updateTimer() {
            if (remainingSeconds <= 0) {
                window.location.href = 'submit.php?attempt_id=' + attemptId + '&auto=1';
                return;
            }
            
            const hours = Math.floor(remainingSeconds / 3600);
            const minutes = Math.floor((remainingSeconds % 3600) / 60);
            const seconds = remainingSeconds % 60;
            
            document.getElementById('timer').textContent = 
                String(hours).padStart(2, '0') + ':' +
                String(minutes).padStart(2, '0') + ':' +
                String(seconds).padStart(2, '0');
            
            remainingSeconds--;
        }
        
        setInterval(updateTimer, 1000);
        updateTimer();
        
        // Switch subject
        function switchSubject(subject) {
            currentSubject = subject;
            currentQuestionIndex = 0;
            
            // Remove active class from all tabs
            document.querySelectorAll('.subject-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Add active class to selected tab
            document.querySelector(`[data-subject="${subject}"]`).classList.add('active');
            
            renderQuestion();
            renderPalette();
        }
        
        // Render current question
        function renderQuestion() {
            const q = questions[currentSubject][currentQuestionIndex];
            if (!q) return;
            
            // Mark as visited
            if (!q.visited) {
                saveResponse(q.response_id, { visited: 1 }, false);
                q.visited = 1;
            }
            
            let html = `
                <div class="mb-4">
                    <span class="text-sm text-gray-600">Question ${q.qno} of 25</span>
                    <h3 class="text-lg font-bold text-gray-800 mt-2">Q${q.qno}. ${q.question_text}</h3>
                </div>
            `;
            
            if (q.image_path) {
                html += `<img src="../uploads/attachments/${q.image_path}" class="max-w-full mb-4 rounded" alt="Question image">`;
            }
            
            if (q.type === 'MCQ') {
                html += '<div class="space-y-3 mt-4">';
                ['A', 'B', 'C', 'D'].forEach(opt => {
                    const optionText = q[`option_${opt.toLowerCase()}`];
                    const checked = q.selected_option === opt ? 'checked' : '';
                    html += `
                        <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-blue-50 transition ${checked ? 'bg-blue-100 border-blue-500' : ''}">
                            <input type="radio" name="answer" value="${opt}" ${checked} 
                                   onchange="selectOption('${opt}')" class="mr-3">
                            <span><strong>${opt}.</strong> ${optionText}</span>
                        </label>
                    `;
                });
                html += '</div>';
            } else {
                html += `
                    <div class="mt-4">
                        <label class="block text-gray-700 font-medium mb-2">Enter your numerical answer:</label>
                        <input type="number" step="0.01" id="numeric-answer" 
                               value="${q.numeric_answer || ''}"
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="Enter answer">
                    </div>
                `;
            }
            
            document.getElementById('question-container').innerHTML = html;
        }
        
        // Render palette
        function renderPalette() {
            // Render all three subjects
            ['PHY', 'CHE', 'MATH'].forEach(subject => {
                const subjectQuestions = questions[subject];
                let html = '';
                
                subjectQuestions.forEach((q, idx) => {
                    let className = 'question-btn ';
                    
                    // Check if question has been answered
                    const isAnswered = (q.selected_option && q.selected_option !== null) || 
                                       (q.numeric_answer && q.numeric_answer !== null && q.numeric_answer !== '');
                    const isMarked = q.marked_for_review == 1;
                    const isVisited = q.visited == 1;
                    
                    if (!isVisited) {
                        // Not visited yet - gray
                        className += 'not-visited';
                    } else if (isAnswered && isMarked) {
                        // Answered and marked - green/purple gradient
                        className += 'answered-marked';
                    } else if (isAnswered) {
                        // Answered only - green
                        className += 'answered';
                    } else if (isMarked) {
                        // Marked but not answered - purple
                        className += 'marked';
                    } else {
                        // Visited but not answered - red
                        className += 'not-answered';
                    }
                    
                    // Add active highlight if this is the current question
                    if (subject === currentSubject && idx === currentQuestionIndex) {
                        className += ' ring-2 ring-blue-500';
                    }
                    
                    html += `<button class="${className}" onclick="goToQuestionBySubject('${subject}', ${idx})">${q.qno}</button>`;
                });
                
                document.getElementById('palette-' + subject).innerHTML = html;
            });
        }
        
        // Navigate to question
        function goToQuestion(index) {
            currentQuestionIndex = index;
            renderQuestion();
            renderPalette();
        }
        
        // Navigate to question by subject
        function goToQuestionBySubject(subject, index) {
            if (subject !== currentSubject) {
                switchSubject(subject);
            }
            currentQuestionIndex = index;
            renderQuestion();
            renderPalette();
        }
        
        // Select option
        function selectOption(option) {
            const q = questions[currentSubject][currentQuestionIndex];
            q.selected_option = option;
            saveResponse(q.response_id, { selected_option: option });
            renderPalette();
        }
        
        // Save response
        function saveResponse(responseId, data, updateUI = true) {
            fetch('../api/save_attempt.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ response_id: responseId, ...data })
            }).then(r => r.json()).then(result => {
                if (updateUI && result.success) {
                    renderPalette();
                }
            });
        }
        
        // Mark for review
        function markForReview() {
            const q = questions[currentSubject][currentQuestionIndex];
            q.marked_for_review = (q.marked_for_review == 1) ? 0 : 1;
            saveResponse(q.response_id, { marked_for_review: q.marked_for_review });
            renderPalette();
        }
        
        // Clear response
        function clearResponse() {
            const q = questions[currentSubject][currentQuestionIndex];
            q.selected_option = null;
            q.numeric_answer = null;
            saveResponse(q.response_id, { selected_option: null, numeric_answer: null });
            renderQuestion();
            renderPalette();
        }
        
        // Save and next
        function saveAndNext() {
            const q = questions[currentSubject][currentQuestionIndex];
            
            if (q.type === 'NUM') {
                const numAnswer = document.getElementById('numeric-answer').value;
                if (numAnswer) {
                    q.numeric_answer = numAnswer;
                    saveResponse(q.response_id, { numeric_answer: numAnswer });
                }
            }
            
            if (currentQuestionIndex < questions[currentSubject].length - 1) {
                currentQuestionIndex++;
                renderQuestion();
                renderPalette();
            }
        }
        
        // Confirm submit
        function confirmSubmit() {
            if (confirm('Are you sure you want to submit the test? You cannot change answers after submission.')) {
                window.location.href = 'submit.php?attempt_id=' + attemptId;
            }
        }
        
        // Prevent cheating
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', e => {
            if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) {
                e.preventDefault();
            }
        });
        
        // Initialize
        renderQuestion();
        renderPalette();
    </script>
</body>
</html>
