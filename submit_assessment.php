<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'trainee') {
    header("Location: index.php");
    exit();
}

$trainee_id = $_SESSION['user_id'];
$assessment_id = $_GET['id'] ?? 0;

// Get assessment details
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as trainer_name 
    FROM assessments a 
    JOIN users u ON a.trainer_id = u.id 
    WHERE a.id = ? AND a.is_public = 1
");
$stmt->execute([$assessment_id]);
$assessment = $stmt->fetch();

if (!$assessment) {
    header("Location: trainee_assessments.php");
    exit();
}

// Check if already submitted
$check = $pdo->prepare("SELECT id FROM assessment_submissions WHERE assessment_id = ? AND trainee_id = ?");
$check->execute([$assessment_id, $trainee_id]);
if ($check->fetch()) {
    header("Location: trainee_assessments.php?error=Already submitted");
    exit();
}

// Get assessment questions
$questions = $pdo->prepare("
    SELECT * FROM assessment_questions 
    WHERE assessment_id = ? 
    ORDER BY question_order
");
$questions->execute([$assessment_id]);
$questions = $questions->fetchAll();

$message = '';
$error = '';

// Handle submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assessment'])) {
    $submission_text = '';
    $answers = [];
    
    // Collect answers from questions
    if (isset($_POST['answers']) && is_array($_POST['answers'])) {
        foreach ($_POST['answers'] as $q_id => $answer) {
            $answers[] = "Question ID $q_id: " . $answer;
        }
        $submission_text = implode("\n\n", $answers);
    }
    
    // Handle file upload
    $file_path = null;
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
        $uploadDir = 'uploads/assessment_files/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . '_' . basename($_FILES['submission_file']['name']);
        $file_path = $uploadDir . $fileName;
        move_uploaded_file($_FILES['submission_file']['tmp_name'], $file_path);
    }
    
    $stmt = $pdo->prepare("INSERT INTO assessment_submissions (assessment_id, trainee_id, submission_text, file_path, status) VALUES (?, ?, ?, ?, 'submitted')");
    if ($stmt->execute([$assessment_id, $trainee_id, $submission_text, $file_path])) {
        logAction($trainee_id, 'Submit Assessment', "Submitted assessment ID: $assessment_id");
        header("Location: trainee_assessments.php?message=Assessment submitted successfully");
        exit();
    } else {
        $error = "Submission failed. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attempt Assessment - <?php echo htmlspecialchars($assessment['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .assessment-header { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 30px; border-radius: 10px; margin-bottom: 20px; }
        .question-card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .question-number { background: #3498db; color: white; display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 14px; margin-bottom: 15px; }
        .option-label { display: block; margin: 10px 0; cursor: pointer; }
        .option-label input { margin-right: 10px; }
        .true-false-options { display: flex; gap: 20px; margin-top: 10px; }
        .true-false-options label { cursor: pointer; }
        .upload-area { border: 2px dashed #3498db; border-radius: 10px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; margin-top: 15px; }
        .upload-area:hover { background: #e3f2fd; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="assessment-header">
            <h2><?php echo htmlspecialchars($assessment['title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($assessment['description'])); ?></p>
            <div class="row mt-3">
                <div class="col-md-4"><i class="fas fa-chalkboard-teacher"></i> Trainer: <?php echo htmlspecialchars($assessment['trainer_name']); ?></div>
                <div class="col-md-4"><i class="fas fa-tasks"></i> Type: <?php echo ucfirst($assessment['assessment_type']); ?></div>
                <div class="col-md-4"><i class="fas fa-star"></i> Max Score: <?php echo $assessment['max_score']; ?></div>
            </div>
            <?php if($assessment['due_date']): ?>
                <div class="mt-2"><i class="fas fa-calendar"></i> Due Date: <?php echo date('d/m/Y', strtotime($assessment['due_date'])); ?></div>
            <?php endif; ?>
            <?php if($assessment['file_path']): ?>
                <div class="mt-2"><i class="fas fa-paperclip"></i> <a href="<?php echo $assessment['file_path']; ?>" target="_blank" class="text-white">Download Assessment Material</a></div>
            <?php endif; ?>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(empty($questions)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No questions available</h4>
                <p>The trainer hasn't added any questions for this assessment yet.</p>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="assessmentForm">
            <input type="hidden" name="submit_assessment" value="1">
            
            <?php foreach($questions as $index => $question): 
                $options = json_decode($question['options'], true);
            ?>
            <div class="question-card">
                <div class="question-number">Question <?php echo $index + 1; ?> <span class="float-end">(<?php echo $question['points']; ?> points)</span></div>
                <h5><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></h5>
                
                <?php if($question['question_type'] == 'text'): ?>
                    <div class="mt-3">
                        <label>Your Answer:</label>
                        <textarea class="form-control" name="answers[<?php echo $question['id']; ?>]" rows="5" placeholder="Type your answer here..."></textarea>
                    </div>
                    
                <?php elseif($question['question_type'] == 'multiple_choice' && $options): ?>
                    <div class="mt-3">
                        <label>Select your answer:</label>
                        <?php foreach($options as $optIndex => $option): ?>
                            <label class="option-label">
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="<?php echo htmlspecialchars($option); ?>">
                                <?php echo chr(65 + $optIndex); ?>. <?php echo htmlspecialchars($option); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    
                <?php elseif($question['question_type'] == 'true_false'): ?>
                    <div class="mt-3">
                        <label>Select your answer:</label>
                        <div class="true-false-options">
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="True"> True
                            </label>
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="False"> False
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <!-- File Upload Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5><i class="fas fa-paperclip"></i> Additional File Upload (Optional)</h5>
                    <p class="text-muted">You can upload a file to support your answers (PDF, DOC, ZIP, Images).</p>
                    <div class="upload-area" onclick="document.getElementById('submissionFile').click()">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary"></i>
                        <p>Click to upload file</p>
                        <small class="text-muted">Max file size: 10MB</small>
                    </div>
                    <input type="file" name="submission_file" id="submissionFile" style="display:none" accept=".pdf,.doc,.docx,.zip,.jpg,.jpeg,.png" onchange="displayFileName(this)">
                    <div id="fileNameDisplay" class="mt-2 text-success"></div>
                </div>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg" onclick="return confirm('Are you sure you want to submit this assessment? You cannot change your answers after submission.')">
                    <i class="fas fa-paper-plane"></i> Submit Assessment
                </button>
                <a href="trainee_assessments.php" class="btn btn-secondary btn-lg">Cancel</a>
            </div>
        </form>
    </div>
    
    <script>
        function displayFileName(input) {
            const display = document.getElementById('fileNameDisplay');
            if (input.files && input.files[0]) {
                display.innerHTML = '<i class="fas fa-check-circle"></i> Selected: ' + input.files[0].name;
            } else {
                display.innerHTML = '';
            }
        }
    </script>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>