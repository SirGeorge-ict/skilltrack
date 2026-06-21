<?php
session_start();

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

require_once 'config/db.php';

$trainer_id = $_GET['trainer_id'] ?? 0;
$college_name = getCollegeName();
$school_logo = getSchoolLogo();

// Get trainer info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'trainer'");
$stmt->execute([$trainer_id]);
$trainer = $stmt->fetch();

if (!$trainer) {
    die("Trainer not found");
}

// Get all assessments for this trainer
$assessments = $pdo->prepare("SELECT id, title, assessment_type, max_score FROM assessments WHERE trainer_id = ? ORDER BY created_at");
$assessments->execute([$trainer_id]);
$assessments = $assessments->fetchAll();

// Get all trainees who have submitted to any of these assessments
$trainees_data = [];
foreach($assessments as $assessment) {
    $submissions = $pdo->prepare("
        SELECT s.*, u.full_name as trainee_name, u.admission_number, u.department
        FROM assessment_submissions s
        JOIN users u ON s.trainee_id = u.id
        WHERE s.assessment_id = ?
    ");
    $submissions->execute([$assessment['id']]);
    
    while($sub = $submissions->fetch()) {
        $key = $sub['trainee_id'];
        if (!isset($trainees_data[$key])) {
            $trainees_data[$key] = [
                'name' => $sub['trainee_name'],
                'admission' => $sub['admission_number'],
                'department' => $sub['department'],
                'scores' => [],
                'grades' => [],
                'total_score' => 0,
                'total_max' => 0
            ];
        }
        
        $score = $sub['score'] ?? null;
        $trainees_data[$key]['scores'][$assessment['id']] = $score;
        $trainees_data[$key]['grades'][$assessment['id']] = $sub['grade'] ?? null;
        
        if ($score !== null) {
            $trainees_data[$key]['total_score'] += $score;
            $trainees_data[$key]['total_max'] += $assessment['max_score'];
        }
    }
}

// Calculate percentages
foreach($trainees_data as &$data) {
    $data['percentage'] = $data['total_max'] > 0 ? round($data['total_score'] / $data['total_max'] * 100, 1) : 0;
}

$stats = [
    'total_assessments' => count($assessments),
    'total_trainees' => count($trainees_data),
    'avg_percentage' => 0
];
$total_percentage = 0;
foreach($trainees_data as $data) {
    $total_percentage += $data['percentage'];
}
$stats['avg_percentage'] = count($trainees_data) > 0 ? round($total_percentage / count($trainees_data), 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marksheet - <?php echo htmlspecialchars($trainer['full_name']); ?></title>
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
                <h2><i class="fas fa-file-alt"></i> Marksheet - <?php echo htmlspecialchars($trainer['full_name']); ?></h2>
                <div>
                    <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    <a href="guest_trainer_assessments.php?trainer_id=<?php echo $trainer_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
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
                <h4>External Verifier Report - Marksheet</h4>
                <p>Trainer: <?php echo htmlspecialchars($trainer['full_name']); ?> (<?php echo htmlspecialchars($trainer['department']); ?>)</p>
                <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
            
            <!-- Statistics -->
            <div class="row">
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
                <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['avg_percentage']; ?>%</div><div>Average Performance</div></div></div>
            </div>
            
            <?php if(empty($assessments)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No assessments found</h4>
                    <p>This trainer has not created any assessments yet.</p>
                </div>
            <?php elseif(empty($trainees_data)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-3"></i>
                    <h4>No submissions yet</h4>
                    <p>No trainees have submitted assessments to this trainer.</p>
                </div>
            <?php else: ?>
                <!-- Marksheet Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="marksheetTable" class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Trainee Name</th>
                                        <th>Admission No</th>
                                        <th>Department</th>
                                        <?php foreach($assessments as $assessment): ?>
                                            <th><?php echo htmlspecialchars($assessment['title']); ?><br><small>(<?php echo $assessment['max_score']; ?> marks)</small></th>
                                        <?php endforeach; ?>
                                        <th>Total<br><small>Score/Max</small></th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($trainees_data as $row): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong> </div>
                                        <td><?php echo htmlspecialchars($row['admission']); ?> </div>
                                        <td><?php echo htmlspecialchars($row['department']); ?> </div>
                                        <?php foreach($assessments as $assessment): ?>
                                            <?php 
                                            $score = $row['scores'][$assessment['id']] ?? null;
                                            $grade = $row['grades'][$assessment['id']] ?? null;
                                            ?>
                                            <td class="<?php echo $score ? ($score >= ($assessment['max_score'] * 0.5) ? 'grade-pass' : 'grade-fail') : 'text-muted'; ?>">
                                                <?php if($score !== null): ?>
                                                    <?php echo $score; ?><br><small><?php echo $grade; ?></small>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                             </div>
                                        <?php endforeach; ?>
                                        <td><?php echo $row['total_score']; ?>/<?php echo $row['total_max']; ?> </div>
                                        <td class="<?php echo $row['percentage'] >= 50 ? 'grade-pass' : 'grade-fail'; ?>">
                                            <strong><?php echo $row['percentage']; ?>%</strong>
                                         </div>
                                     </div>
                                    <?php endforeach; ?>
                                </tbody>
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
                            <li class="list-inline-item"><span class="text-muted">-</span> Not Attempted</li>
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
    <script>$(document).ready(function() { $('#marksheetTable').DataTable({ pageLength: 25, scrollX: true }); });</script>
</body>
</html>