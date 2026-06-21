<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'trainer') {
    header("Location: index.php");
    exit();
}

$trainer_id = $_SESSION['user_id'];
$edit_id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Get assessment data if editing
$assessment = null;
$questions = [];
if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM assessments WHERE id = ? AND trainer_id = ?");
    $stmt->execute([$edit_id, $trainer_id]);
    $assessment = $stmt->fetch();
    
    if ($assessment) {
        $stmt = $pdo->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY question_order");
        $stmt->execute([$edit_id]);
        $questions = $stmt->fetchAll();
    }
}

// Get trainer's units
$units = $pdo->prepare("SELECT * FROM trainer_units WHERE trainer_id = ? ORDER BY unit_code");
$units->execute([$trainer_id]);
$units = $units->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assessment_type = $_POST['assessment_type'];
    $max_score = intval($_POST['max_score']);
    $passing_score = intval($_POST['passing_score']);
    $due_date = $_POST['due_date'] ?: null;
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    $visible_to_officer = isset($_POST['visible_to_officer']) ? 1 : 0;
    $unit_id = $_POST['unit_id'] ?: null;
    
    // Handle file upload
    $file_path = null;
    if (isset($_FILES['assessment_file']) && $_FILES['assessment_file']['error'] == 0 && $_FILES['assessment_file']['size'] > 0) {
        $uploadDir = 'uploads/assessment_files/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['assessment_file']['name']));
        $file_path = $uploadDir . $fileName;
        $fullPath = __DIR__ . '/' . $file_path;
        
        if (move_uploaded_file($_FILES['assessment_file']['tmp_name'], $fullPath)) {
            // File uploaded successfully
        } else {
            $error = "File upload failed. Check folder permissions.";
        }
    }
    
    try {
        if ($edit_id > 0) {
            // Update existing assessment
            $sql = "UPDATE assessments SET title = ?, description = ?, assessment_type = ?, max_score = ?, passing_score = ?, due_date = ?, is_public = ?, visible_to_officer = ?, unit_id = ?";
            $params = [$title, $description, $assessment_type, $max_score, $passing_score, $due_date, $is_public, $visible_to_officer, $unit_id];
            
            // Only add file_path to update if a file was uploaded
            if ($file_path) {
                // First check if column exists, if not add it
                try {
                    $sql .= ", file_path = ?";
                    $params[] = $file_path;
                } catch (Exception $e) {
                    // Column might not exist, skip
                }
            }
            $sql .= " WHERE id = ? AND trainer_id = ?";
            $params[] = $edit_id;
            $params[] = $trainer_id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Delete existing questions
            $pdo->prepare("DELETE FROM assessment_questions WHERE assessment_id = ?")->execute([$edit_id]);
            $assessment_id = $edit_id;
            $message = "Assessment updated successfully!";
        } else {
            // Create new assessment
            $stmt = $pdo->prepare("INSERT INTO assessments (trainer_id, unit_id, title, description, assessment_type, max_score, passing_score, due_date, is_public, visible_to_officer) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$trainer_id, $unit_id, $title, $description, $assessment_type, $max_score, $passing_score, $due_date, $is_public, $visible_to_officer]);
            $assessment_id = $pdo->lastInsertId();
            $message = "Assessment created successfully!";
        }
        
        // Save questions
        if (isset($_POST['questions']) && is_array($_POST['questions'])) {
            foreach ($_POST['questions'] as $index => $q) {
                if (!empty($q['text'])) {
                    $options = isset($q['options']) ? json_encode(array_values($q['options'])) : null;
                    $correct_answer = $q['correct_answer'] ?? null;
                    
                    $stmt = $pdo->prepare("INSERT INTO assessment_questions (assessment_id, question_text, question_type, options, correct_answer, points, question_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$assessment_id, $q['text'], $q['type'], $options, $correct_answer, $q['points'] ?? 1, $index]);
                }
            }
        }
        
        logAction($trainer_id, $edit_id ? 'Update Assessment' : 'Create Assessment', "Assessment: $title");
        
        if (!$edit_id) {
            echo '<script>alert("Assessment created successfully!"); window.location.href="trainer_assessments.php";</script>';
            exit();
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $edit_id ? 'Edit' : 'Create'; ?> Assessment - Trainer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .form-card { background: white; border-radius: 10px; padding: 30px; max-width: 1000px; margin: 0 auto; }
        .question-card { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 20px; border-left: 4px solid #3498db; }
        .question-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .remove-question { color: #e74c3c; cursor: pointer; }
        .add-question-btn { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
        .upload-area { border: 2px dashed #3498db; border-radius: 10px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; margin-top: 15px; }
        .upload-area:hover { background: #e3f2fd; }
        .option-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; }
        .option-row input { flex: 1; }
        .remove-option { color: #e74c3c; cursor: pointer; margin-left: 10px; }
        .true-false-options { display: flex; gap: 20px; margin-top: 10px; }
        .file-name-display { margin-top: 10px; font-size: 12px; color: #27ae60; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="form-card">
            <h3><i class="fas fa-<?php echo $edit_id ? 'edit' : 'plus'; ?>-circle"></i> <?php echo $edit_id ? 'Edit' : 'Create'; ?> Assessment</h3>
            <hr>
            
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="assessmentForm" enctype="multipart/form-data">
                <div class="mb-3">
                    <label>Assessment Title</label>
                    <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($assessment['title'] ?? ''); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label>Description / Instructions</label>
                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($assessment['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <label>Assessment Type</label>
                        <select class="form-control" name="assessment_type" required>
                            <option value="theory" <?php echo (($assessment['assessment_type'] ?? '') == 'theory') ? 'selected' : ''; ?>>Theory Assessment</option>
                            <option value="practical" <?php echo (($assessment['assessment_type'] ?? '') == 'practical') ? 'selected' : ''; ?>>Practical Assessment</option>
                            <option value="both" <?php echo (($assessment['assessment_type'] ?? '') == 'both') ? 'selected' : ''; ?>>Theory & Practical Combined</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Associated Unit</label>
                        <select class="form-control" name="unit_id">
                            <option value="">None</option>
                            <?php foreach($units as $unit): ?>
                                <option value="<?php echo $unit['id']; ?>" <?php echo (($assessment['unit_id'] ?? '') == $unit['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-4">
                        <label>Max Score</label>
                        <input type="number" class="form-control" name="max_score" value="<?php echo $assessment['max_score'] ?? 100; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label>Passing Score (%)</label>
                        <input type="number" class="form-control" name="passing_score" value="<?php echo $assessment['passing_score'] ?? 50; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label>Due Date</label>
                        <input type="date" class="form-control" name="due_date" value="<?php echo $assessment['due_date'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_public" id="isPublic" <?php echo (($assessment['is_public'] ?? 0) == 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="isPublic">Publish immediately (visible to trainees)</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="visible_to_officer" id="visibleToOfficer" <?php echo (($assessment['visible_to_officer'] ?? 0) == 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="visibleToOfficer">Visible to Assessment Officer</label>
                        </div>
                    </div>
                </div>
                
                <!-- File Upload Section -->
                <div class="mt-4">
                    <label><i class="fas fa-paperclip"></i> Assessment File (Optional)</label>
                    <div class="upload-area" onclick="document.getElementById('assessmentFile').click()">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary"></i>
                        <p>Click to upload assessment file</p>
                        <small class="text-muted">PDF, DOC, DOCX, ZIP files allowed (Max 10MB)</small>
                    </div>
                    <input type="file" name="assessment_file" id="assessmentFile" style="display:none" accept=".pdf,.doc,.docx,.zip" onchange="displayFileName(this)">
                    <div id="fileNameDisplay" class="file-name-display"></div>
                    <?php if(!empty($assessment['file_path'])): ?>
                        <div class="mt-2">
                            <a href="<?php echo $assessment['file_path']; ?>" target="_blank" class="btn btn-sm btn-info">View Current File</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Questions Section -->
                <div class="mt-4">
                    <h4><i class="fas fa-question-circle"></i> Assessment Questions</h4>
                    <div id="questions-container">
                        <?php if(empty($questions)): ?>
                            <div class="question-card" data-question-index="0">
                                <div class="question-header">
                                    <strong>Question 1</strong>
                                    <span class="remove-question" onclick="removeQuestion(this)"><i class="fas fa-trash"></i> Remove</span>
                                </div>
                                <div class="mb-2">
                                    <label>Question Text</label>
                                    <textarea class="form-control" name="questions[0][text]" rows="2" placeholder="Enter your question here..."></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label>Question Type</label>
                                        <select class="form-control" name="questions[0][type]" onchange="toggleOptions(this)">
                                            <option value="text">Text Answer</option>
                                            <option value="multiple_choice">Multiple Choice</option>
                                            <option value="true_false">True/False</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Points</label>
                                        <input type="number" class="form-control" name="questions[0][points]" value="1">
                                    </div>
                                </div>
                                <div class="options-container mt-3"></div>
                            </div>
                        <?php else: ?>
                            <?php foreach($questions as $index => $q): ?>
                            <div class="question-card" data-question-index="<?php echo $index; ?>">
                                <div class="question-header">
                                    <strong>Question <?php echo $index + 1; ?></strong>
                                    <span class="remove-question" onclick="removeQuestion(this)"><i class="fas fa-trash"></i> Remove</span>
                                </div>
                                <div class="mb-2">
                                    <label>Question Text</label>
                                    <textarea class="form-control" name="questions[<?php echo $index; ?>][text]" rows="2"><?php echo htmlspecialchars($q['question_text']); ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label>Question Type</label>
                                        <select class="form-control" name="questions[<?php echo $index; ?>][type]" onchange="toggleOptions(this)">
                                            <option value="text" <?php echo $q['question_type'] == 'text' ? 'selected' : ''; ?>>Text Answer</option>
                                            <option value="multiple_choice" <?php echo $q['question_type'] == 'multiple_choice' ? 'selected' : ''; ?>>Multiple Choice</option>
                                            <option value="true_false" <?php echo $q['question_type'] == 'true_false' ? 'selected' : ''; ?>>True/False</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Points</label>
                                        <input type="number" class="form-control" name="questions[<?php echo $index; ?>][points]" value="<?php echo $q['points']; ?>">
                                    </div>
                                </div>
                                <div class="options-container mt-3">
                                    <?php if($q['question_type'] == 'multiple_choice'): 
                                        $options = json_decode($q['options'], true);
                                        $correct = $q['correct_answer'];
                                    ?>
                                        <label>Answer Options</label>
                                        <div class="options-list">
                                            <?php foreach($options as $optIndex => $opt): ?>
                                            <div class="option-row">
                                                <input type="text" class="form-control" name="questions[<?php echo $index; ?>][options][]" placeholder="Option <?php echo chr(65 + $optIndex); ?>" value="<?php echo htmlspecialchars($opt); ?>">
                                                <span class="remove-option" onclick="removeOption(this)"><i class="fas fa-times-circle"></i></span>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="addOption(this)"><i class="fas fa-plus"></i> Add Option</button>
                                        <div class="mt-2">
                                            <label>Correct Answer</label>
                                            <select class="form-control" name="questions[<?php echo $index; ?>][correct_answer]">
                                                <?php foreach($options as $optIndex => $opt): ?>
                                                    <option value="<?php echo chr(65 + $optIndex); ?>" <?php echo $correct == chr(65 + $optIndex) ? 'selected' : ''; ?>>Option <?php echo chr(65 + $optIndex); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php elseif($q['question_type'] == 'true_false'): ?>
                                        <label>Correct Answer</label>
                                        <div class="true-false-options">
                                            <label><input type="radio" name="questions[<?php echo $index; ?>][correct_answer]" value="True" <?php echo ($q['correct_answer'] == 'True') ? 'checked' : ''; ?>> True</label>
                                            <label><input type="radio" name="questions[<?php echo $index; ?>][correct_answer]" value="False" <?php echo ($q['correct_answer'] == 'False') ? 'checked' : ''; ?>> False</label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="add-question-btn mt-2" onclick="addQuestion()">
                        <i class="fas fa-plus"></i> Add Question
                    </button>
                </div>
                
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg w-100"><?php echo $edit_id ? 'Update Assessment' : 'Create Assessment'; ?></button>
                    <a href="trainer_assessments.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function displayFileName(input) {
            const fileNameDisplay = document.getElementById('fileNameDisplay');
            if (input.files && input.files[0]) {
                fileNameDisplay.innerHTML = `<i class="fas fa-check-circle text-success"></i> Selected: ${input.files[0].name}`;
            } else {
                fileNameDisplay.innerHTML = '';
            }
        }
        
        let questionCount = <?php echo count($questions); ?>;
        if (questionCount === 0) questionCount = 1;
        
        function addQuestion() {
            const container = document.getElementById('questions-container');
            const newIndex = questionCount;
            const newQuestion = document.createElement('div');
            newQuestion.className = 'question-card';
            newQuestion.setAttribute('data-question-index', newIndex);
            newQuestion.innerHTML = `
                <div class="question-header">
                    <strong>Question ${newIndex + 1}</strong>
                    <span class="remove-question" onclick="removeQuestion(this)"><i class="fas fa-trash"></i> Remove</span>
                </div>
                <div class="mb-2">
                    <label>Question Text</label>
                    <textarea class="form-control" name="questions[${newIndex}][text]" rows="2" placeholder="Enter your question here..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label>Question Type</label>
                        <select class="form-control" name="questions[${newIndex}][type]" onchange="toggleOptions(this)">
                            <option value="text">Text Answer</option>
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="true_false">True/False</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>Points</label>
                        <input type="number" class="form-control" name="questions[${newIndex}][points]" value="1">
                    </div>
                </div>
                <div class="options-container mt-3"></div>
            `;
            container.appendChild(newQuestion);
            questionCount++;
            updateQuestionNumbers();
        }
        
        function removeQuestion(element) {
            const questionDiv = element.closest('.question-card');
            if (document.querySelectorAll('.question-card').length > 1) {
                questionDiv.remove();
                updateQuestionNumbers();
            } else {
                alert("You must have at least one question.");
            }
        }
        
        function updateQuestionNumbers() {
            const questions = document.querySelectorAll('.question-card');
            questions.forEach((q, idx) => {
                q.querySelector('.question-header strong').innerText = `Question ${idx + 1}`;
                q.setAttribute('data-question-index', idx);
                const textarea = q.querySelector('textarea[name*="[text]"]');
                if (textarea) textarea.name = `questions[${idx}][text]`;
                const typeSelect = q.querySelector('select[name*="[type]"]');
                if (typeSelect) typeSelect.name = `questions[${idx}][type]`;
                const pointsInput = q.querySelector('input[name*="[points]"]');
                if (pointsInput) pointsInput.name = `questions[${idx}][points]`;
            });
            questionCount = questions.length;
        }
        
        function toggleOptions(selectElement) {
            const questionDiv = selectElement.closest('.question-card');
            const type = selectElement.value;
            const index = questionDiv.getAttribute('data-question-index');
            const optionsContainer = questionDiv.querySelector('.options-container');
            
            if (type === 'multiple_choice') {
                optionsContainer.innerHTML = `
                    <label>Answer Options</label>
                    <div class="options-list">
                        <div class="option-row">
                            <input type="text" class="form-control" name="questions[${index}][options][]" placeholder="Option A" value="">
                            <span class="remove-option" onclick="removeOption(this)"><i class="fas fa-times-circle"></i></span>
                        </div>
                        <div class="option-row">
                            <input type="text" class="form-control" name="questions[${index}][options][]" placeholder="Option B" value="">
                            <span class="remove-option" onclick="removeOption(this)"><i class="fas fa-times-circle"></i></span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="addOption(this)"><i class="fas fa-plus"></i> Add Option</button>
                    <div class="mt-2">
                        <label>Correct Answer</label>
                        <select class="form-control" name="questions[${index}][correct_answer]">
                            <option value="A">Option A</option>
                            <option value="B">Option B</option>
                        </select>
                    </div>
                `;
            } else if (type === 'true_false') {
                optionsContainer.innerHTML = `
                    <label>Correct Answer</label>
                    <div class="true-false-options">
                        <label><input type="radio" name="questions[${index}][correct_answer]" value="True"> True</label>
                        <label><input type="radio" name="questions[${index}][correct_answer]" value="False"> False</label>
                    </div>
                `;
            } else {
                optionsContainer.innerHTML = '';
            }
        }
        
        function addOption(button) {
            const optionsList = button.closest('.options-container').querySelector('.options-list');
            const optionCount = optionsList.children.length;
            const newChar = String.fromCharCode(65 + optionCount);
            const questionDiv = button.closest('.question-card');
            const index = questionDiv.getAttribute('data-question-index');
            
            const newOption = document.createElement('div');
            newOption.className = 'option-row';
            newOption.innerHTML = `
                <input type="text" class="form-control" name="questions[${index}][options][]" placeholder="Option ${newChar}" value="">
                <span class="remove-option" onclick="removeOption(this)"><i class="fas fa-times-circle"></i></span>
            `;
            optionsList.appendChild(newOption);
            
            const correctSelect = button.closest('.options-container').querySelector('select[name*="[correct_answer]"]');
            if (correctSelect) {
                correctSelect.innerHTML += `<option value="${newChar}">Option ${newChar}</option>`;
            }
        }
        
        function removeOption(element) {
            const optionRow = element.closest('.option-row');
            const optionsList = optionRow.parentElement;
            if (optionsList.children.length > 2) {
                optionRow.remove();
                const remainingOptions = optionsList.querySelectorAll('.option-row input');
                remainingOptions.forEach((input, idx) => {
                    input.placeholder = `Option ${String.fromCharCode(65 + idx)}`;
                });
                const correctSelect = optionRow.closest('.options-container').querySelector('select[name*="[correct_answer]"]');
                if (correctSelect) {
                    const currentValue = correctSelect.value;
                    correctSelect.innerHTML = '';
                    for (let i = 0; i < remainingOptions.length; i++) {
                        const optChar = String.fromCharCode(65 + i);
                        correctSelect.innerHTML += `<option value="${optChar}">Option ${optChar}</option>`;
                    }
                    if (currentValue && currentValue <= String.fromCharCode(64 + remainingOptions.length)) {
                        correctSelect.value = currentValue;
                    }
                }
            } else {
                alert("You must have at least one option.");
            }
        }
        
        // Initialize options for existing questions
        document.querySelectorAll('.question-card').forEach(card => {
            const typeSelect = card.querySelector('select[name*="[type]"]');
            if (typeSelect && typeSelect.value !== 'text') {
                toggleOptions(typeSelect);
            }
        });
    </script>
</body>
</html>