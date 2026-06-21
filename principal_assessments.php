<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'principal') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle delete assessment
if (isset($_GET['delete'])) {
    $assessment_id = (int)$_GET['delete'];
    
    $check = $pdo->prepare("SELECT id FROM assessments WHERE id = ? AND trainer_id = ?");
    $check->execute([$assessment_id, $user_id]);
    
    if ($check->fetch()) {
        $del_q = $pdo->prepare("DELETE FROM assessment_questions WHERE assessment_id = ?");
        $del_q->execute([$assessment_id]);
        
        $stmt = $pdo->prepare("DELETE FROM assessments WHERE id = ? AND trainer_id = ?");
        if ($stmt->execute([$assessment_id, $user_id])) {
            $message = '<div class="alert alert-success">Assessment deleted successfully!</div>';
            if (function_exists('logAction')) {
                logAction($user_id, 'Delete Assessment', "Deleted assessment ID: $assessment_id");
            }
        } else {
            $error = '<div class="alert alert-danger">Failed to delete assessment.</div>';
        }
    } else {
        $error = '<div class="alert alert-danger">You do not have permission to delete this assessment.</div>';
    }
}

$assessments = $pdo->prepare("
    SELECT a.*, u.unit_code, u.unit_name, 
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id) as submission_count,
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id AND status = 'submitted') as pending_count,
           (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id AND status = 'graded') as graded_count,
           (SELECT ROUND(AVG(score), 1) FROM submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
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
    <title>My Assessments - Principal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .badge-file { background: #2ecc71; }
        .badge-online { background: #3498db; }
        .assessment-row:hover { background: #f8f9fa; }
        .btn-group-sm .btn { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-tasks"></i> My Assessments - Principal</div>
            <a href="principal_create_assessment.php" class="btn btn-primary"><i class="fas fa-plus-circle"></i> Create Assessment</a>
        </div>
        
        <?php echo $message; ?>
        <?php echo $error; ?>
        
        <div class="content-card">
            <h4><i class="fas fa-list"></i> All Assessments</h4>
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
                                <th>ID</th>
                                <th>Unit</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Delivery</th>
                                <th>Max Score</th>
                                <th>Due Date</th>
                                <th>Submissions</th>
                                <th>Avg Score</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($assessments as $assessment): ?>
                                <?php 
                                $is_file_upload = ($assessment['assessment_delivery'] == 'file_upload');
                                $is_overdue = ($assessment['due_date'] && strtotime($assessment['due_date']) < time());
                                $can_edit = $assessment['submission_count'] == 0;
                                $can_delete = $assessment['submission_count'] == 0;
                                ?>
                            <tr class="assessment-row">
                                <td><?php echo $assessment['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($assessment['unit_code']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($assessment['unit_name']); ?></small>
                                 </div>
                                <td>
                                    <strong><?php echo htmlspecialchars($assessment['title']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($assessment['description'] ?? '', 0, 50)); ?></small>
                                 </div>
                                <td><span class="badge bg-info"><?php echo ucfirst($assessment['assessment_type']); ?></span></div>
                                <td>
                                    <?php if($is_file_upload): ?>
                                        <span class="badge bg-success">File Upload</span>
                                        <?php if($assessment['assessment_file_name']): ?>
                                            <br><small><?php echo htmlspecialchars($assessment['assessment_file_name']); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Online</span>
                                    <?php endif; ?>
                                 </div>
                                <td class="text-center"><strong><?php echo $assessment['max_score']; ?></strong></div>
                                <td class="text-center">
                                    <?php if($assessment['due_date']): ?>
                                        <small><?php echo date('d M Y', strtotime($assessment['due_date'])); ?></small>
                                        <?php if($is_overdue): ?>
                                            <br><span class="badge bg-danger">Overdue</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <small>No deadline</small>
                                    <?php endif; ?>
                                 </div>
                                <td class="text-center">
                                    <div>Total: <strong><?php echo $assessment['submission_count']; ?></strong></div>
                                    <?php if($assessment['pending_count'] > 0): ?>
                                        <span class="badge bg-warning"><?php echo $assessment['pending_count']; ?> pending</span>
                                    <?php endif; ?>
                                    <?php if($assessment['graded_count'] > 0): ?>
                                        <span class="badge bg-success"><?php echo $assessment['graded_count']; ?> graded</span>
                                    <?php endif; ?>
                                 </div>
                                <td class="text-center">
                                    <?php if($assessment['avg_score']): ?>
                                        <span class="badge bg-info"><?php echo $assessment['avg_score']; ?>%</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">N/A</span>
                                    <?php endif; ?>
                                 </div>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Edit Button -->
                                        <?php if($can_edit): ?>
                                            <a href="edit_assessment.php?id=<?php echo $assessment['id']; ?>" class="btn btn-warning" title="Edit Assessment">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled title="Cannot edit - has submissions">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- View Submissions Button -->
                                        <a href="assessment_submissions.php?id=<?php echo $assessment['id']; ?>" class="btn btn-primary" title="View Submissions">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <?php if($is_file_upload && $assessment['assessment_file_path']): ?>
                                            <a href="<?php echo $assessment['assessment_file_path']; ?>" class="btn btn-info" download title="Download Assessment File">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <!-- Download Assessment as Document (for online assessments) -->
                                        <?php if(!$is_file_upload && $assessment['submission_count'] > 0): ?>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown" title="Download Assessment">
                                                <i class="fas fa-file-download"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="download_assessment.php?id=<?php echo $assessment['id']; ?>&format=pdf" target="_blank">
                                                    <i class="fas fa-file-pdf text-danger"></i> PDF
                                                </a></li>
                                                <li><a class="dropdown-item" href="download_assessment.php?id=<?php echo $assessment['id']; ?>&format=doc" target="_blank">
                                                    <i class="fas fa-file-word text-primary"></i> Word
                                                </a></li>
                                            </ul>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <!-- Delete Button -->
                                        <?php if($can_delete): ?>
                                            <a href="?delete=<?php echo $assessment['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this assessment? This action cannot be undone.')" title="Delete Assessment">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled title="Cannot delete - has submissions">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                 </div>
                             </div>
                            <?php endforeach; ?>
                        </tbody>
                     </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Statistics Summary -->
        <?php if(!empty($assessments)): ?>
        <div class="row">
            <div class="col-md-3">
                <div class="content-card text-center">
                    <h3><?php echo count($assessments); ?></h3>
                    <p>Total Assessments</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="content-card text-center">
                    <h3><?php echo array_sum(array_column($assessments, 'submission_count')); ?></h3>
                    <p>Total Submissions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="content-card text-center">
                    <h3><?php echo array_sum(array_column($assessments, 'pending_count')); ?></h3>
                    <p>Pending Grading</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="content-card text-center">
                    <h3><?php 
                        $scores = array_filter(array_column($assessments, 'avg_score'));
                        echo !empty($scores) ? round(array_sum($scores) / count($scores), 1) . '%' : 'N/A';
                    ?></h3>
                    <p>Average Score</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#assessmentsTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 10,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries"
                }
            });
        });
    </script>
</body>
</html>