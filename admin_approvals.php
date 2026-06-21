<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $request_id = $_POST['request_id'];
        
        $stmt = $pdo->prepare("SELECT * FROM registration_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        if ($request) {
            $password = generateRandomPassword(10);
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, mobile_number, email, role, department, admission_number, is_approved, first_login) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)");
            $stmt->execute([$request['username'], $hashed, $request['full_name'], $request['mobile_number'], $request['email'], $request['role_requested'], $request['department'], $request['admission_number']]);
            
            $stmt = $pdo->prepare("UPDATE registration_requests SET status = 'approved', processed_by = ?, processed_at = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $request_id]);
            
            $message = "User approved! Password: $password";
            logAction($_SESSION['user_id'], 'Approve User', "Approved: {$request['username']}");
        }
    } elseif (isset($_POST['reject'])) {
        $request_id = $_POST['request_id'];
        $stmt = $pdo->prepare("UPDATE registration_requests SET status = 'rejected', processed_by = ?, processed_at = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $request_id]);
        $message = "Registration rejected.";
    }
}

$pending = $pdo->query("SELECT * FROM registration_requests WHERE status = 'pending' ORDER BY requested_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Approvals - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar"><div class="page-title"><i class="fas fa-clock"></i> Pending Approvals</div></div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="content-card">
            <?php if(count($pending) > 0): ?>
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Department</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($pending as $req): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($req['requested_at'])); ?></td>
                            <td><?php echo htmlspecialchars($req['username']); ?></td>
                            <td><?php echo htmlspecialchars($req['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($req['email']); ?></td>
                            <td><?php echo ucfirst($req['role_requested']); ?></td>
                            <td><?php echo htmlspecialchars($req['department']); ?></td>
                            <td>
                                <form method="POST" style="display:inline-block">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <button type="submit" name="approve" class="btn btn-sm btn-success" onclick="return confirm('Approve?')"><i class="fas fa-check"></i> Approve</button>
                                    <button type="submit" name="reject" class="btn btn-sm btn-danger" onclick="return confirm('Reject?')"><i class="fas fa-times"></i> Reject</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">No pending approvals.</div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>