<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Create upload directory for logos
$upload_dir = 'uploads/settings/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    $settings = [
        'school_name', 'school_short_name', 'school_address', 'school_phone', 
        'school_email', 'school_website', 'school_motto', 'system_name', 
        'login_page_text', 'footer_text'
    ];
    
    foreach ($settings as $key) {
        $value = trim($_POST[$key] ?? '');
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
    }
    
    // Handle logo upload
    if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = 'school_logo.' . $ext;
            $filepath = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['school_logo']['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('school_logo', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$filepath, $filepath]);
            }
        }
    }
    
    // Handle favicon upload
    if (isset($_FILES['school_favicon']) && $_FILES['school_favicon']['error'] == 0) {
        $allowed = ['ico', 'png', 'jpg', 'jpeg', 'gif'];
        $ext = strtolower(pathinfo($_FILES['school_favicon']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = 'school_favicon.' . $ext;
            $filepath = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['school_favicon']['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('school_favicon', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$filepath, $filepath]);
            }
        }
    }
    
    $message = "Settings saved successfully!";
}

// Get all settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get logo and favicon
$school_logo = $settings['school_logo'] ?? '';
$school_favicon = $settings['school_favicon'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Settings - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .main-content { margin-left: 260px; padding: 20px; }
        .content-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .logo-preview { width: 100px; height: 100px; object-fit: contain; border: 1px solid #ddd; border-radius: 10px; padding: 5px; background: white; }
        .favicon-preview { width: 32px; height: 32px; object-fit: contain; }
        .section-title { border-left: 4px solid #3498db; padding-left: 15px; margin: 20px 0; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-cog"></i> System Settings</div>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <!-- School Information Section -->
            <div class="content-card">
                <h4><i class="fas fa-school"></i> School Information</h4>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">School Name</label>
                            <input type="text" class="form-control" name="school_name" value="<?php echo htmlspecialchars($settings['school_name'] ?? 'SkillTrack Institute'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Short Name (for Sidebar)</label>
                            <input type="text" class="form-control" name="school_short_name" value="<?php echo htmlspecialchars($settings['school_short_name'] ?? 'SkillTrack'); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">School Motto</label>
                            <input type="text" class="form-control" name="school_motto" value="<?php echo htmlspecialchars($settings['school_motto'] ?? 'Excellence in Education'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">System Name</label>
                            <input type="text" class="form-control" name="system_name" value="<?php echo htmlspecialchars($settings['system_name'] ?? 'SkillTrack Portfolio Management System'); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" class="form-control" name="school_phone" value="<?php echo htmlspecialchars($settings['school_phone'] ?? '+254 700 000 000'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="school_email" value="<?php echo htmlspecialchars($settings['school_email'] ?? 'info@skilltrack.edu'); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Website URL</label>
                            <input type="url" class="form-control" name="school_website" value="<?php echo htmlspecialchars($settings['school_website'] ?? 'www.skilltrack.edu'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="school_address" rows="2"><?php echo htmlspecialchars($settings['school_address'] ?? '123 Education Street, Knowledge City'); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Logo & Branding Section -->
            <div class="content-card">
                <h4><i class="fas fa-images"></i> Logo & Branding</h4>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">School Logo</label>
                            <?php if($school_logo && file_exists($school_logo)): ?>
                                <div class="mb-2">
                                    <img src="<?php echo $school_logo; ?>" class="logo-preview" alt="School Logo">
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="school_logo" accept="image/*">
                            <small class="text-muted">Recommended size: 200x200px. Supported: JPG, PNG, GIF</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Favicon (Browser Tab Icon)</label>
                            <?php if($school_favicon && file_exists($school_favicon)): ?>
                                <div class="mb-2">
                                    <img src="<?php echo $school_favicon; ?>" class="favicon-preview" alt="Favicon">
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="school_favicon" accept="image/*">
                            <small class="text-muted">Recommended size: 32x32px or 16x16px</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Text Content Section -->
            <div class="content-card">
                <h4><i class="fas fa-file-alt"></i> Text Content</h4>
                <hr>
                <div class="mb-3">
                    <label class="form-label">Login Page Welcome Text</label>
                    <textarea class="form-control" name="login_page_text" rows="3"><?php echo htmlspecialchars($settings['login_page_text'] ?? 'Welcome to SkillTrack Portfolio Management System. Please login to continue.'); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Footer Text</label>
                    <textarea class="form-control" name="footer_text" rows="2"><?php echo htmlspecialchars($settings['footer_text'] ?? '© 2024 SkillTrack Portfolio Management System. All rights reserved.'); ?></textarea>
                </div>
            </div>
            
            <button type="submit" name="save_settings" class="btn btn-primary btn-lg w-100">
                <i class="fas fa-save"></i> Save All Settings
            </button>
        </form>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>