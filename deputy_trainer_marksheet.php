<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$trainer_id = $_GET['trainer_id'] ?? 0;
$department = $_SESSION['department'];
$college_name = getCollegeName();
$school_logo = getSchoolLogo();

// Verify trainer belongs to department
$check = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'trainer' AND department = ?");
$check->execute([$trainer_id, $department]);
$trainer = $check->fetch();

if (!$trainer) {
    header("Location: deputy_portfolios.php");
    exit();
}

// Get all trainees for this trainer
$trainees = $pdo->prepare("
    SELECT u.*, a.assigned_date
    FROM assignments a
    JOIN users u ON a.trainee_id = u.id
    WHERE a.trainer_id = ? AND a.status = 'active'
    ORDER BY u.full_name
");
$trainees->execute([$trainer_id]);
$trainees = $trainees->fetchAll();

// Get all assessments for this trainer
$assessments = $pdo->prepare("SELECT id, title, assessment_type, max_score FROM assessments WHERE trainer_id = ?");
$assessments->execute([$trainer_id]);
$assessments = $assessments->fetchAll();

// Build marksheet data
$marksheet = [];
$overall_stats = [];

foreach($trainees as $trainee) {
    $trainee_data = [
        'id' => $trainee['id'],
        'name' => $trainee['full_name'],
        'admission' => $trainee['admission_number'],
        'assessments' => []
    ];
    
    $total_score = 0;
    $total_max = 0;
    $assessment_count = 0;
    
    foreach($assessments as $assessment) {
        $sub = $pdo->prepare("SELECT score, grade, status FROM assessment_submissions WHERE assessment_id = ? AND trainee_id = ?");
        $sub->execute([$assessment['id'], $trainee['id']]);
        $result = $sub->fetch();
        
        $score = $result ? $result['score'] : null;
        $grade = $result ? $result['grade'] : null;
        $status = $result ? $result['status'] : 'Not Attempted';
        
        $trainee_data['assessments'][] = [
            'title' => $assessment['title'],
            'type' => $assessment['assessment_type'],
            'max_score' => $assessment['max_score'],
            'score' => $score,
            'grade' => $grade,
            'status' => $status
        ];
        
        if($score !== null) {
            $total_score += $score;
            $total_max += $assessment['max_score'];
            $assessment_count++;
        }
    }
    
    $trainee_data['total_score'] = $total_score;
    $trainee_data['total_max'] = $total_max;
    $trainee_data['percentage'] = $total_max > 0 ? round($total_score / $total_max * 100, 1) : 0;
    $trainee_data['assessments_count'] = $assessment_count;
    
    $marksheet[] = $trainee_data;
}

$overall_stats['total_trainees'] = count($trainees);
$overall_stats['avg_percentage'] = 0;
$total_percentage = 0;
foreach($marksheet as $m) {
    $total_percentage += $m['percentage'];
}
$overall_stats['avg_percentage'] = $overall_stats['total_trainees'] > 0 ? round($total_percentage / $overall_stats['total_trainees'], 1) : 0;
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
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .marksheet-header { text-align: center; padding: 20px; background: #2c3e50; color: white; border-radius: 10px; margin-bottom: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media print {
            .sidebar, .top-bar, .no-print, .btn { display: none; }
            .main-content { margin-left: 0; }
            .marksheet-header { background: #2c3e50; color: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar no-print">
            <div class="page-title"><i class="fas fa-file-alt"></i> Marksheet - <?php echo htmlspecialchars($trainer['full_name']); ?></div>
            <div>
                <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Print Marksheet</button>
                <a href="deputy_portfolios.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
        
        <!-- Marksheet Header with Logo -->
        <div class="marksheet-header">
            <?php if($school_logo): ?>
                <img src="<?php echo $school_logo; ?>" alt="College Logo" style="max-width: 80px; max-height: 80px; border-radius: 50%; margin-bottom: 10px;">
            <?php else: ?>
                <i class="fas fa-graduation-cap fa-3x mb-2"></i>
            <?php endif; ?>
            <h3><?php echo htmlspecialchars($college_name); ?></h3>
            <h4>Department of <?php echo htmlspecialchars($department); ?></h4>
            <p>Trainer Marksheet: <?php echo htmlspecialchars($trainer['full_name']); ?></p>
            <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-6"><div class="stat-card"><div class="stat-number text-primary"><?php echo $overall_stats['total_trainees']; ?></div><div>Total Trainees</div></div></div>
            <div class="col-md-6"><div class="stat-card"><div class="stat-number text-success"><?php echo $overall_stats['avg_percentage']; ?>%</div><div>Average Performance</div></div></div>
        </div>
        
        <!-- Marksheet Table -->
        <div class="content-card">
            <div class="table-responsive">
                <table id="marksheetTable" class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainee Name</th><th>Admission No</th>
                            <?php foreach($assessments as $assessment): ?>
                                <th><?php echo htmlspecialchars($assessment['title']); ?><br><small>(<?php echo $assessment['max_score']; ?>)</small></th>
                            <?php endforeach; ?>
                            <th>Total<br><small>Score/Max</small></th><th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($marksheet as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['admission']); ?></td>
                            <?php foreach($row['assessments'] as $ass): ?>
                                <td class="<?php echo $ass['score'] ? ($ass['score'] >= ($ass['max_score'] * 0.5) ? 'text-success' : 'text-danger') : 'text-muted'; ?>">
                                    <?php if($ass['score'] !== null): ?>
                                        <?php echo $ass['score']; ?><br><small><?php echo $ass['grade']; ?></small>
                                    <?php else: ?>-<?php endif; ?>
                                 </div>
                            <?php endforeach; ?>
                            <td><?php echo $row['total_score']; ?>/<?php echo $row['total_max']; ?></td>
                            <td class="<?php echo $row['percentage'] >= 50 ? 'text-success' : 'text-danger'; ?>"><strong><?php echo $row['percentage']; ?>%</strong></div>
                         </div>
                        <?php endforeach; ?>
                        <?php if(empty($marksheet)): ?>
                        <tr><td colspan="<?php echo count($assessments) + 3; ?>" class="text-center">No trainees assigned to this trainer</div> </div>
                        <?php endif; ?>
                    </tbody>
                 </div>
            </div>
        </div>
        
        <!-- Legend -->
        <div class="content-card">
            <h6>Legend:</h6>
            <ul class="list-inline">
                <li class="list-inline-item"><span class="text-success">●</span> Pass (≥50%)</li>
                <li class="list-inline-item"><span class="text-danger">●</span> Fail (&lt;50%)</li>
                <li class="list-inline-item"><span class="text-muted">-</span> Not Attempted</li>
            </ul>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#marksheetTable').DataTable({ pageLength: 25, scrollX: true }); });</script>
</body>
</html>