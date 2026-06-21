<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

$assessment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get assessment details
$assessment = $pdo->prepare("
    SELECT a.*, 
           u.full_name as creator_name, 
           u.role as creator_role,
           u.department,
           uc.unit_code, 
           uc.unit_name,
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id) as submission_count,
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
           (SELECT ROUND(AVG(score), 1) FROM submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
    FROM assessments a
    JOIN users u ON a.trainer_id = u.id
    JOIN course_units uc ON a.unit_id = uc.id
    WHERE a.id = ? AND (a.visible_to_verifier = 1 OR a.is_active = 1)
");
$assessment->execute([$assessment_id]);
$assessment = $assessment->fetch();

if (!$assessment) {
    die("Assessment not found or not available for external viewing.");
}

// Get submissions if any (aggregated data)
$submissions = $pdo->prepare("
    SELECT s.*, u.full_name as trainee_name, u.registration_number
    FROM submissions s
    JOIN users u ON s.trainee_id = u.id
    WHERE s.assessment_id = ?
    ORDER BY s.submitted_at DESC
    LIMIT 20
");
$submissions->execute([$assessment_id]);
$submissions = $submissions->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($assessment['title']); ?> - Assessment View</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .assessment-header { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 40px 0; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stat-number { font-size: 28px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .file-viewer { width: 100%; height: 600px; border: none; border-radius: 8px; }
        @media (max-width: 768px) { .file-viewer { height: 400px; } }
    </style>
</head>
<body>
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <!-- Header -->
    <div class="assessment-header">
        <div class="container">
            <h1><?php echo htmlspecialchars($assessment['title']); ?></h1>
            <p class="lead">
                Created by: <?php echo htmlspecialchars($assessment['creator_name']); ?> 
                (<?php echo ucfirst(str_replace('_', ' ', $assessment['creator_role'])); ?>)<br>
                Unit: <?php echo htmlspecialchars($assessment['unit_code']); ?> - <?php echo htmlspecialchars($assessment['unit_name']); ?>
            </p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $assessment['max_score']; ?></div><div>Max Score</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $assessment['submission_count']; ?></div><div>Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $assessment['graded_count']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $assessment['avg_score'] ?: 'N/A'; ?>%</div><div>Average Score</div></div></div>
        </div>
        
        <!-- Assessment Description -->
        <div class="content-card">
            <h4><i class="fas fa-info-circle"></i> Description</h4>
            <hr>
            <p><?php echo nl2br(htmlspecialchars($assessment['description'] ?? 'No description provided.')); ?></p>
        </div>
        
        <!-- Assessment Content -->
        <div class="content-card">
            <h4><i class="fas fa-file-alt"></i> Assessment Content</h4>
            <hr>
            
            <?php if($assessment['assessment_delivery'] == 'file_upload' && $assessment['assessment_file_path']): ?>
                <!-- File Upload Assessment -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> This is a file upload assessment.
                </div>
                <?php 
                    $file_ext = strtolower(pathinfo($assessment['assessment_file_name'] ?? $assessment['assessment_file_path'], PATHINFO_EXTENSION));
                    if(in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])):
                ?>
                    <img src="<?php echo $assessment['assessment_file_path']; ?>" class="img-fluid rounded" style="max-width:100%">
                <?php elseif($file_ext == 'pdf'): ?>
                    <iframe src="<?php echo $assessment['assessment_file_path']; ?>" class="file-viewer"></iframe>
                    <div class="text-center mt-2">
                        <a href="<?php echo $assessment['assessment_file_path']; ?>" class="btn btn-primary" download>Download PDF</a>
                    </div>
                <?php elseif(in_array($file_ext, ['doc', 'docx'])): ?>
                    <iframe src="https://docs.google.com/viewer?embedded=true&url=<?php echo urlencode($assessment['assessment_file_path']); ?>" class="file-viewer"></iframe>
                    <div class="text-center mt-2">
                        <a href="<?php echo $assessment['assessment_file_path']; ?>" class="btn btn-primary" download>Download Document</a>
                    </div>
                <?php else: ?>
                    <div class="text-center p-4 border rounded bg-light">
                        <i class="fas fa-file-alt fa-4x text-primary mb-3"></i>
                        <p><strong><?php echo htmlspecialchars($assessment['assessment_file_name'] ?? 'Assessment File'); ?></strong></p>
                        <a href="<?php echo $assessment['assessment_file_path']; ?>" class="btn btn-primary" target="_blank">View/Download File</a>
                    </div>
                <?php endif; ?>
                
                <?php if($assessment['submission_instructions']): ?>
                <div class="alert alert-secondary mt-3">
                    <strong>Submission Instructions:</strong><br>
                    <?php echo nl2br(htmlspecialchars($assessment['submission_instructions'])); ?>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <!-- Online Assessment -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> This is an online assessment. Questions are managed within the system.
                </div>
                
                <?php
                // Get questions for online assessment
                $questions = $pdo->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY order_number");
                $questions->execute([$assessment_id]);
                $questions = $questions->fetchAll();
                ?>
                
                <?php if(!empty($questions)): ?>
                    <h5>Questions (<?php echo count($questions); ?>)</h5>
                    <?php foreach($questions as $index => $q): ?>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between">
                            <strong>Question <?php echo $index + 1; ?>:</strong>
                            <span class="badge bg-secondary"><?php echo $q['marks']; ?> marks</span>
                        </div>
                        <p class="mt-2"><?php echo nl2br(htmlspecialchars($q['question_text'])); ?></p>
                        <?php if($q['question_type'] == 'multiple_choice' && $q['options']): 
                            $options = json_decode($q['options'], true);
                        ?>
                            <div class="mt-2 small text-muted">
                                <strong>Options:</strong>
                                <ul>
                                    <?php foreach($options as $opt): ?>
                                        <li><?php echo htmlspecialchars($opt); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php elseif($q['question_type'] == 'true_false'): ?>
                            <div class="mt-2 small text-muted">
                                <strong>Type:</strong> True/False
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-warning">No questions have been added to this assessment yet.</div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Recent Submissions (Aggregated view) -->
        <?php if(!empty($submissions)): ?>
        <div class="content-card">
            <h4><i class="fas fa-paper-plane"></i> Recent Submissions (Last 20)</h4>
            <hr>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="table-light">
                        <tr><th>Trainee</th><th>Registration No</th><th>Submitted</th><th>Score</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($submissions as $sub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sub['trainee_name']); ?></div>
                            <td><?php echo htmlspecialchars($sub['registration_number'] ?? 'N/A'); ?></div>
                            <td><?php echo date('d M Y H:i', strtotime($sub['submitted_at'])); ?></div>
                            <td><?php echo $sub['score'] ? $sub['score'] . '%' : 'Pending'; ?></div>
                            <td><span class="badge bg-<?php echo $sub['status'] == 'graded' ? 'success' : 'warning'; ?>"><?php echo ucfirst($sub['status']); ?></span></div>
                         </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer Note -->
        <div class="alert alert-secondary text-center">
            <small><i class="fas fa-info-circle"></i> This is a read-only external verifier view. You cannot submit or modify content.</small>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>