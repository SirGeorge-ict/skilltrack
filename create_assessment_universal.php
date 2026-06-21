<?php
require_once 'config/db.php';

// Allow ALL roles that can create assessments
$allowed_roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = '';
$error = '';

// Create upload directory
$upload_dir = 'uploads/assessments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Get units based on role
if (in_array($user_role, ['admin', 'principal', 'deputy_academics', 'assessment_officer'])) {
    // These roles can see all units
    $units = $pdo->prepare("
        SELECT u.id, u.unit_code, u.unit_name, u.unit_type, c.course_code 
        FROM course_units u 
        LEFT JOIN courses c ON u.course_id = c.id 
        WHERE u.is_active = 1 
        ORDER BY u.unit_code
    ");
    $units->execute();
} else {
    // Trainers and HODs only see their assigned units
    $units = $pdo->prepare("
        SELECT DISTINCT u.id, u.unit_code, u.unit_name, u.unit_type, c.course_code 
        FROM trainer_unit_assignments tua 
        JOIN course_units u ON tua.unit_id = u.id 
        LEFT JOIN courses c ON u.course_id = c.id 
        WHERE tua.trainer_id = ? AND tua.status = 'active' 
        ORDER BY u.unit_code
    ");
    $units->execute([$user_id]);
}
$units = $units->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_assessment'])) {
    
    // Get form data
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
    
    // File upload variables
    $assessment_file_path = null;
    $assessment_file_name = null;
    $allow_file_upload = 0;
    
    // Check if we're in file upload mode
    if ($assessment_delivery == 'file_upload') {
        $allow_file_upload = 1;
        
        if (isset($_FILES['assessment_file']) && $_FILES['assessment_file']['error'] == 0 && $_FILES['assessment_file']['size'] > 0) {
            $allowed_exts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'];
            $file_ext = strtolower(pathinfo($_FILES['assessment_file']['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed_exts)) {
                $filename = time() . '_' . $user_id . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['assessment_file']['name']);
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['assessment_file']['tmp_name'], $filepath)) {
                    $assessment_file_path = $filepath;
                    $assessment_file_name = $_FILES['assessment_file']['name'];
                } else {
                    $error = "Failed to save uploaded file.";
                }
            } else {
                $error = "Invalid file type. Allowed: PDF, DOC, DOCX, PPT, XLS";
            }
        } else {
            if (!isset($_FILES['assessment_file'])) {
                $error = "No file was uploaded. Please select a file.";
            } elseif ($_FILES['assessment_file']['error'] == 4) {
                $error = "Please select a file to upload.";
            } elseif ($_FILES['assessment_file']['error'] == 1 || $_FILES['assessment_file']['error'] == 2) {
                $error = "File is too large. Maximum size is 40MB.";
            } else {
                $error = "File upload error. Error code: " . $_FILES['assessment_file']['error'];
            }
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
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO assessments (trainer_id, unit_id, title, description, max_score, passing_score, due_date, assessment_type, assessment_mode, allow_late_submission, max_attempts, assessment_delivery, assessment_file_path, assessment_file_name, allow_file_upload, submission_instructions, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            
            if ($stmt->execute([$user_id, $unit_id, $title, $description, $max_score, $passing_score, $due_date, $assessment_type, $assessment_mode, $allow_late_submission, $max_attempts, $assessment_delivery, $assessment_file_path, $assessment_file_name, $allow_file_upload, $submission_instructions])) {
                $assessment_id = $pdo->lastInsertId();
                
                if ($assessment_delivery == 'online') {
                    // Redirect to add questions based on role
                    if (in_array($user_role, ['admin'])) {
                        header("Location: admin_add_questions.php?id=" . $assessment_id);
                    } elseif (in_array($user_role, ['principal', 'deputy_academics', 'assessment_officer'])) {
                        header("Location: add_questions_universal.php?id=" . $assessment_id);
                    } else {
                        header("Location: trainer_add_questions.php?id=" . $assessment_id);
                    }
                } else {
                    // Redirect to assessments list based on role
                    if (in_array($user_role, ['admin'])) {
                        header("Location: admin_assessments.php?message=Assessment+created+successfully");
                    } elseif (in_array($user_role, ['principal', 'deputy_academics', 'assessment_officer'])) {
                        header("Location: my_assessments_universal.php?message=Assessment+created+successfully");
                    } else {
                        header("Location: trainer_assessments.php?message=Assessment+created+successfully");
                    }
                }
                exit();
            } else {
                $error = "Database error: Could not create assessment.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Assessment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .delivery-option { border: 2px solid #dee2e6; border-radius: 10px; padding: 15px; cursor: pointer; transition: all 0.3s; }
        .delivery-option:hover { background: #f8f9fa; border-color: #3498db; }
        .delivery-option.selected { border-color: #3498db; background: #e3f2fd; }
        .file-upload-wrapper { border: 2px dashed #3498db; border-radius: 10px; padding: 20px; text-align: center; background: #f8f9fa; margin-bottom: 10px; transition: all 0.3s; }
        .file-upload-wrapper:hover { background: #e3f2fd; border-color: #2ecc71; }
        .file-upload-wrapper.has-file { border-color: #27ae60; background: #d4edda; }
        .selected-file { background: #d4edda; padding: 10px; border-radius: 5px; margin-top: 10px; border: 1px solid #27ae60; }
        #assessment_file { display: block; width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; margin-top: 10px; background: white; }
        .form-label { font-weight: 500; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-plus-circle"></i> Create Assessment</div>
            <a href="javascript:history.back()" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="content-card">
                    <form method="POST" enctype="multipart/form-data" id="assessmentForm">
                        <div class="mb-3">
                            <label class="form-label">Select Unit <span class="text-danger">*</span></label>
                            <select class="form-select" name="unit_id" required>
                                <option value="">-- Select Unit --</option>
                                <?php foreach($units as $unit): ?>
                                    <option value="<?php echo $unit['id']; ?>"><?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if(empty($units)): ?>
                                <div class="alert alert-warning mt-2">No units available. Please contact administrator.</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Assessment Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" required placeholder="e.g., Mid-Term Exam, Final Assignment">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description / Instructions</label>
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
                            <label class="form-label">Assessment Delivery <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="delivery-option text-center" id="online_option" onclick="selectDelivery('online')">
                                        <i class="fas fa-laptop fa-2x text-primary"></i>
                                        <h6 class="mt-2 mb-0">Online Assessment</h6>
                                        <small>Create questions in system</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="delivery-option text-center" id="file_option" onclick="selectDelivery('file_upload')">
                                        <i class="fas fa-file-upload fa-2x text-success"></i>
                                        <h6 class="mt-2 mb-0">Upload Assessment File</h6>
                                        <small>Upload PDF/Word document</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="assessment_delivery" id="assessment_delivery" value="online">
                        </div>
                        
                        <div id="online_section">
                            <div class="alert alert-info mt-2">
                                <i class="fas fa-info-circle"></i> You will add questions after creating the assessment.
                            </div>
                        </div>
                        
                        <div id="file_section" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label">Upload Assessment File <span class="text-danger">*</span></label>
                                
                                <div class="file-upload-wrapper" id="fileUploadWrapper">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-2"></i>
                                    <p><strong>Click to upload assessment file</strong></p>
                                    <p class="text-muted">Supported: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX (Max 5MB)</p>
                                    <input type="file" id="assessment_file" name="assessment_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                                </div>
                                <div id="file_name_display" class="text-center"></div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Submission Instructions for Trainees</label>
                                <textarea class="form-control" name="submission_instructions" rows="3" placeholder="e.g., Please submit your answers in PDF format, name your file as StudentID_Name.pdf, etc."></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" name="create_assessment" class="btn btn-primary w-100 mt-3" <?php echo empty($units) ? 'disabled' : ''; ?>>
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
                document.getElementById('online_section').style.display = 'block';
                document.getElementById('file_section').style.display = 'none';
                document.getElementById('assessment_file').removeAttribute('required');
            } else {
                document.getElementById('online_section').style.display = 'none';
                document.getElementById('file_section').style.display = 'block';
                document.getElementById('assessment_file').setAttribute('required', 'required');
            }
        }
        
        const fileInput = document.getElementById('assessment_file');
        const fileWrapper = document.getElementById('fileUploadWrapper');
        const fileNameDisplay = document.getElementById('file_name_display');
        
        fileInput.addEventListener('change', function(e) {
            if (e.target.files.length > 0) {
                const file = e.target.files[0];
                const fileSize = (file.size / 1024 / 1024).toFixed(2);
                
                fileNameDisplay.innerHTML = '<div class="selected-file"><i class="fas fa-check-circle text-success"></i> <strong>' + file.name + '</strong> (' + fileSize + ' MB)</div>';
                fileWrapper.classList.add('has-file');
                fileWrapper.querySelector('.text-muted').textContent = 'File selected successfully! Click to change.';
            } else {
                fileNameDisplay.innerHTML = '';
                fileWrapper.classList.remove('has-file');
                fileWrapper.querySelector('.text-muted').textContent = 'Supported: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX (Max 5MB)';
            }
        });
    </script>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>