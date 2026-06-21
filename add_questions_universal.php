<?php
require_once 'config/db.php';

$allowed_roles = ['principal', 'deputy_academics', 'assessment_officer'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$assessment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Verify assessment belongs to this user
$assessment = $pdo->prepare("SELECT * FROM assessments WHERE id = ? AND trainer_id = ?");
$assessment->execute([$assessment_id, $user_id]);
$assessment = $assessment->fetch();

if (!$assessment) {
    header("Location: my_assessments_universal.php");
    exit();
}

// Get existing questions count
$question_count = $pdo->prepare("SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = ?");
$question_count->execute([$assessment_id]);
$question_count = $question_count->fetchColumn();

// Handle adding question
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $question_text = trim($_POST['question_text']);
    $question_type = $_POST['question_type'];
    $marks = (int)$_POST['marks'];
    $order_number = (int)$_POST['order_number'];
    $options = null;
    $correct_answer = null;
    
    if (empty($question_text)) {
        $error = "Question text is required.";
    } else {
        if ($question_type == 'multiple_choice') {
            $options_array = [];
            for ($i = 1; $i <= 6; $i++) {
                if (!empty($_POST["option_$i"])) {
                    $options_array[] = $_POST["option_$i"];
                }
            }
            if (empty($options_array)) {
                $error = "Please add at least 2 options for multiple choice question.";
            } else {
                $options = json_encode($options_array);
                $correct_answer = $_POST['correct_option'] ?? '';
            }
        } elseif ($question_type == 'true_false') {
            $correct_answer = $_POST['true_false_answer'] ?? 'true';
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("INSERT INTO assessment_questions (assessment_id, question_text, question_type, marks, options, correct_answer, order_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$assessment_id, $question_text, $question_type, $marks, $options, $correct_answer, $order_number])) {
                $message = "Question added successfully!";
                header("Location: add_questions_universal.php?id=$assessment_id");
                exit();
            } else {
                $error = "Failed to add question.";
            }
        }
    }
}

// Handle delete question
if (isset($_GET['delete_q'])) {
    $q_id = (int)$_GET['delete_q'];
    $stmt = $pdo->prepare("DELETE FROM assessment_questions WHERE id = ? AND assessment_id = ?");
    $stmt->execute([$q_id, $assessment_id]);
    $message = "Question deleted.";
    header("Location: add_questions_universal.php?id=$assessment_id");
    exit();
}

// Get all questions
$questions = $pdo->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY order_number");
$questions->execute([$assessment_id]);
$questions = $questions->fetchAll();

$total_marks = array_sum(array_column($questions, 'marks'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Questions - <?php echo htmlspecialchars($assessment['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .question-card { background: #f8f9fa; border-left: 4px solid #3498db; margin-bottom: 15px; padding: 15px; border-radius: 5px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <i class="fas fa-question-circle"></i> Add Questions: <?php echo htmlspecialchars($assessment['title']); ?>
            </div>
            <div>
                <span class="badge bg-info">Assessment ID: <?php echo $assessment_id; ?></span>
                <span class="badge bg-primary">Total Marks: <?php echo $total_marks; ?>/<?php echo $assessment['max_score']; ?></span>
                <span class="badge bg-secondary">Questions: <?php echo $question_count; ?></span>
                <a href="my_assessments_universal.php" class="btn btn-sm btn-success">
                    <i class="fas fa-check"></i> Finish
                </a>
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-5">
                <div class="content-card">
                    <h4><i class="fas fa-plus-circle"></i> Add New Question</h4>
                    <hr>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Question Type</label>
                            <select class="form-select" name="question_type" id="question_type" required onchange="toggleQuestionFields()">
                                <option value="text">Text Answer (Essay)</option>
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="true_false">True / False</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Question Text</label>
                            <textarea class="form-control" name="question_text" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Marks</label>
                                    <input type="number" class="form-control" name="marks" value="1" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Order Number</label>
                                    <input type="number" class="form-control" name="order_number" value="<?php echo $question_count + 1; ?>" min="1">
                                </div>
                            </div>
                        </div>
                        
                        <div id="multiple_choice_fields" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label">Options</label>
                                <div id="options_container">
                                    <input type="text" class="form-control mb-2" name="option_1" placeholder="Option 1">
                                    <input type="text" class="form-control mb-2" name="option_2" placeholder="Option 2">
                                    <input type="text" class="form-control mb-2" name="option_3" placeholder="Option 3">
                                    <input type="text" class="form-control mb-2" name="option_4" placeholder="Option 4">
                                </div>
                                <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="addOption()"><i class="fas fa-plus"></i> Add Option</button>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Correct Option (Number)</label>
                                <input type="number" class="form-control" name="correct_option" min="1" max="6">
                            </div>
                        </div>
                        
                        <div id="true_false_fields" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label">Correct Answer</label>
                                <select class="form-select" name="true_false_answer">
                                    <option value="true">True</option>
                                    <option value="false">False</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_question" class="btn btn-primary w-100 mt-2">
                            <i class="fas fa-save"></i> Add Question
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> Questions (<?php echo $question_count; ?>)</h4>
                    <hr>
                    <?php if(empty($questions)): ?>
                        <div class="alert alert-info text-center">No questions added yet. Add your first question above.</div>
                    <?php else: ?>
                        <?php foreach($questions as $q): ?>
                        <div class="question-card">
                            <div class="d-flex justify-content-between">
                                <strong>Q<?php echo $q['order_number']; ?>.</strong>
                                <a href="?delete_q=<?php echo $q['id']; ?>&id=<?php echo $assessment_id; ?>" class="text-danger" onclick="return confirm('Delete this question?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($q['question_text'])); ?></p>
                            <small class="text-muted">Type: <?php echo ucfirst(str_replace('_', ' ', $q['question_type'])); ?> | Marks: <?php echo $q['marks']; ?></small>
                            <?php if($q['question_type'] == 'multiple_choice' && $q['options']): 
                                $options = json_decode($q['options'], true);
                            ?>
                                <div class="mt-2 small">
                                    <strong>Options:</strong>
                                    <ul class="mb-0">
                                        <?php foreach($options as $i => $opt): ?>
                                            <li><?php echo ($i + 1) . '. ' . htmlspecialchars($opt); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        
                        <hr>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Total marks: <strong><?php echo $total_marks; ?></strong> out of <?php echo $assessment['max_score']; ?>
                            <?php if($total_marks != $assessment['max_score']): ?>
                                <span class="text-warning">(Mismatch! Consider adjusting question marks.)</span>
                            <?php endif; ?>
                        </div>
                        <a href="my_assessments_universal.php" class="btn btn-success w-100">
                            <i class="fas fa-check"></i> Finish & Go to Assessments
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let optionCount = 4;
        
        function toggleQuestionFields() {
            let type = document.getElementById('question_type').value;
            let mcFields = document.getElementById('multiple_choice_fields');
            let tfFields = document.getElementById('true_false_fields');
            
            mcFields.style.display = 'none';
            tfFields.style.display = 'none';
            
            if (type == 'multiple_choice') {
                mcFields.style.display = 'block';
            } else if (type == 'true_false') {
                tfFields.style.display = 'block';
            }
        }
        
        function addOption() {
            optionCount++;
            let container = document.getElementById('options_container');
            let input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control mb-2';
            input.name = 'option_' + optionCount;
            input.placeholder = 'Option ' + optionCount;
            container.appendChild(input);
        }
        
        document.getElementById('question_type').addEventListener('change', toggleQuestionFields);
        toggleQuestionFields();
    </script>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>