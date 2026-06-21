<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'] ?? 'Academics';
$message = '';
$error = '';

// Create upload directory
$upload_dir = 'uploads/assessments/';
if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

// Get all units
$units = $pdo->prepare("SELECT u.id, u.unit_code, u.unit_name, u.unit_type, c.course_code 
    FROM course_units u 
    LEFT JOIN courses c ON u.course_id = c.id 
    WHERE u.is_active = 1 
    ORDER BY u.unit_code");
$units->execute();
$units = $units->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_assessment'])) {
    $unit_id = (int)$_POST['unit_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $max_score = (int)$_POST['max_score'];
    $passing_score = (int)$_POST['passing_score'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $assessment_type = $_POST['assessment_type'];
    $assessment_mode = $_POST['assessment_mode'];
    $allow_late_submission = isset($_POST['allow_late_submission']) ? 1 : 0;
    $max_attempts = (int)$_POST['max_attempts'];
    $assessment_delivery = $_POST['assessment_delivery'];
    $submission_instructions = trim($_POST['submission_instructions']);
    
    // Handle file upload
    $assessment_file_path = null;
    $assessment_file_name = null;
    
    if ($assessment_delivery == 'file_upload' && isset($_FILES['assessment_file']) && $_FILES['assessment_file']['error'] == 0) {
        $allowed_exts = ['pdf', 'doc', 'docx'];
        $file_ext = strtolower(pathinfo($_FILES['assessment_file']['name'], PATHINFO_EXTENSION));
        if (in_array($file_ext, $allowed_exts)) {
            $filename = time() . '_' . $user_id . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['assessment_file']['name']);
            $filepath = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['assessment_file']['tmp_name'], $filepath)) {
                $assessment_file_path = $filepath;
                $assessment_file_name = $_FILES['assessment_file']['name'];
            }
        }
    }
    
    if (empty($title)) {
        $error = "Assessment title is required.";
    } elseif ($max_score <= 0) {
        $error = "Total marks must be greater than 0.";
    } elseif ($passing_score > $max_score) {
        $error = "Passing score cannot exceed total marks.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO assessments (trainer_id, unit_id, title, description, max_score, passing_score, due_date, assessment_type, assessment_mode, allow_late_submission, max_attempts, assessment_delivery, assessment_file_path, assessment_file_name, submission_instructions, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        if ($stmt->execute([$user_id, $unit_id, $title, $description, $max_score, $passing_score, $due_date, $assessment_type, $assessment_mode, $allow_late_submission, $max_attempts, $assessment_delivery, $assessment_file_path, $assessment_file_name, $submission_instructions])) {
            $message = "Assessment created successfully!";
            header("Location: deputy_assessments.php");
            exit();
        } else {
            $error = "Failed to create assessment.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Assessment - Deputy Academics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .delivery-option { border: 2px solid #dee2e6; border-radius: 10px; padding: 15px; cursor: pointer; transition: all 0.3s; }
        .delivery-option:hover { background: #f8f9fa; border-color: #3498db; }
        .delivery-option.selected { border-color: #3498db; background: #e3f2fd; }
        .file-drop-area { border: 2px dashed #3498db; border-radius: 10px; padding: 30px; text-align: center; cursor: pointer; background: #f8f9fa; }
        .file-drop-area:hover { background: #e3f2fd; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-plus-circle"></i> Create Assessment - Deputy Academics</div>
            <div>
                <span class="badge bg-info">Department: <?php echo htmlspecialchars($department); ?></span>
                <a href="deputy_assessments.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="content-card">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Select Unit <span class="text-danger">*</span></label>
                            <select class="form-select" name="unit_id" required>
                                <option value="">-- Select Unit --</option>
                                <?php foreach($units as $unit): ?>
                                    <option value="<?php echo $unit['id']; ?>"><?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Assessment Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3"><label>Assessment Type</label><select class="form-select" name="assessment_type"><option value="theory">Theory</option><option value="practical">Practical</option><option value="both">Both</option></select></div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3"><label>Assessment Mode</label><select class="form-select" name="assessment_mode"><option value="theory">Theory</option><option value="practical">Practical</option><option value="both">Both</option></select></div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3"><label>Max Score <span class="text-danger">*</span></label><input type="number" class="form-control" name="max_score" value="100" required></div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3"><label>Passing Score</label><input type="number" class="form-control" name="passing_score" value="50"></div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3"><label>Due Date</label><input type="date" class="form-control" name="due_date"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3"><label>Max Attempts</label><input type="number" class="form-control" name="max_attempts" value="1"></div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="allow_late_submission" checked>
                            <label class="form-check-label">Allow Late Submissions</label>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Assessment Delivery</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="delivery-option text-center p-3" id="online_option" onclick="selectDelivery('online')">
                                        <i class="fas fa-laptop fa-2x text-primary"></i>
                                        <h6 class="mt-2">Online Assessment</h6>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="delivery-option text-center p-3" id="file_option" onclick="selectDelivery('file_upload')">
                                        <i class="fas fa-file-upload fa-2x text-success"></i>
                                        <h6 class="mt-2">File Upload</h6>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="assessment_delivery" id="assessment_delivery" value="online">
                        </div>
                        
                        <div id="file_section" style="display: none;">
                            <div class="file-drop-area mt-3" onclick="document.getElementById('assessment_file').click()">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-2"></i>
                                <p>Click to upload assessment file</p>
                                <input type="file" id="assessment_file" name="assessment_file" style="display: none;">
                            </div>
                            <div id="file_name_display" class="mt-2"></div>
                            <div class="mt-3"><label>Submission Instructions</label><textarea class="form-control" name="submission_instructions" rows="3"></textarea></div>
                        </div>
                        
                        <button type="submit" name="create_assessment" class="btn btn-primary w-100 mt-3">Create Assessment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function selectDelivery(type) {
            document.getElementById('assessment_delivery').value = type;
            document.getElementById('online_option').classList.remove('selected');
            document.getElementById('file_option').classList.remove('selected');
            document.getElementById(type + '_option').classList.add('selected');
            document.getElementById('file_section').style.display = type == 'file_upload' ? 'block' : 'none';
        }
        document.getElementById('assessment_file').addEventListener('change', function(e) {
            if(e.target.files.length > 0) document.getElementById('file_name_display').innerHTML = '<div class="alert alert-success">Selected: ' + e.target.files[0].name + '</div>';
        });
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>