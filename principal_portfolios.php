<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'principal') {
    header("Location: index.php");
    exit();
}

$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$department_filter = $_GET['department'] ?? '';

// Build query
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM portfolio_pages WHERE user_id = u.id) as page_count,
        (SELECT COUNT(*) FROM content_blocks WHERE page_id IN (SELECT id FROM portfolio_pages WHERE user_id = u.id)) as block_count
        FROM users u 
        WHERE u.role IN ('admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer', 'trainee')";

$params = [];

if (!empty($role_filter)) {
    $sql .= " AND u.role = ?";
    $params[] = $role_filter;
}

if (!empty($department_filter)) {
    $sql .= " AND u.department = ?";
    $params[] = $department_filter;
}

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY u.role, u.full_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get departments for filter
$departments = $pdo->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll();
$roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer', 'trainee'];

// Statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer', 'trainee')")->fetchColumn();
$stats['total_portfolios'] = $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn();
$stats['total_blocks'] = $pdo->query("SELECT COUNT(*) FROM content_blocks")->fetchColumn();
$stats['total_assessments'] = $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Portfolios - Principal Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .role-badge { padding: 3px 10px; border-radius: 20px; font-size: 11px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-folder-open"></i> All Portfolios - Principal Dashboard</div>
            <button class="btn btn-info" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-primary"><?php echo $stats['total_users']; ?></div><div>Total Users</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-success"><?php echo $stats['total_portfolios']; ?></div><div>Portfolio Pages</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-info"><?php echo $stats['total_blocks']; ?></div><div>Content Blocks</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number text-warning"><?php echo $stats['total_assessments']; ?></div><div>Assessments</div></div></div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <?php foreach($roles as $r): ?>
                            <option value="<?php echo $r; ?>" <?php echo $role_filter == $r ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                        <?php endforeach; ?>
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
        
        <!-- Users Table -->
        <div class="content-card">
            <table id="usersTable" class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr><th>User</th><th>Role</th><th>Department</th><th>Email</th><th>Portfolio</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br><small><?php echo htmlspecialchars($user['username']); ?></small></td>
                        <td><span class="badge bg-secondary"><?php echo ucfirst($user['role']); ?></span></td>
                        <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge bg-info"><?php echo $user['page_count']; ?> pages</span><br><small><?php echo $user['block_count']; ?> blocks</small></td>
                        <td>
                            <a href="view_portfolio.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                <i class="fas fa-eye"></i> View Portfolio
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>$(document).ready(function() { $('#usersTable').DataTable({ pageLength: 25 }); });</script>
</body>
</html>