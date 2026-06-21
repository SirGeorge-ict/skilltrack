<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$success_count = 0;
$fail_count = 0;
$failed_records = [];

// Handle CSV upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] == 0) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($ext == 'csv') {
            $handle = fopen($file['tmp_name'], 'r');
            $headers = fgetcsv($handle); // Read header row
            
            // Expected headers
            $expected_headers = ['username', 'full_name', 'email', 'mobile_number', 'role', 'department', 'admission_number'];
            
            // Validate headers
            $header_map = [];
            foreach($expected_headers as $expected) {
                $pos = array_search($expected, $headers);
                if ($pos !== false) {
                    $header_map[$expected] = $pos;
                }
            }
            
            if (isset($header_map['username']) && isset($header_map['full_name']) && isset($header_map['email'])) {
                while (($row = fgetcsv($handle)) !== false) {
                    $username = trim($row[$header_map['username']]);
                    $full_name = trim($row[$header_map['full_name']]);
                    $email = trim($row[$header_map['email']]);
                    $mobile = isset($header_map['mobile_number']) ? trim($row[$header_map['mobile_number']]) : '';
                    $role = isset($header_map['role']) ? trim($row[$header_map['role']]) : 'trainee';
                    $department = isset($header_map['department']) ? trim($row[$header_map['department']]) : 'General';
                    $admission = isset($header_map['admission_number']) ? trim($row[$header_map['admission_number']]) : null;
                    
                    // Validate required fields
                    if (empty($username) || empty($full_name) || empty($email)) {
                        $fail_count++;
                        $failed_records[] = "Missing required fields for: $username";
                        continue;
                    }
                    
                    // Check if user already exists
                    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $check->execute([$username, $email]);
                    if ($check->fetch()) {
                        $fail_count++;
                        $failed_records[] = "User already exists: $username ($email)";
                        continue;
                    }
                    
                    // Generate random password
                    $default_password = generateRandomPassword(10);
                    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
                    
                    // Insert user
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, mobile_number, email, role, department, admission_number, is_approved, first_login) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)");
                    
                    if ($stmt->execute([$username, $hashed_password, $full_name, $mobile, $email, $role, $department, $admission])) {
                        $success_count++;
                        // Log the action
                        logAction($_SESSION['user_id'], 'Mass Upload User', "Created user: $username");
                    } else {
                        $fail_count++;
                        $failed_records[] = "Database error for: $username";
                    }
                }
                fclose($handle);
                
                $message = "Upload complete! $success_count users created, $fail_count failed.";
            } else {
                $error = "Invalid CSV format. Required columns: username, full_name, email";
            }
        } else {
            $error = "Please upload a CSV file.";
        }
    } else {
        $error = "File upload failed.";
    }
}

// Sample template download
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="user_upload_template.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['username', 'full_name', 'email', 'mobile_number', 'role', 'department', 'admission_number']);
    fputcsv($output, ['john_doe', 'John Doe', 'john@example.com', '0712345678', 'trainer', 'Engineering', '']);
    fputcsv($output, ['jane_smith', 'Jane Smith', 'jane@example.com', '0723456789', 'trainee', 'Business', 'TVET/2024/001']);
    fputcsv($output, ['peter_jones', 'Peter Jones', 'peter@example.com', '0734567890', 'hod', 'ICT', '']);
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mass User Upload - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .upload-card { background: white; border-radius: 10px; padding: 30px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .upload-area { border: 2px dashed #3498db; border-radius: 10px; padding: 40px; text-align: center; cursor: pointer; transition: all 0.3s; }
        .upload-area:hover { background: #e3f2fd; border-color: #2980b9; }
        .sample-table { font-size: 12px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-upload"></i> Mass User Upload</div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($failed_records)): ?>
            <div class="alert alert-warning">
                <strong>Failed Records:</strong>
                <ul>
                    <?php foreach(array_slice($failed_records, 0, 10) as $record): ?>
                        <li><?php echo htmlspecialchars($record); ?></li>
                    <?php endforeach; ?>
                    <?php if(count($failed_records) > 10): ?>
                        <li>... and <?php echo count($failed_records) - 10; ?> more</li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Upload Section -->
            <div class="col-md-6">
                <div class="upload-card">
                    <h4><i class="fas fa-upload"></i> Upload CSV File</h4>
                    <hr>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="upload-area" onclick="document.getElementById('csvFile').click()">
                            <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                            <p>Click to select CSV file</p>
                            <small class="text-muted">Supported format: .csv</small>
                        </div>
                        <input type="file" name="csv_file" id="csvFile" style="display:none" accept=".csv" onchange="this.form.submit()">
                    </form>
                </div>
                
                <div class="upload-card">
                    <h4><i class="fas fa-download"></i> Download Template</h4>
                    <hr>
                    <a href="?download_template=1" class="btn btn-success w-100">
                        <i class="fas fa-download"></i> Download CSV Template
                    </a>
                </div>
            </div>
            
            <!-- Instructions Section -->
            <div class="col-md-6">
                <div class="upload-card">
                    <h4><i class="fas fa-info-circle"></i> Instructions</h4>
                    <hr>
                    <ul>
                        <li>Download the CSV template first</li>
                        <li>Fill in the user data (one user per row)</li>
                        <li>Required columns: <strong>username, full_name, email</strong></li>
                        <li>Optional columns: mobile_number, role, department, admission_number</li>
                        <li>Valid roles: <code>admin, principal, deputy_academics, assessment_officer, hod, trainer, trainee</code></li>
                        <li>Default role if not specified: <code>trainee</code></li>
                        <li>Default password will be generated automatically (users will be prompted to change on first login)</li>
                    </ul>
                </div>
                
                <div class="upload-card">
                    <h4><i class="fas fa-table"></i> Sample CSV Format</h4>
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-bordered sample-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>username</th><th>full_name</th><th>email</th><th>mobile_number</th><th>role</th><th>department</th><th>admission_number</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>john_doe</td><td>John Doe</td><td>john@example.com</td><td>0712345678</td><td>trainer</td><td>Engineering</td><td></td></tr>
                                <tr><td>jane_smith</td><td>Jane Smith</td><td>jane@example.com</td><td>0723456789</td><td>trainee</td><td>Business</td><td>TVET/2024/001</td></tr>
                                <tr><td>peter_jones</td><td>Peter Jones</td><td>peter@example.com</td><td>0734567890</td><td>hod</td><td>ICT</td><td></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>