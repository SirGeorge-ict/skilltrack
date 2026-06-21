<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'hod') {
    header("Location: index.php");
    exit();
}

$department = $_SESSION['department'];
$hod_id = $_SESSION['user_id'];
$message = '';

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign'])) {
    $trainer_id = $_POST['trainer_id'];
    $trainee_id = $_POST['trainee_id'];
    
    // Check if trainee is already assigned
    $check = $pdo->prepare("SELECT * FROM assignments WHERE trainee_id = ? AND status = 'active'");
    $check->execute([$trainee_id]);
    
    if ($check->fetch()) {
        $message = '<div class="alert alert-warning">This trainee is already assigned to a trainer!</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO assignments (trainer_id, trainee_id, hod_id) VALUES (?, ?, ?)");
        if ($stmt->execute([$trainer_id, $trainee_id, $hod_id])) {
            $message = '<div class="alert alert-success">Trainee assigned successfully!</div>';
            logAction($hod_id, 'Assign Trainee', "Assigned trainee ID: $trainee_id to trainer ID: $trainer_id");
        } else {
            $message = '<div class="alert alert-danger">Assignment failed!</div>';
        }
    }
}

// Handle removal of assignment
if (isset($_GET['remove'])) {
    $id = $_GET['remove'];
    $stmt = $pdo->prepare("UPDATE assignments SET status = 'inactive' WHERE id = ?");
    $stmt->execute([$id]);
    $message = '<div class="alert alert-info">Assignment removed!</div>';
    header("Location: hod_assign.php");
    exit();
}

// Get trainers in department
$trainers = $pdo->prepare("SELECT * FROM users WHERE role = 'trainer' AND department = ? ORDER BY full_name");
$trainers->execute([$department]);
$trainers = $trainers->fetchAll();

// Get unassigned trainees
$unassigned = $pdo->prepare("SELECT * FROM users WHERE role = 'trainee' AND department = ? AND id NOT IN (SELECT trainee_id FROM assignments WHERE status = 'active') ORDER BY full_name");
$unassigned->execute([$department]);
$unassigned = $unassigned->fetchAll();

// Get current assignments
$assignments = $pdo->prepare("
    SELECT a.*, t.full_name as trainer_name, tr.full_name as trainee_name, tr.admission_number 
    FROM assignments a 
    JOIN users t ON a.trainer_id = t.id 
    JOIN users tr ON a.trainee_id = tr.id 
    WHERE a.hod_id = ? AND a.status = 'active'
    ORDER BY a.assigned_date DESC
");
$assignments->execute([$hod_id]);
$assignments = $assignments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Trainees - HOD Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-tasks"></i> Assign Trainees to Trainers</div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="row">
            <!-- Assignment Form -->
            <div class="col-md-5">
                <div class="content-card">
                    <h4><i class="fas fa-user-plus"></i> New Assignment</h4>
                    <form method="POST">
                        <div class="mb-3">
                            <label>Select Trainer</label>
                            <select class="form-control" name="trainer_id" required>
                                <option value="">Choose Trainer...</option>
                                <?php foreach($trainers as $trainer): ?>
                                    <option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Select Trainee</label>
                            <select class="form-control" name="trainee_id" required>
                                <option value="">Choose Trainee...</option>
                                <?php foreach($unassigned as $trainee): ?>
                                    <option value="<?php echo $trainee['id']; ?>">
                                        <?php echo htmlspecialchars($trainee['full_name'] . ' (' . $trainee['admission_number'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="assign" class="btn btn-primary w-100">Assign Trainee</button>
                    </form>
                </div>
            </div>
            
            <!-- Current Assignments -->
            <div class="col-md-7">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> Current Assignments</h4>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead class="table-dark">
                                <tr><th>Trainer</th><th>Trainee</th><th>Admission No</th><th>Date</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($assignments as $assigned): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assigned['trainer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($assigned['trainee_name']); ?></td>
                                    <td><?php echo htmlspecialchars($assigned['admission_number']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($assigned['assigned_date'])); ?></td>
                                    <td><a href="hod_assign.php?remove=<?php echo $assigned['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this assignment?')"><i class="fas fa-trash"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(empty($assignments)): ?>
                                    <tr><td colspan="5" class="text-center">No assignments yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Unassigned Trainees List -->
        <div class="row mt-3">
            <div class="col-md-12">
                <div class="content-card">
                    <h4><i class="fas fa-user-graduate"></i> Unassigned Trainees (<?php echo count($unassigned); ?>)</h4>
                    <?php if(count($unassigned) > 0): ?>
                        <ul class="list-group">
                            <?php foreach($unassigned as $trainee): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($trainee['full_name']); ?> (<?php echo $trainee['admission_number']; ?>)
                                <span class="badge bg-warning">Not Assigned</span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="alert alert-success">All trainees are assigned to trainers!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>