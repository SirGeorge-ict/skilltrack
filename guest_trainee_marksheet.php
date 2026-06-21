<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

require_once 'config/db.php';

$trainee_id = $_GET['trainee_id'] ?? 0;
$college_name = getCollegeName();
$school_logo = getSchoolLogo();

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
           u.full_name as trainer_name
    FROM assessment_submissions s
    JOIN assessments a ON s.assessment_id = a.id
    JOIN users u ON a.trainer_id = u.id
    WHERE s.trainee_id = ?
    ORDER BY s.submitted_at DESC
");
$submissions->execute([$trainee_id]);
$submissions = $submissions->fetchAll();

// Calculate overall statistics
$stats = [
    'total' => count($submissions),
    'graded' => 0,
    'total_score' => 0,
    'total_max' => 0,
    'passed' => 0
];

foreach($submissions as $s) {
    if($s['status'] == 'graded') {
        $stats['graded']++;
        $stats['total_score'] += $s['score'];
        $stats['total_max'] += $s['max_score'];
        $percentage = ($s['score'] / $s['max_score']) * 100;
        if($percentage >= $s['passing_score']) {
            $stats['passed']++;
        }
    }
}
$stats['overall_percentage'] = $stats['total_max'] > 0 ? round($stats['total_score'] / $stats['total_max'] * 100, 1) : 0;
$stats['pass_rate'] = $stats['graded'] > 0 ? round($stats['passed'] / $stats['graded'] * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trainee Marksheet - External Verifier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .verifier-badge { background: #e74c3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; position: fixed; top: 10px; right: 10px; z-index: 1000; }
        .main-content { margin: 20px; }
        .marksheet-header { text-align: center; padding: 20px; background: #2c3e50; color: white; border-radius: 10px; margin-bottom: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .grade-pass { color: #27ae60; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        .external-note { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; text-align: center; font-size: 12px; margin-top: 20px; }
        @media print {
            .verifier-badge, .btn, .external-note, .no-print { display: none; }
            .marksheet-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="verifier-badge">
        <i class="fas fa-user-check"></i> External Verifier View
    </div>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                <h2><i class="fas fa-file-alt"></i> Marksheet - <?php echo htmlspecialchars($trainee['full_name']); ?></h2>
                <div>
                    <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    <a href="guest_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                </div>
            </div>
            
            <!-- Marksheet Header -->
            <div class="marksheet-header">
                <?php if($school_logo): ?>
                    <img src="<?php echo $school_logo; ?>" alt="College Logo" style="max-width: 80px; margin-bottom: 10px;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap fa-3x mb-2"></i>
                <?php endif; ?>
                <h3><?php echo htmlspecialchars($college_name); ?></h3>
                <h4>Trainee Marksheet - External Verifier Report</h4>
                <p><?php echo htmlspecialchars($trainee['full_name']); ?> (<?php echo htmlspecialchars($trainee['admission_number']); ?>)</p>
                <p>Department: <?php echo htmlspecialchars($trainee['department']); ?></p>
                <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
            
            <!-- Performance Summary -->
            <div class="row">
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total']; ?></div><div>Assessments</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['graded']; ?></div><div>Graded</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['overall_percentage']; ?>%</div><div>Overall Score</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['pass_rate']; ?>%</div><div>Pass Rate</div></div></div>
            </div>
            
            <?php if(empty($submissions)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No assessments found</h4>
                    <p>This trainee has not submitted any assessments yet.</p>
                </div>
            <?php else: ?>
                <!-- Marksheet Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="marksheetTable" class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Assessment</th>
                                        <th>Trainer</th>
                                        <th>Type</th>
                                        <th>Submitted</th>
                                        <th>Score</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Feedback</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($submissions as $sub): 
                                        $percentage = $sub['score'] ? round($sub['score'] / $sub['max_score'] * 100, 1) : 0;
                                        $passed = $percentage >= $sub['passing_score'];
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($sub['assessment_title']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($sub['trainer_name']); ?></td>
                                        <td><?php echo ucfirst($sub['assessment_type']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($sub['submitted_at'])); ?></td>
                                        <td class="<?php echo $passed ? 'grade-pass' : 'grade-fail'; ?>">
                                            <?php if($sub['status'] == 'graded'): ?>
                                                <?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?>
                                                <br><small>(<?php echo $percentage; ?>%)</small>
                                            <?php else: ?>
                                                <span class="text-muted">Not graded</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="<?php echo $passed ? 'grade-pass' : 'grade-fail'; ?>">
                                            <?php echo $sub['grade'] ?: '-'; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $sub['status'] == 'graded' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($sub['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($sub['feedback']): ?>
                                                <div class="small">
                                                    <i class="fas fa-comment-dots text-primary"></i>
                                                    <?php echo nl2br(htmlspecialchars(substr($sub['feedback'], 0, 100))); ?>
                                                    <?php if(strlen($sub['feedback']) > 100): ?>...<?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">No feedback</span>
                                            <?php endif; ?>
                                        </td>
                                     </div>
                                    <?php endforeach; ?>
                                </tbody>
                             </div>
                        </div>
                    </div>
                </div>
                
                <!-- Performance Summary Card -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h5>Performance Summary</h5>
                        <div class="progress mb-3" style="height: 30px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $stats['pass_rate']; ?>%" aria-valuenow="<?php echo $stats['pass_rate']; ?>" aria-valuemin="0" aria-valuemax="100">
                                Passed: <?php echo $stats['passed']; ?>
                            </div>
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo 100 - $stats['pass_rate']; ?>%" aria-valuenow="<?php echo 100 - $stats['pass_rate']; ?>" aria-valuemin="0" aria-valuemax="100">
                                Failed: <?php echo $stats['graded'] - $stats['passed']; ?>
                            </div>
                        </div>
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <div class="h6 mb-0">📊 Overall Score</div>
                                    <strong class="text-primary"><?php echo $stats['overall_percentage']; ?>%</strong>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <div class="h6 mb-0">✅ Assessments Passed</div>
                                    <strong class="text-success"><?php echo $stats['passed']; ?> / <?php echo $stats['graded']; ?></strong>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <div class="h6 mb-0">⭐ Average Grade</div>
                                    <?php
                                    $avg_grade = '';
                                    if($stats['overall_percentage'] >= 80) $avg_grade = 'A';
                                    elseif($stats['overall_percentage'] >= 70) $avg_grade = 'B';
                                    elseif($stats['overall_percentage'] >= 60) $avg_grade = 'C';
                                    elseif($stats['overall_percentage'] >= 50) $avg_grade = 'D';
                                    else $avg_grade = 'F';
                                    ?>
                                    <strong class="text-info"><?php echo $avg_grade; ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Legend -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6>Legend:</h6>
                        <ul class="list-inline">
                            <li class="list-inline-item"><span class="text-success">●</span> Pass (≥50%)</li>
                            <li class="list-inline-item"><span class="text-danger">●</span> Fail (&lt;50%)</li>
                            <li class="list-inline-item"><span class="text-muted">⏳</span> Pending Grading</li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- External View Note -->
    <div class="external-note no-print">
        <i class="fas fa-info-circle"></i> You are viewing as an external verifier. This report is for quality assurance purposes.
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#marksheetTable').DataTable({ order: [[3, 'desc']] }); });</script>
</body>
</html>