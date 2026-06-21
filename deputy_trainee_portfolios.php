<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'] ?? 'Academics';
$search = $_GET['search'] ?? '';

// Get trainees
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM portfolio_pages WHERE user_id = u.id) as page_count,
        (SELECT COUNT(*) FROM trainee_unit_enrollment WHERE trainee_id = u.id AND status = 'enrolled') as enrolled_units,
        (SELECT COUNT(*) FROM submissions WHERE trainee_id = u.id) as submission_count
        FROM users u 
        WHERE u.role = 'trainee'";

$params = [];

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY u.full_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trainees = $stmt->fetchAll();

// Statistics
$stats = [];
$stats['total_trainees'] = count($trainees);
$stats['total_portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE user_id IN (SELECT id FROM users WHERE role = 'trainee')")->execute([]);
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
$stats['total_submissions'] = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE trainee_id IN (SELECT id FROM users WHERE role = 'trainee')")->execute([]);
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trainee Portfolios - Deputy Academics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-user-graduate"></i> Trainee Portfolios</div>
            <span class="badge bg-primary">Department: <?php echo htmlspecialchars($department); ?></span>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_submissions']; ?></div><div>Submissions</div></div></div>
        </div>
        
        <!-- Search -->
        <div class="content-card">
            <form method="GET" class="row g-2">
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Search trainees by name, username, or email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                </div>
            </form>
        </div>
        
        <!-- Trainees Table -->
        <div class="content-card">
            <div class="table-responsive">
                <table id="traineesTable" class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Trainee</th>
                            <th>Registration No</th>
                            <th>Email</th>
                            <th>Enrolled Units</th>
                            <th>Portfolio Pages</th>
                            <th>Submissions</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($trainees as $trainee): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($trainee['full_name']); ?></strong><br><small><?php echo htmlspecialchars($trainee['username']); ?></small></td>
                            <td><?php echo htmlspecialchars($trainee['registration_number'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($trainee['email']); ?></td>
                            <td><span class="badge bg-info"><?php echo $trainee['enrolled_units']; ?></span></td>
                            <td><span class="badge bg-success"><?php echo $trainee['page_count']; ?></span></td>
                            <td><span class="badge bg-warning"><?php echo $trainee['submission_count']; ?></span></td>
                            <td>
                                <a href="view_portfolio.php?user_id=<?php echo $trainee['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-eye"></i> View Portfolio
                                </a>
                            </td>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                 </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#traineesTable').DataTable({ pageLength: 25 }); });</script>
</body>
</html>