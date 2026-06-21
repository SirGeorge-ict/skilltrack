<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'deputy_academics') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'] ?? 'Academics';
$search = $_GET['search'] ?? '';

// Get trainers in department
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM portfolio_pages WHERE user_id = u.id) as page_count,
        (SELECT COUNT(*) FROM content_blocks WHERE page_id IN (SELECT id FROM portfolio_pages WHERE user_id = u.id)) as block_count,
        (SELECT COUNT(*) FROM assessments WHERE trainer_id = u.id) as assessment_count
        FROM users u 
        WHERE u.role = 'trainer'";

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
$trainers = $stmt->fetchAll();

// Statistics
$stats = [];
$stats['total_trainers'] = count($trainers);
$stats['total_portfolios'] = $pdo->prepare("SELECT COUNT(*) FROM portfolio_pages WHERE user_id IN (SELECT id FROM users WHERE role = 'trainer')")->execute([]);
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
$stats['total_assessments'] = $pdo->prepare("SELECT COUNT(*) FROM assessments WHERE trainer_id IN (SELECT id FROM users WHERE role = 'trainer')")->execute([]);
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trainer Portfolios - Deputy Academics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .trainer-card { background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 15px; transition: transform 0.3s; }
        .trainer-card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-chalkboard-teacher"></i> Trainer Portfolios</div>
            <span class="badge bg-primary">Department: <?php echo htmlspecialchars($department); ?></span>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-4"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
        </div>
        
        <!-- Search -->
        <div class="content-card">
            <form method="GET" class="row g-2">
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Search trainers by name, username, or email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                </div>
            </form>
        </div>
        
        <!-- Trainers List -->
        <div class="row">
            <?php foreach($trainers as $trainer): ?>
            <div class="col-md-4">
                <div class="trainer-card">
                    <div class="d-flex justify-content-between">
                        <h5><?php echo htmlspecialchars($trainer['full_name']); ?></h5>
                        <span class="badge bg-primary">Trainer</span>
                    </div>
                    <p class="text-muted small"><?php echo htmlspecialchars($trainer['email']); ?></p>
                    <hr>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="h6 mb-0"><?php echo $trainer['assessment_count']; ?></div>
                                <small>Assessments</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="h6 mb-0"><?php echo $trainer['page_count']; ?></div>
                                <small>Pages</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="h6 mb-0"><?php echo $trainer['block_count']; ?></div>
                                <small>Blocks</small>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <a href="view_portfolio.php?user_id=<?php echo $trainer['id']; ?>" class="btn btn-info btn-sm w-100" target="_blank">
                            <i class="fas fa-eye"></i> View Portfolio
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($trainers)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">No trainers found.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>