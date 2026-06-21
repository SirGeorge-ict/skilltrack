<?php
session_start();

// Check if guest has valid access
if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

require_once 'config/db.php';

$trainer_id = $_GET['trainer_id'] ?? 0;

// Get trainer info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'trainer'");
$stmt->execute([$trainer_id]);
$trainer = $stmt->fetch();

if (!$trainer) {
    die("Trainer not found");
}

// Get all assessments for this trainer
$assessments = $pdo->prepare("
    SELECT a.*, 
           (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id) as submission_count,
           (SELECT COUNT(*) FROM assessment_submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
           (SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
    FROM assessments a
    WHERE a.trainer_id = ?
    ORDER BY a.created_at DESC
");
$assessments->execute([$trainer_id]);
$assessments = $assessments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trainer Assessments - External Verifier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .main-content { margin: 20px; }
        .assessment-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .assessment-card:hover { transform: translateY(-5px); }
        .status-published { background: #27ae60; color: white; padding: 3px 10px; border-radius: 20px; font-size: 12px; }
        .status-draft { background: #e74c3c; color: white; padding: 3px 10px; border-radius: 20px; font-size: 12px; }
        .stat-box { text-align: center; padding: 10px; background: #f8f9fa; border-radius: 5px; }
        .external-note { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; text-align: center; font-size: 12px; margin-top: 20px; }
    </style>
</head>
<body>
    <!-- External Verifier Badge -->
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-tasks"></i> Assessments by <?php echo htmlspecialchars($trainer['full_name']); ?></h2>
                <a href="guest_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Portfolios</a>
            </div>
            
            <!-- Trainer Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4"><strong>Trainer:</strong> <?php echo htmlspecialchars($trainer['full_name']); ?></div>
                        <div class="col-md-4"><strong>Email:</strong> <?php echo htmlspecialchars($trainer['email']); ?></div>
                        <div class="col-md-4"><strong>Department:</strong> <?php echo htmlspecialchars($trainer['department']); ?></div>
                    </div>
                </div>
            </div>
            
            <?php if(empty($assessments)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No assessments found</h4>
                    <p>This trainer has not created any assessments yet.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach($assessments as $assessment): ?>
                    <div class="col-md-6">
                        <div class="assessment-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5><?php echo htmlspecialchars($assessment['title']); ?></h5>
                                <span class="<?php echo $assessment['is_public'] ? 'status-published' : 'status-draft'; ?>">
                                    <?php echo $assessment['is_public'] ? 'Published' : 'Draft'; ?>
                                </span>
                            </div>
                            <p class="text-muted small"><?php echo htmlspecialchars(substr($assessment['description'], 0, 100)); ?></p>
                            <p><strong>Type:</strong> <?php echo ucfirst($assessment['assessment_type']); ?> | 
                               <strong>Max Score:</strong> <?php echo $assessment['max_score']; ?> | 
                               <strong>Passing:</strong> <?php echo $assessment['passing_score']; ?>%</p>
                            <?php if($assessment['due_date']): ?>
                                <p><strong>Due Date:</strong> <?php echo date('d/m/Y', strtotime($assessment['due_date'])); ?></p>
                            <?php endif; ?>
                            
                            <div class="row mt-2">
                                <div class="col-4"><div class="stat-box"><small>Submissions</small><br><strong><?php echo $assessment['submission_count']; ?></strong></div></div>
                                <div class="col-4"><div class="stat-box"><small>Graded</small><br><strong><?php echo $assessment['graded_count']; ?></strong></div></div>
                                <div class="col-4"><div class="stat-box"><small>Avg Score</small><br><strong><?php echo $assessment['avg_score'] ?: 'N/A'; ?></strong></div></div>
                            </div>
                            
                            <?php if($assessment['file_path']): ?>
                                <div class="mt-2">
                                    <a href="<?php echo $assessment['file_path']; ?>" class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-download"></i> Download Assessment Material
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <a href="guest_assessment_submissions.php?assessment_id=<?php echo $assessment['id']; ?>&trainer_id=<?php echo $trainer_id; ?>" class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-eye"></i> View All Submissions
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- External View Note -->
    <div class="external-note">
        <i class="fas fa-info-circle"></i> You are viewing as an external verifier. This view is read-only.
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
</body>
</html>