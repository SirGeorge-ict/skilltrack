<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Handle adding new academic year
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_year'])) {
    $academic_year = $_POST['academic_year'];
    $semester = $_POST['semester'];
    $semester_name = $_POST['semester_name'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if already exists
    $check = $pdo->prepare("SELECT id FROM academic_calendar WHERE academic_year = ? AND semester = ?");
    $check->execute([$academic_year, $semester]);
    
    if ($check->fetch()) {
        $error = "This academic year and semester combination already exists.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO academic_calendar (academic_year, semester, semester_name, is_active) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$academic_year, $semester, $semester_name, $is_active])) {
            $message = "Academic year added successfully!";
        } else {
            $error = "Failed to add academic year.";
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM academic_calendar WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Academic year deleted successfully!";
}

// Handle set active
if (isset($_GET['set_active'])) {
    $id = $_GET['set_active'];
    
    // First, deactivate all
    $pdo->exec("UPDATE academic_calendar SET is_active = 0");
    
    // Then activate the selected one
    $stmt = $pdo->prepare("UPDATE academic_calendar SET is_active = 1 WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Active semester updated!";
}

// Get all academic years
$academic_years = $pdo->query("SELECT * FROM academic_calendar ORDER BY academic_year DESC, semester")->fetchAll();

// Generate year options (2020 to 2030)
$year_options = [];
for ($year = 2020; $year <= 2030; $year++) {
    $year_options[] = $year;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Academic Years - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <i class="fas fa-calendar-alt"></i> Manage Academic Years
            </div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Add New Academic Year Form -->
            <div class="col-md-4">
                <div class="content-card">
                    <h4><i class="fas fa-plus-circle"></i> Add Academic Year</h4>
                    <hr>
                    <form method="POST">
                        <div class="mb-3">
                            <label>Academic Year</label>
                            <select class="form-control" name="academic_year" required>
                                <?php foreach($year_options as $year): ?>
                                    <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Semester</label>
                            <select class="form-control" name="semester" required>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Semester Name</label>
                            <input type="text" class="form-control" name="semester_name" placeholder="e.g., Spring 2024" required>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="is_active" id="is_active">
                            <label class="form-check-label" for="is_active">Set as Active Semester</label>
                        </div>
                        
                        <button type="submit" name="add_year" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Add Academic Year
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- List of Academic Years -->
            <div class="col-md-8">
                <div class="content-card">
                    <h4><i class="fas fa-list"></i> Academic Years</h4>
                    <hr>
                    <div class="table-responsive">
                        <table id="academicTable" class="table table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th>Academic Year</th>
                                    <th>Semester</th>
                                    <th>Semester Name</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($academic_years as $year): ?>
                                <tr>
                                    <td><?php echo $year['academic_year']; ?></td>
                                    <td><?php echo $year['semester']; ?></td>
                                    <td><?php echo htmlspecialchars($year['semester_name']); ?></td>
                                    <td>
                                        <?php if($year['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(!$year['is_active']): ?>
                                            <a href="?set_active=<?php echo $year['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Set this as the active semester?')">
                                                <i class="fas fa-check"></i> Set Active
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $year['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this academic year?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#academicTable').DataTable({
                order: [[0, 'desc'], [1, 'asc']],
                pageLength: 25
            });
        });
    </script>
</body>
</html>