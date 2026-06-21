<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

require_once 'config/db.php';

$assessment_id = $_GET['assessment_id'] ?? 0;
$trainer_id = $_GET['trainer_id'] ?? 0;

// Get assessment details
$stmt = $pdo->prepare("SELECT a.*, u.full_name as trainer_name FROM assessments a JOIN users u ON a.trainer_id = u.id WHERE a.id = ?");
$stmt->execute([$assessment_id]);
$assessment = $stmt->fetch();

if (!$assessment) {
    die("Assessment not found");
}

// Get submissions for this assessment
$submissions = $pdo->prepare("
    SELECT s.*, u.full_name as trainee_name, u.admission_number, u.department
    FROM assessment_submissions s
    JOIN users u ON s.trainee_id = u.id
    WHERE s.assessment_id = ?
    ORDER BY s.submitted_at DESC
");
$submissions->execute([$assessment_id]);
$submissions = $submissions->fetchAll();

// Calculate statistics
$stats = [
    'total' => count($submissions),
    'graded' => 0,
    'pending' => 0,
    'avg_score' => 0,
    'pass_count' => 0
];
$total_score = 0;

foreach($submissions as $s) {
    if($s['status'] == 'graded') {
        $stats['graded']++;
        $total_score += $s['score'];
        $percentage = ($s['score'] / $assessment['max_score']) * 100;
        if($percentage >= $assessment['passing_score']) {
            $stats['pass_count']++;
        }
    } else {
        $stats['pending']++;
    }
}
$stats['avg_score'] = $stats['graded'] > 0 ? round($total_score / $stats['graded'], 1) : 0;
$stats['pass_rate'] = $stats['graded'] > 0 ? round($stats['pass_count'] / $stats['graded'] * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Submissions - External Verifier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .main-content { margin: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .feedback-box { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 10px; border-left: 4px solid #2196f3; }
        .grade-pass { color: #27ae60; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        .submission-details { cursor: pointer; }
        .external-note { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; text-align: center; font-size: 12px; margin-top: 20px; }
        .document-viewer { width: 100%; height: 400px; border: none; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-file-alt"></i> Submissions: <?php echo htmlspecialchars($assessment['title']); ?></h2>
                <a href="guest_trainer_assessments.php?trainer_id=<?php echo $trainer_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
            
            <!-- Assessment Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3"><strong>Trainer:</strong> <?php echo htmlspecialchars($assessment['trainer_name']); ?></div>
                        <div class="col-md-3"><strong>Type:</strong> <?php echo ucfirst($assessment['assessment_type']); ?></div>
                        <div class="col-md-3"><strong>Max Score:</strong> <?php echo $assessment['max_score']; ?></div>
                        <div class="col-md-3"><strong>Passing Score:</strong> <?php echo $assessment['passing_score']; ?>%</div>
                    </div>
                    <?php if($assessment['file_path']): ?>
                        <div class="row mt-2">
                            <div class="col-12">
                                <strong>Assessment Material:</strong>
                                <a href="<?php echo $assessment['file_path']; ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="row">
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Total Submissions</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pending']; ?></div><div>Pending</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['pass_rate']; ?>%</div><div>Pass Rate</div></div></div>
            </div>
            
            <!-- Submissions Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="submissionsTable" class="table table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th>Trainee</th><th>Admission No</th><th>Department</th><th>Submitted</th><th>Score</th><th>Grade</th><th>Status</th><th>Feedback</th><th>Submission</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($submissions as $sub): 
                                    $percentage = $sub['score'] ? round($sub['score'] / $assessment['max_score'] * 100, 1) : 0;
                                    $passed = $percentage >= $assessment['passing_score'];
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($sub['trainee_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($sub['admission_number']); ?></td>
                                    <td><?php echo htmlspecialchars($sub['department']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($sub['submitted_at'])); ?></td>
                                    <td>
                                        <?php if($sub['status'] == 'graded'): ?>
                                            <strong><?php echo $sub['score']; ?>/<?php echo $assessment['max_score']; ?></strong>
                                            <br><small>(<?php echo $percentage; ?>%)</small>
                                        <?php else: ?>
                                            <span class="text-muted">Not graded</span>
                                        <?php endif; ?>
                                     </div>
                                    <td class="<?php echo $passed ? 'grade-pass' : 'grade-fail'; ?>">
                                        <?php echo $sub['grade'] ?: '-'; ?>
                                     </div>
                                    <td>
                                        <span class="badge bg-<?php echo $sub['status'] == 'graded' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($sub['status']); ?>
                                        </span>
                                     </div>
                                    <td>
                                        <?php if($sub['feedback']): ?>
                                            <div class="feedback-box small">
                                                <i class="fas fa-comment-dots text-primary"></i>
                                                <?php echo nl2br(htmlspecialchars(substr($sub['feedback'], 0, 100))); ?>
                                                <?php if(strlen($sub['feedback']) > 100): ?>...<?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">No feedback</span>
                                        <?php endif; ?>
                                     </div>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="viewSubmission(<?php echo $sub['id']; ?>, <?php echo $assessment['max_score']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                     </div>
                                 </div>
                                <?php endforeach; ?>
                                <?php if(empty($submissions)): ?>
                                <tr><td colspan="9" class="text-center">No submissions yet</div> </div>
                                <?php endif; ?>
                            </tbody>
                         </div>
                    </div>
                </div>
            </div>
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
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() { 
            $('#submissionsTable').DataTable({ order: [[3, 'desc']] }); 
        });
        
        function viewSubmission(id, maxScore) {
            $.get('guest_submission_details.php?id=' + id + '&max_score=' + maxScore, function(data) {
                document.getElementById('submissionDetails').innerHTML = data;
                new bootstrap.Modal(document.getElementById('submissionModal')).show();
            });
        }
    </script>
</body>
</html>