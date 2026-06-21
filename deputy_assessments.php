<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'] ?? 'Academics';

$assessments = $pdo->prepare("
    SELECT a.*, u.unit_code, u.unit_name,
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id) as submission_count
    FROM assessments a 
    JOIN course_units u ON a.unit_id = u.id 
    WHERE a.trainer_id = ? 
    ORDER BY a.created_at DESC
");
$assessments->execute([$user_id]);
$assessments = $assessments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Assessments - Deputy Academics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-tasks"></i> My Assessments - Deputy Academics</div>
            <div>
                <span class="badge bg-info">Department: <?php echo htmlspecialchars($department); ?></span>
                <a href="deputy_create_assessment.php" class="btn btn-primary"><i class="fas fa-plus-circle"></i> Create Assessment</a>
            </div>
        </div>
        
        <div class="content-card">
            <h4><i class="fas fa-list"></i> My Assessments</h4>
            <hr>
            <?php if(empty($assessments)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle fa-2x mb-2 d-block"></i>
                    <h5>No Assessments Created Yet</h5>
                    <p>Click the "Create Assessment" button to create your first assessment.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table id="assessmentsTable" class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Unit</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Max Score</th>
                                <th>Due Date</th>
                                <th>Submissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($assessments as $ass): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($ass['unit_code']); ?></strong><br><small><?php echo htmlspecialchars($ass['unit_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($ass['title']); ?></td>
                                <td><span class="badge bg-info"><?php echo ucfirst($ass['assessment_type']); ?></span></td>
                                <td class="text-center"><?php echo $ass['max_score']; ?></td>
                                <td class="text-center"><?php echo $ass['due_date'] ? date('d M Y', strtotime($ass['due_date'])) : 'No deadline'; ?></td>
                                <td class="text-center"><span class="badge bg-success"><?php echo $ass['submission_count']; ?></span></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="assessment_submissions.php?id=<?php echo $ass['id']; ?>" class="btn btn-primary">View Submissions</a>
                                        <?php if($ass['assessment_delivery'] == 'file_upload' && $ass['assessment_file_path']): ?>
                                            <a href="<?php echo $ass['assessment_file_path']; ?>" class="btn btn-info" download>Download</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                     </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#assessmentsTable').DataTable({ order: [[4, 'desc']], pageLength: 10 }); });</script>
</body>
</html>