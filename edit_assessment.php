<?php
require_once 'config/db.php';

$allowed_roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$assessment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Get assessment details
$assessment = $pdo->prepare("
    SELECT a.*, u.unit_code, u.unit_name, u.unit_type
    FROM assessments a
    JOIN course_units u ON a.unit_id = u.id
    WHERE a.id = ? AND a.trainer_id = ?
");
$assessment->execute([$assessment_id, $user_id]);
$assessment = $assessment->fetch();

if (!$assessment) {
    header("Location: " . (in_array($user_role, ['trainer', 'hod']) ? 'trainer_assessments.php' : 
                           ($user_role == 'admin' ? 'admin_assessments.php' : 'my_assessments_universal.php')));
    exit();
}

// Check if assessment can be edited (no submissions)
$sub_count = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE assessment_id = ?");
$sub_count->execute([$assessment_id]);
$has_submissions = $sub_count->fetchColumn() > 0;

// Get units for dropdown
$units = $pdo->prepare("SELECT id, unit_code, unit_name FROM course_units WHERE is_active = 1 ORDER BY unit_code");
$units->execute();
$units = $units->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_assessment'])) {
    if ($has_submissions) {
        $error = "Cannot edit assessment that already has submissions.";
    } else {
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
        
        if (empty($title)) {
            $error = "Assessment title is required.";
        } elseif ($max_score <= 0) {
            $error = "Total marks must be greater than 0.";
        } elseif ($passing_score > $max_score) {
            $error = "Passing score cannot exceed total marks.";
        } else {
            $stmt = $pdo->prepare("UPDATE assessments SET 
                unit_id = ?, 
                title = ?, 
                description = ?, 
                max_score = ?, 
                passing_score = ?, 
                due_date = ?, 
                assessment_type = ?, 
                assessment_mode = ?, 
                allow_late_submission = ?, 
                max_attempts = ? 
                WHERE id = ? AND trainer_id = ?");
            
            if ($stmt->execute([$unit_id, $title, $description, $max_score, $passing_score, $due_date, 
                               $assessment_type, $assessment_mode, $allow_late_submission, $max_attempts, 
                               $assessment_id, $user_id])) {
                $message = "Assessment updated successfully!";
                if (function_exists('logAction')) {
                    logAction($user_id, 'Edit Assessment', "Edited assessment ID: $assessment_id");
                }
                // Refresh assessment data
                $stmt = $pdo->prepare("SELECT a.*, u.unit_code, u.unit_name, u.unit_type 
                                       FROM assessments a JOIN course_units u ON a.unit_id = u.id 
                                       WHERE a.id = ? AND a.trainer_id = ?");
                $stmt->execute([$assessment_id, $user_id]);
                $assessment = $stmt->fetch();
            } else {
                $error = "Failed to update assessment.";
            }
        }
    }
}

// Determine back link
$back_link = 'dashboard.php';
if (in_array($user_role, ['trainer', 'hod'])) {
    $back_link = 'trainer_assessments.php';
} elseif ($user_role == 'admin') {
    $back_link = 'admin_assessments.php';
} elseif (in_array($user_role, ['principal', 'deputy_academics', 'assessment_officer'])) {
    $back_link = 'my_assessments_universal.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Assessment - <?php echo htmlspecialchars($assessment['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .readonly-field { background: #e9ecef; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-edit"></i> Edit Assessment</div>
            <a href="<?php echo $back_link; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($has_submissions): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> 
                <strong>Warning:</strong> This assessment already has <strong><?php echo $has_submissions; ?></strong> submission(s). 
                You cannot edit the assessment details once submissions have been made.
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="content-card">
                    <h4><i class="fas fa-edit"></i> Assessment Details</h4>
                    <hr>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Assessment ID</label>
                            <input type="text" class="form-control readonly-field" value="<?php echo $assessment['id']; ?>" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Unit <span class="text-danger">*</span></label>
                            <select class="form-select" name="unit_id" <?php echo $has_submissions ? 'disabled' : 'required'; ?>>
                                <option value="">-- Select Unit --</option>
                                <?php foreach($units as $unit): ?>
                                    <option value="<?php echo $unit['id']; ?>" <?php echo ($unit['id'] == $assessment['unit_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($unit['unit_code'] . ' - ' . $unit['unit_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if($has_submissions): ?>
                                <small class="text-warning">Cannot change unit - submissions exist</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Assessment Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($assessment['title']); ?>" <?php echo $has_submissions ? 'disabled' : 'required'; ?>>
                            <?php if($has_submissions): ?>
                                <small class="text-warning">Cannot change title - submissions exist</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" <?php echo $has_submissions ? 'disabled' : ''; ?>><?php echo htmlspecialchars($assessment['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Assessment Type</label>
                                    <select class="form-select" name="assessment_type" <?php echo $has_submissions ? 'disabled' : ''; ?>>
                                        <option value="theory" <?php echo $assessment['assessment_type'] == 'theory' ? 'selected' : ''; ?>>Theory</option>
                                        <option value="practical" <?php echo $assessment['assessment_type'] == 'practical' ? 'selected' : ''; ?>>Practical</option>
                                        <option value="both" <?php echo $assessment['assessment_type'] == 'both' ? 'selected' : ''; ?>>Both</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Assessment Mode</label>
                                    <select class="form-select" name="assessment_mode" <?php echo $has_submissions ? 'disabled' : ''; ?>>
                                        <option value="theory" <?php echo $assessment['assessment_mode'] == 'theory' ? 'selected' : ''; ?>>Theory</option>
                                        <option value="practical" <?php echo $assessment['assessment_mode'] == 'practical' ? 'selected' : ''; ?>>Practical</option>
                                        <option value="both" <?php echo $assessment['assessment_mode'] == 'both' ? 'selected' : ''; ?>>Both</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Max Score <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="max_score" value="<?php echo $assessment['max_score']; ?>" <?php echo $has_submissions ? 'disabled' : 'required'; ?> min="1">
                                    <?php if($has_submissions): ?>
                                        <small class="text-warning">Cannot change max score - submissions exist</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Passing Score</label>
                                    <input type="number" class="form-control" name="passing_score" value="<?php echo $assessment['passing_score']; ?>" min="0" <?php echo $has_submissions ? 'disabled' : ''; ?>>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Due Date</label>
                                    <input type="date" class="form-control" name="due_date" value="<?php echo $assessment['due_date']; ?>" <?php echo $has_submissions ? 'disabled' : ''; ?>>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Max Attempts</label>
                                    <input type="number" class="form-control" name="max_attempts" value="<?php echo $assessment['max_attempts']; ?>" min="1" <?php echo $has_submissions ? 'disabled' : ''; ?>>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="allow_late_submission" id="allow_late" <?php echo $assessment['allow_late_submission'] ? 'checked' : ''; ?> <?php echo $has_submissions ? 'disabled' : ''; ?>>
                            <label class="form-check-label" for="allow_late">Allow Late Submissions</label>
                        </div>
                        
                        <div class="mb-3">
                            <label>Delivery Type</label>
                            <input type="text" class="form-control readonly-field" value="<?php echo ucfirst(str_replace('_', ' ', $assessment['assessment_delivery'])); ?>" disabled>
                            <small class="text-muted">Delivery type cannot be changed after creation.</small>
                        </div>
                        
                        <?php if($assessment['assessment_delivery'] == 'file_upload' && $assessment['assessment_file_name']): ?>
                            <div class="mb-3">
                                <label>Uploaded File</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-file"></i></span>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($assessment['assessment_file_name']); ?>" disabled>
                                    <a href="<?php echo $assessment['assessment_file_path']; ?>" class="btn btn-info" download>Download</a>
                                </div>
                                <small class="text-muted">File upload assessments cannot be edited. Create a new assessment if you need changes.</small>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(!$has_submissions && $assessment['assessment_delivery'] != 'file_upload'): ?>
                            <button type="submit" name="update_assessment" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Update Assessment
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary w-100" disabled>
                                <i class="fas fa-lock"></i> Assessment Locked (Has Submissions)
                            </button>
                            <p class="text-muted text-center mt-2">To make changes, delete the assessment and create a new one.</p>
                        <?php endif; ?>
                    </form>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between">
                        <a href="<?php echo $back_link; ?>" class="btn btn-secondary">Cancel</a>
                        <?php if(!$has_submissions): ?>
                            <a href="<?php echo $back_link; ?>?delete=<?php echo $assessment['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this assessment? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete Assessment
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>