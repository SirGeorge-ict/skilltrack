<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['guest_access']) || $_SESSION['guest_expires'] < time()) {
    header("Location: guest_access.php");
    exit();
}

$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$department_filter = $_GET['department'] ?? '';
$view = $_GET['view'] ?? 'portfolios'; // portfolios or assessments

// Get departments for filter
$departments = $pdo->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll();

// Statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('trainer', 'trainee', 'hod', 'principal', 'deputy_academics', 'assessment_officer') AND portfolio_visibility IN ('public', 'link')")->fetchColumn();
$stats['total_trainers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer' AND portfolio_visibility IN ('public', 'link')")->fetchColumn();
$stats['total_trainees'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee' AND portfolio_visibility IN ('public', 'link')")->fetchColumn();
$stats['total_hods'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod' AND portfolio_visibility IN ('public', 'link')")->fetchColumn();
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.portfolio_visibility IN ('public', 'link')")->fetchColumn();
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments WHERE visible_to_verifier = 1 OR is_active = 1")->fetchColumn();
$stats['total_submissions'] = $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();

// Build query for users
if ($view == 'portfolios') {
    $sql = "SELECT u.*, 
            (SELECT COUNT(*) FROM portfolio_pages WHERE user_id = u.id) as page_count,
            (SELECT COUNT(*) FROM content_blocks WHERE page_id IN (SELECT id FROM portfolio_pages WHERE user_id = u.id)) as block_count,
            (SELECT COUNT(*) FROM assessments WHERE trainer_id = u.id) as assessment_count
            FROM users u 
            WHERE u.role IN ('trainer', 'trainee', 'hod', 'principal', 'deputy_academics', 'assessment_officer') 
            AND u.portfolio_visibility IN ('public', 'link')";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($role_filter)) {
        $sql .= " AND u.role = ?";
        $params[] = $role_filter;
    }
    
    if (!empty($department_filter)) {
        $sql .= " AND u.department = ?";
        $params[] = $department_filter;
    }
    
    $sql .= " ORDER BY u.role, u.full_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} else {
    // Assessments view
    $sql = "SELECT a.*, 
            u.full_name as creator_name, 
            u.role as creator_role,
            uc.unit_code, 
            uc.unit_name,
            (SELECT COUNT(*) FROM submissions WHERE assessment_id = a.id) as submission_count,
            (SELECT ROUND(AVG(score), 1) FROM submissions WHERE assessment_id = a.id AND score IS NOT NULL) as avg_score
            FROM assessments a
            JOIN users u ON a.trainer_id = u.id
            JOIN course_units uc ON a.unit_id = uc.id
            WHERE a.visible_to_verifier = 1 OR a.is_active = 1";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (a.title LIKE ? OR u.full_name LIKE ? OR uc.unit_code LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($role_filter)) {
        $sql .= " AND u.role = ?";
        $params[] = $role_filter;
    }
    
    if (!empty($department_filter)) {
        $sql .= " AND u.department = ?";
        $params[] = $department_filter;
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assessments = $stmt->fetchAll();
    
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>External Verifier - Portfolios & Assessments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar-verifier { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 15px 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .role-badge { padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        .role-badge-trainer { background: #27ae60; color: white; }
        .role-badge-trainee { background: #3498db; color: white; }
        .role-badge-hod { background: #9b59b6; color: white; }
        .role-badge-principal { background: #e74c3c; color: white; }
        .logout-btn { background: #e74c3c; color: white; padding: 8px 20px; border-radius: 5px; text-decoration: none; }
        .logout-btn:hover { background: #c0392b; color: white; }
        .nav-tabs .nav-link { color: #2c3e50; }
        .nav-tabs .nav-link.active { background: #3498db; color: white; border-color: #3498db; }
        .assessment-card { background: white; border-radius: 10px; padding: 15px; margin-bottom: 15px; transition: transform 0.3s; }
        .assessment-card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <!-- Verifier Navigation -->
    <div class="navbar-verifier">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-user-check fa-2x me-2"></i>
                <strong>External Verifier Portal</strong>
                <small class="ms-2">Quality Assurance Access</small>
            </div>
            <div>
                <span class="me-3"><i class="fas fa-clock"></i> Session expires in: <span id="sessionTimer"></span></span>
                <a href="guest_logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Exit</a>
            </div>
        </div>
    </div>
    
    <div class="container-fluid mt-4">
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_users']; ?></div><div>Total Users</div></div></div>
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_trainers']; ?></div><div>Trainers</div></div></div>
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_trainees']; ?></div><div>Trainees</div></div></div>
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_hods']; ?></div><div>HODs</div></div></div>
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-secondary"><?php echo $stats['total_portfolios']; ?></div><div>Portfolios</div></div></div>
            <div class="col-md-2"><div class="stat-card"><div class="stat-number text-danger"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
        </div>
        
        <!-- Tabs for Portfolios and Assessments -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?php echo $view == 'portfolios' ? 'active' : ''; ?>" href="?view=portfolios&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&department=<?php echo urlencode($department_filter); ?>">
                    <i class="fas fa-folder-open"></i> View Portfolios
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $view == 'assessments' ? 'active' : ''; ?>" href="?view=assessments&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&department=<?php echo urlencode($department_filter); ?>">
                    <i class="fas fa-tasks"></i> View Assessments
                </a>
            </li>
        </ul>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <input type="hidden" name="view" value="<?php echo $view; ?>">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <option value="trainer" <?php echo $role_filter == 'trainer' ? 'selected' : ''; ?>>Trainers</option>
                        <option value="trainee" <?php echo $role_filter == 'trainee' ? 'selected' : ''; ?>>Trainees</option>
                        <option value="hod" <?php echo $role_filter == 'hod' ? 'selected' : ''; ?>>HODs</option>
                        <option value="principal" <?php echo $role_filter == 'principal' ? 'selected' : ''; ?>>Principal</option>
                        <option value="deputy_academics" <?php echo $role_filter == 'deputy_academics' ? 'selected' : ''; ?>>Deputy Academics</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        <?php foreach($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo $department_filter == $dept['department'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['department']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button>
                </div>
            </form>
        </div>
        
        <!-- Portfolios View -->
        <?php if($view == 'portfolios'): ?>
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-folder-open"></i> Available Portfolios</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="portfoliosTable" class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th><th>Role</th><th>Department</th><th>Email</th><th>Portfolio</th><th>Assessments</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br><small><?php echo htmlspecialchars($user['username']); ?></small></td>
                                <td><span class="role-badge role-badge-<?php echo $user['role']; ?>"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span></td>
                                <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="badge bg-info"><?php echo $user['page_count']; ?> pages</span><br><small><?php echo $user['block_count']; ?> blocks</small></td>
                                <td><span class="badge bg-warning"><?php echo $user['assessment_count']; ?></span></td>
                                <td>
                                    <a href="guest_view_portfolio.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" target="_blank">
                                        <i class="fas fa-eye"></i> View Portfolio
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($users)): ?>
                            <tr><td colspan="7" class="text-center">No portfolios found matching your criteria.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Assessments View -->
        <?php else: ?>
        <div class="row">
            <?php foreach($assessments as $assessment): ?>
            <div class="col-md-6 col-lg-4">
                <div class="assessment-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <h6 class="mb-1"><?php echo htmlspecialchars($assessment['title']); ?></h6>
                        <span class="badge bg-secondary"><?php echo ucfirst($assessment['assessment_delivery'] ?? 'online'); ?></span>
                    </div>
                    <p class="text-muted small mb-2">
                        <strong>Creator:</strong> <?php echo htmlspecialchars($assessment['creator_name']); ?> (<?php echo ucfirst(str_replace('_', ' ', $assessment['creator_role'])); ?>)<br>
                        <strong>Unit:</strong> <?php echo htmlspecialchars($assessment['unit_code']); ?> - <?php echo htmlspecialchars($assessment['unit_name']); ?>
                    </p>
                    <p class="small"><?php echo htmlspecialchars(substr($assessment['description'] ?? '', 0, 100)); ?></p>
                    <div class="row text-center mt-2">
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="small fw-bold"><?php echo $assessment['max_score']; ?></div>
                                <small>Max Score</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="small fw-bold"><?php echo $assessment['submission_count']; ?></div>
                                <small>Submissions</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-1">
                                <div class="small fw-bold"><?php echo $assessment['avg_score'] ?: 'N/A'; ?>%</div>
                                <small>Avg Score</small>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <a href="guest_view_assessment.php?id=<?php echo $assessment['id']; ?>" class="btn btn-sm btn-info w-100" target="_blank">
                            <i class="fas fa-eye"></i> View Assessment
                        </a>
                    </div>
                    <?php if($assessment['assessment_file_path']): ?>
                        <div class="mt-1 text-center">
                            <small class="text-muted">
                                <i class="fas fa-paperclip"></i> 
                                <a href="<?php echo $assessment['assessment_file_path']; ?>" target="_blank">Download Assessment File</a>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($assessments)): ?>
            <div class="col-12">
                <div class="alert alert-info text-center">No assessments found matching your criteria.</div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Footer Note -->
        <div class="text-center text-muted mt-4 mb-3">
            <small><i class="fas fa-lock"></i> This is a secure external verifier portal. All access is logged and monitored.</small>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#portfoliosTable').DataTable({ pageLength: 25, language: { search: "Search:" } });
        });
        
        // Session timer
        let expiresAt = <?php echo $_SESSION['guest_expires']; ?> * 1000;
        function updateTimer() {
            let now = new Date().getTime();
            let distance = expiresAt - now;
            if (distance < 0) {
                document.getElementById('sessionTimer').innerHTML = "Expired";
                window.location.href = "guest_logout.php";
            } else {
                let days = Math.floor(distance / (1000 * 60 * 60 * 24));
                let hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                let minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                document.getElementById('sessionTimer').innerHTML = days + "d " + hours + "h " + minutes + "m";
            }
        }
        updateTimer();
        setInterval(updateTimer, 60000);
    </script>
</body>
</html>