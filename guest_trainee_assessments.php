<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

require_once 'config/db.php';

$trainee_id = $_GET['trainee_id'] ?? 0;

// Get trainee info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'trainee'");
$stmt->execute([$trainee_id]);
$trainee = $stmt->fetch();

if (!$trainee) {
    die("Trainee not found");
}

// Get all submissions by this trainee
$submissions = $pdo->prepare("
    SELECT s.*, a.title as assessment_title, a.assessment_type, a.max_score, a.passing_score,
           u.full_name as trainer_name, u.department as trainer_department
    FROM assessment_submissions s
    JOIN assessments a ON s.assessment_id = a.id
    JOIN users u ON a.trainer_id = u.id
    WHERE s.trainee_id = ?
    ORDER BY s.submitted_at DESC
");
$submissions->execute([$trainee_id]);
$submissions = $submissions->fetchAll();

// Calculate statistics
$stats = [
    'total' => count($submissions),
    'graded' => 0,
    'pending' => 0,
    'avg_score' => 0,
    'passed' => 0,
    'failed' => 0
];
$total_score = 0;

foreach($submissions as $s) {
    if($s['status'] == 'graded') {
        $stats['graded']++;
        $total_score += $s['score'];
        $percentage = ($s['score'] / $s['max_score']) * 100;
        if($percentage >= $s['passing_score']) {
            $stats['passed']++;
        } else {
            $stats['failed']++;
        }
    } else {
        $stats['pending']++;
    }
}
$stats['avg_score'] = $stats['graded'] > 0 ? round($total_score / $stats['graded'], 1) : 0;
$stats['pass_rate'] = $stats['graded'] > 0 ? round($stats['passed'] / $stats['graded'] * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trainee Assessments - External Verifier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .main-content { margin: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .submission-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .submission-card:hover { transform: translateY(-5px); }
        .grade-pass { color: #27ae60; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        .status-graded { background: #27ae60; color: white; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .status-pending { background: #f39c12; color: white; padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .feedback-box { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 10px; border-left: 4px solid #2196f3; }
        .external-note { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; text-align: center; font-size: 12px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-clipboard-list"></i> Assessments by <?php echo htmlspecialchars($trainee['full_name']); ?></h2>
                <a href="guest_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Portfolios</a>
            </div>
            
            <!-- Trainee Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4"><strong>Trainee:</strong> <?php echo htmlspecialchars($trainee['full_name']); ?></div>
                        <div class="col-md-4"><strong>Admission No:</strong> <?php echo htmlspecialchars($trainee['admission_number']); ?></div>
                        <div class="col-md-4"><strong>Department:</strong> <?php echo htmlspecialchars($trainee['department']); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="row">
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Total Assessments</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pending']; ?></div><div>Pending</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_score']; ?>%</div><div>Average Score</div></div></div>
            </div>
            
            <div class="row">
                <div class="col-md-6"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['passed']; ?></div><div>Passed</div></div></div>
                <div class="col-md-6"><div class="stat-card"><div class="stat-number text-danger"><?php echo $stats['failed']; ?></div><div>Failed</div></div></div>
            </div>
            
            <?php if(empty($submissions)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No assessments found</h4>
                    <p>This trainee has not submitted any assessments yet.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach($submissions as $sub): 
                        $percentage = $sub['score'] ? round($sub['score'] / $sub['max_score'] * 100, 1) : 0;
                        $passed = $percentage >= $sub['passing_score'];
                    ?>
                    <div class="col-md-6">
                        <div class="submission-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5><?php echo htmlspecialchars($sub['assessment_title']); ?></h5>
                                <span class="<?php echo $sub['status'] == 'graded' ? 'status-graded' : 'status-pending'; ?>">
                                    <?php echo ucfirst($sub['status']); ?>
                                </span>
                            </div>
                            <p class="text-muted small">
                                <strong>Trainer:</strong> <?php echo htmlspecialchars($sub['trainer_name']); ?> | 
                                <strong>Type:</strong> <?php echo ucfirst($sub['assessment_type']); ?>
                            </p>
                            
                            <div class="row text-center mt-3">
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="h6 mb-0">Score</div>
                                        <?php if($sub['status'] == 'graded'): ?>
                                            <strong class="<?php echo $passed ? 'grade-pass' : 'grade-fail'; ?>">
                                                <?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?>
                                            </strong>
                                            <br><small>(<?php echo $percentage; ?>%)</small>
                                        <?php else: ?>
                                            <span class="text-muted">Pending</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-2">
                                        <div class="h6 mb-0">Grade</div>
                                        <?php if($sub['status'] == 'graded'): ?>
                                            <strong class="<?php echo $passed ? 'grade-pass' : 'grade-fail'; ?>">
                                                <?php echo $sub['grade']; ?>
                                            </strong>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($sub['feedback']): ?>
                                <div class="feedback-box mt-3">
                                    <i class="fas fa-comment-dots text-primary"></i>
                                    <strong>Trainer Feedback:</strong>
                                    <p class="mt-1 mb-0"><?php echo nl2br(htmlspecialchars($sub['feedback'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <button class="btn btn-sm btn-info" onclick="viewSubmission(<?php echo $sub['id']; ?>, <?php echo $sub['max_score']; ?>)">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <?php if($sub['submission_text']): ?>
                                    <button class="btn btn-sm btn-secondary" onclick="viewAnswer(<?php echo $sub['id']; ?>)">
                                        <i class="fas fa-pen"></i> View Answer
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Submission Details Modal -->
    <div class="modal fade" id="submissionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Submission Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="submissionDetails">
                    Loading...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- External View Note -->
    <div class="external-note">
        <i class="fas fa-info-circle"></i> You are viewing as an external verifier. This view is read-only.
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewSubmission(id, maxScore) {
            $.get('guest_submission_details.php?id=' + id + '&max_score=' + maxScore, function(data) {
                document.getElementById('submissionDetails').innerHTML = data;
                new bootstrap.Modal(document.getElementById('submissionModal')).show();
            });
        }
        
        function viewAnswer(id) {
            $.get('guest_submission_answer.php?id=' + id, function(data) {
                document.getElementById('submissionDetails').innerHTML = data;
                new bootstrap.Modal(document.getElementById('submissionModal')).show();
            });
        }
    </script>
</body>
</html>