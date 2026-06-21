<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$filter_action = $_GET['action'] ?? '';
$filter_user = $_GET['user'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Build query
$sql = "SELECT l.*, u.full_name, u.username, u.role 
        FROM system_logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        WHERE 1=1";
$params = [];

if (!empty($filter_action)) {
    $sql .= " AND l.action = ?";
    $params[] = $filter_action;
}
if (!empty($filter_user)) {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$filter_user%";
    $params[] = "%$filter_user%";
}
if (!empty($filter_date)) {
    $sql .= " AND DATE(l.log_date) = ?";
    $params[] = $filter_date;
}

$sql .= " ORDER BY l.log_date DESC LIMIT 5000";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get unique actions for filter
$actions = $pdo->query("SELECT DISTINCT action FROM system_logs ORDER BY action")->fetchAll();

// Get statistics
$stats = [];
$stats['total'] = $pdo->query("SELECT COUNT(*) FROM system_logs")->fetchColumn();
$stats['today'] = $pdo->query("SELECT COUNT(*) FROM system_logs WHERE DATE(log_date) = CURDATE()")->fetchColumn();
$stats['this_week'] = $pdo->query("SELECT COUNT(*) FROM system_logs WHERE WEEK(log_date) = WEEK(CURDATE())")->fetchColumn();
$stats['this_month'] = $pdo->query("SELECT COUNT(*) FROM system_logs WHERE MONTH(log_date) = MONTH(CURDATE())")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Audit - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-history"></i> System Audit Log</div>
            <a href="export_report.php?type=audit" class="btn btn-success"><i class="fas fa-download"></i> Export CSV</a>
        </div>
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3"><div class="stat-card"><div class="stat-number"><?php echo $stats['total']; ?></div><div>Total Logs</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number"><?php echo $stats['today']; ?></div><div>Today</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number"><?php echo $stats['this_week']; ?></div><div>This Week</div></div></div>
            <div class="col-md-3"><div class="stat-card"><div class="stat-number"><?php echo $stats['this_month']; ?></div><div>This Month</div></div></div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <input type="text" name="user" class="form-control" placeholder="Search by user..." value="<?php echo htmlspecialchars($filter_user); ?>">
                </div>
                <div class="col-md-3">
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <?php foreach($actions as $a): ?>
                            <option value="<?php echo $a['action']; ?>" <?php echo $filter_action == $a['action'] ? 'selected' : ''; ?>>
                                <?php echo $a['action']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i> Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="admin_audit.php" class="btn btn-secondary w-100"><i class="fas fa-sync"></i> Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Audit Table -->
        <div class="content-card">
            <table id="auditTable" class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Date/Time</th><th>User</th><th>Role</th><th>Action</th><th>Details</th><th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($log['log_date'])); ?></div>
                        <td><?php echo htmlspecialchars($log['full_name'] ?: 'System'); ?><br><small><?php echo $log['username']; ?></small></div>
                        <td><?php echo ucfirst($log['role'] ?: 'System'); ?></div>
                        <td><span class="badge bg-secondary"><?php echo $log['action']; ?></span></div>
                        <td><?php echo htmlspecialchars($log['details']); ?></div>
                        <td><?php echo $log['ip_address']; ?></div>
                     </div>
                    <?php endforeach; ?>
                </tbody>
             </div>
        </div>
    </div>
    
    <style>
        .stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
    </style>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#auditTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 50,
                language: { search: "Search logs:" }
            });
        });
    </script>
</body>
</html>