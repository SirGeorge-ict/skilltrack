<?php
// Display all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create upload directory
$upload_dir = 'uploads/assessments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    echo "<pre>";
    echo "POST data: ";
    print_r($_POST);
    echo "\nFILES data: ";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_FILES['assessment_file']) && $_FILES['assessment_file']['error'] == 0) {
        $filename = time() . '_' . $_FILES['assessment_file']['name'];
        $filepath = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['assessment_file']['tmp_name'], $filepath)) {
            $message = "✅ File uploaded successfully!<br>Saved as: " . $filename . "<br>Path: " . $filepath;
        } else {
            $error = "❌ Failed to move uploaded file. Check permissions.";
        }
    } else {
        $error = "❌ No file uploaded or error occurred. Error code: " . ($_FILES['assessment_file']['error'] ?? 'No file');
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test File Upload</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>🔧 File Upload Test</h2>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select Assessment File</label>
                        <input type="file" class="form-control" name="assessment_file" id="assessment_file">
                    </div>
                    <button type="submit" class="btn btn-primary">Upload File</button>
                </form>
            </div>
        </div>
        
        <div class="mt-3">
            <h5>📁 Upload Directory: <code><?php echo realpath($upload_dir); ?></code></h5>
            <h5>📝 Is writable: <?php echo is_writable($upload_dir) ? '✅ Yes' : '❌ No'; ?></h5>
            <h5>📂 PHP Upload Max Filesize: <?php echo ini_get('upload_max_filesize'); ?></h5>
            <h5>📦 POST Max Size: <?php echo ini_get('post_max_size'); ?></h5>
        </div>
        
        <?php
        // List uploaded files
        $files = glob($upload_dir . '*');
        if(!empty($files)): ?>
            <h5 class="mt-3">📄 Uploaded Files:</h5>
            <ul>
                <?php foreach($files as $file): ?>
                    <li><?php echo basename($file); ?> (<?php echo round(filesize($file) / 1024, 2); ?> KB)</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</body>
</html>