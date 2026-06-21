<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$assessment_id = $_GET['assessment_id'] ?? 0;
$trainer_id = $_GET['trainer_id'] ?? 0;

// Get assessment details
$stmt = $pdo->prepare("SELECT a.*, u.full_name as creator_name, u.role as creator_role FROM assessments a JOIN users u ON a.trainer_id = u.id WHERE a.id = ?");
$stmt->execute([$assessment_id]);
$assessment = $stmt->fetch();

if (!$assessment) {
    header("Location: deputy_portfolios.php");
    exit();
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
    <title>Submissions - <?php echo htmlspecialchars($assessment['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .feedback-box { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 10px; border-left: 4px solid #2196f3; }
        .grade-pass { color: #27ae60; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-file-alt"></i> Submissions: <?php echo htmlspecialchars($assessment['title']); ?></div>
            <a href="deputy_staff_assessments.php?user_id=<?php echo $trainer_id; ?>&role=<?php echo $assessment['creator_role']; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <!-- Assessment Info -->
        <div class="content-card">
            <div class="row">
                <div class="col-md-3"><strong>Created by:</strong> <?php echo htmlspecialchars($assessment['creator_name']); ?> (<?php echo ucfirst($assessment['creator_role']); ?>)</div>
                <div class="col-md-3"><strong>Type:</strong> <?php echo ucfirst($assessment['assessment_type']); ?></div>
                <div class="col-md-3"><strong>Max Score:</strong> <?php echo $assessment['max_score']; ?></div>
                <div class="col-md-3"><strong>Passing Score:</strong> <?php echo $assessment['passing_score']; ?>%</div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Total Submissions</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pending']; ?></div><div>Pending</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['pass_rate']; ?>%</div><div>Pass Rate</div></div></div>
        </div>
        
        <!-- Submissions Table with Feedback -->
        <div class="content-card">
            <div class="table-responsive">
                <table id="submissionsTable" class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainee</th><th>Admission No</th><th>Department</th><th>Submitted</th><th>Score</th><th>Grade</th><th>Status</th><th>Feedback</th>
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
                                    <div class="feedback-box">
                                        <i class="fas fa-comment-dots text-primary"></i>
                                        <?php echo nl2br(htmlspecialchars($sub['feedback'])); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No feedback yet</span>
                                <?php endif; ?>
                             </div>
                         </div>
                        <?php endforeach; ?>
                        <?php if(empty($submissions)): ?>
                        <tr><td colspan="8" class="text-center">No submissions yet</div> </div>
                        <?php endif; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#submissionsTable').DataTable({ order: [[3, 'desc']] }); });</script>
</body>
</html>