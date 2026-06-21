<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Create upload directory for assessments
$upload_dir = 'uploads/assessments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Get assigned units for admin
$assigned_units = $pdo->prepare("
    SELECT DISTINCT u.id, u.unit_code, u.unit_name, u.unit_type 
    FROM trainer_unit_assignments tua 
    JOIN course_units u ON tua.unit_id = u.id 
    WHERE tua.trainer_id = ? AND tua.status = 'active' 
    ORDER BY u.unit_code
");
$assigned_units->execute([$admin_id]);
$assigned_units = $assigned_units->fetchAll();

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
    
    // Handle file upload for offline assessment
    $assessment_file_path = null;
    $assessment_file_name = null;
    $allow_file_upload = ($assessment_delivery == 'file_upload') ? 1 : 0;
    $allowed_file_types = '.pdf,.doc,.docx';
    $max_file_size = 5242880; // 5MB
    
    if ($assessment_delivery == 'file_upload') {
        if (isset($_FILES['assessment_file']) && $_FILES['assessment_file']['error'] == 0) {
            $allowed_exts = ['pdf', 'doc', 'docx'];
            $file_ext = strtolower(pathinfo($_FILES['assessment_file']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed_exts)) {
                $filename = time() . '_' . $admin_id . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['assessment_file']['name']);
                $filepath = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['assessment_file']['tmp_name'], $filepath)) {
                    $assessment_file_path = $filepath;
                    $assessment_file_name = $_FILES['assessment_file']['name'];
                } else {
                    $error = "Failed to upload assessment file.";
                }
            } else {
                $error = "Invalid file type. Only PDF, DOC, and DOCX files are allowed.";
            }
        } else {
            $error = "Please upload an assessment file.";
        }
    }
    
    if (empty($error)) {
        if (empty($title)) {
            $error = "Assessment title is required.";
        } elseif ($max_score <= 0) {
            $error = "Total marks must be greater than 0.";
        } elseif ($passing_score > $max_score) {
            $error = "Passing score cannot exceed total marks.";
        } else {
            // Insert assessment
            $stmt = $pdo->prepare("INSERT INTO assessments (trainer_id, unit_id, title, description, max_score, passing_score, due_date, assessment_type, assessment_mode, allow_late_submission, max_attempts, assessment_delivery, assessment_file_path, assessment_file_name, submission_instructions, allow_file_upload, allowed_file_types, max_file_size, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            
            $result = $stmt->execute([$admin_id, $unit_id, $title, $description, $max_score, $passing_score, $due_date, $assessment_type, $assessment_mode, $allow_late_submission, $max_attempts, $assessment_delivery, $assessment_file_path, $assessment_file_name, $submission_instructions, $allow_file_upload, $allowed_file_types, $max_file_size]);
            
            if ($result) {
                $assessment_id = $pdo->lastInsertId();
                
                if ($assessment_delivery == 'online') {
                    header("Location: admin_add_questions.php?id=" . $assessment_id);
                    exit();
                } else {
                    header("Location: admin_assessments.php?message=Assessment created successfully!");
                    exit();
                }
            } else {
                $error = "Failed to create assessment: " . print_r($stmt->errorInfo(), true);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Assessment - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .delivery-option { border: 2px solid #dee2e6; border-radius: 10px; padding: 15px; margin-bottom: 15px; cursor: pointer; transition: all 0.3s; }
        .delivery-option:hover { background: #f8f9fa; border-color: #3498db; }
        .delivery-option.selected { border-color: #3498db; background: #e3f2fd; }
        .file-drop-area { border: 2px dashed #3498db; border-radius: 10px; padding: 30px; text-align: center; cursor: pointer; background: #f8f9fa; margin-bottom: 15px; }
        .file-drop-area:hover { background: #e3f2fd; border-color: #2ecc71; }
        .selected-file { background: #d4edda; padding: 8px; border-radius: 5px; margin-top: 10px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-plus-circle"></i> Create Assessment (Admin)</div>
            <div>
                <a href="admin_assessments.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                <a href="admin_assign_units.php" class="btn btn-info"><i class="fas fa-user-plus"></i> Assign Units to Me</a>
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="content-card">
                    <h4><i class="fas fa-edit"></i> Assessment Details</h4>
                    <hr>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label>Select Unit <span class="text-danger">*</span></label>
                            <select class="form-select" name="unit_id" required>
                                <option value="">-- Choose Unit --</option>
                                <?php foreach($assigned_units as $unit): ?>
                                    <option value="<?php echo $unit['id']; ?>"><?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if(empty($assigned_units)): ?>
                                <div class="alert alert-warning mt-2">
                                    <i class="fas fa-exclamation-triangle"></i> No units assigned to you. 
                                    <a href="admin_assign_units.php" class="alert-link">Click here to assign units to yourself</a> first.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label>Assessment Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" required placeholder="e.g., Mid-Term Exam, Final Assignment">
                        </div>
                        
                        <div class="mb-3">
                            <label>Description / Instructions</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Instructions for trainees..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Assessment Type</label>
                                    <select class="form-select" name="assessment_type">
                                        <option value="theory">Theory</option>
                                        <option value="practical">Practical</option>
                                        <option value="both">Both</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Assessment Mode</label>
                                    <select class="form-select" name="assessment_mode">
                                        <option value="theory">Theory</option>
                                        <option value="practical">Practical</option>
                                        <option value="both">Both</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Max Score <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="max_score" value="100" required min="1">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Passing Score</label>
                                    <input type="number" class="form-control" name="passing_score" value="50" min="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Due Date</label>
                                    <input type="date" class="form-control" name="due_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Max Attempts</label>
                                    <input type="number" class="form-control" name="max_attempts" value="1" min="1">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="allow_late_submission" id="allow_late" checked>
                            <label class="form-check-label" for="allow_late">Allow Late Submissions</label>
                        </div>
                        
                        <div class="mb-3">
                            <label>Assessment Delivery <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="delivery-option" id="online_option" onclick="selectDelivery('online')">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-laptop fa-2x text-primary me-3"></i>
                                            <div>
                                                <h6 class="mb-0">Online Assessment</h6>
                                                <small class="text-muted">Create questions in system</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="delivery-option" id="file_option" onclick="selectDelivery('file_upload')">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-file-upload fa-2x text-success me-3"></i>
                                            <div>
                                                <h6 class="mb-0">Upload Assessment File</h6>
                                                <small class="text-muted">Upload PDF/Word document</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="assessment_delivery" id="assessment_delivery" value="online">
                        </div>
                        
                        <div id="online_fields">
                            <div class="alert alert-info mt-2">
                                <i class="fas fa-info-circle"></i> Online assessments allow you to create questions after creating the assessment.
                            </div>
                        </div>
                        
                        <div id="file_fields" style="display: none;">
                            <div class="mb-3">
                                <label>Upload Assessment File <span class="text-danger">*</span></label>
                                <div class="file-drop-area" onclick="document.getElementById('assessment_file').click()">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-2"></i>
                                    <p><strong>Click to upload</strong></p>
                                    <p class="text-muted">Supported: PDF, DOC, DOCX (Max 5MB)</p>
                                    <input type="file" id="assessment_file" name="assessment_file" accept=".pdf,.doc,.docx" style="display: none;">
                                </div>
                                <div id="file_name_display" class="text-center mt-2"></div>
                            </div>
                            <div class="mb-3">
                                <label>Submission Instructions for Trainees</label>
                                <textarea class="form-control" name="submission_instructions" rows="3" placeholder="e.g., Please submit your answers in PDF format..."></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" name="create_assessment" class="btn btn-primary w-100 mt-3" <?php echo empty($assigned_units) ? 'disabled' : ''; ?>>
                            <i class="fas fa-save"></i> Create Assessment
                        </button>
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
            
            if (type == 'online') {
                document.getElementById('online_fields').style.display = 'block';
                document.getElementById('file_fields').style.display = 'none';
                document.getElementById('assessment_file').removeAttribute('required');
            } else {
                document.getElementById('online_fields').style.display = 'none';
                document.getElementById('file_fields').style.display = 'block';
                document.getElementById('assessment_file').setAttribute('required', 'required');
            }
        }
        
        // File upload display
        const fileInput = document.getElementById('assessment_file');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    const file = e.target.files[0];
                    document.getElementById('file_name_display').innerHTML = '<div class="selected-file"><i class="fas fa-check-circle text-success"></i> ' + file.name + '</div>';
                } else {
                    document.getElementById('file_name_display').innerHTML = '';
                }
            });
        }
    </script>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>