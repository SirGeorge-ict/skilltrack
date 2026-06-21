<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$userId = $_SESSION['user_id'];
$success = '';
$error = '';

$user = getUserById($userId);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle profile image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $uploadDir = 'uploads/profile_images/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . '_' . basename($_FILES['profile_image']['name']);
        $targetPath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetPath)) {
            $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
            $stmt->execute([$targetPath, $userId]);
            $_SESSION['profile_image'] = $targetPath;
            $success = "Profile image updated!";
        }
    }
    
    // Handle profile update
    if (isset($_POST['update_profile'])) {
        $full_name = $_POST['full_name'];
        $mobile_number = $_POST['mobile_number'];
        $email = $_POST['email'];
        $bio = $_POST['bio'];
        $portfolio_visibility = $_POST['portfolio_visibility'];
        
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, mobile_number = ?, email = ?, bio = ?, portfolio_visibility = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $mobile_number, $email, $bio, $portfolio_visibility, $userId])) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully!";
            logAction($userId, 'Update Profile', 'User updated profile');
            $user = getUserById($userId);
        } else {
            $error = "Failed to update profile";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-image-preview { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 3px solid #3498db; }
        .upload-area { border: 2px dashed #3498db; border-radius: 10px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; }
        .upload-area:hover { background: #e3f2fd; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-user-circle"></i> My Profile</div>
        </div>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Profile Image Section -->
            <div class="col-md-4">
                <div class="content-card text-center">
                    <form method="POST" enctype="multipart/form-data">
                        <?php if($user['profile_image']): ?>
                            <img src="<?php echo $user['profile_image']; ?>" class="profile-image-preview" id="profilePreview">
                        <?php else: ?>
                            <div class="profile-image-preview bg-light d-flex align-items-center justify-content-center mx-auto">
                                <i class="fas fa-user fa-5x text-secondary"></i>
                            </div>
                        <?php endif; ?>
                        <div class="upload-area mt-3" onclick="document.getElementById('profileImage').click()">
                            <i class="fas fa-camera"></i> Click to change profile photo
                        </div>
                        <input type="file" name="profile_image" id="profileImage" style="display:none" accept="image/*" onchange="this.form.submit()">
                    </form>
                </div>
            </div>
            
            <!-- Profile Information Section -->
            <div class="col-md-8">
                <div class="content-card">
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Mobile Number</label>
                            <input type="tel" class="form-control" name="mobile_number" value="<?php echo htmlspecialchars($user['mobile_number']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Bio / About Me</label>
                            <textarea class="form-control" name="bio" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label>Role</label>
                            <input type="text" class="form-control" value="<?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label>Department</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['department']); ?>" disabled>
                        </div>
                        
                        <?php if($user['admission_number']): ?>
                        <div class="mb-3">
                            <label>Admission Number</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['admission_number']); ?>" disabled>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Portfolio Visibility Setting -->
                        <div class="mb-3">
                            <label><i class="fas fa-eye"></i> Portfolio Visibility</label>
                            <select class="form-control" name="portfolio_visibility">
                                <option value="public" <?php echo ($user['portfolio_visibility'] ?? 'public') == 'public' ? 'selected' : ''; ?>>
                                    🌍 Public - Anyone can view (including external verifiers)
                                </option>
                                <option value="link" <?php echo ($user['portfolio_visibility'] ?? '') == 'link' ? 'selected' : ''; ?>>
                                    🔗 Link Only - Only people with the direct link
                                </option>
                                <option value="private" <?php echo ($user['portfolio_visibility'] ?? '') == 'private' ? 'selected' : ''; ?>>
                                    🔒 Private - Only logged-in users with permission
                                </option>
                            </select>
                            <small class="text-muted">Control who can view your portfolio</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">Update Profile</button>
                    </form>
                    
                    <hr>
                    
                    <div class="text-center">
                        <a href="change_password.php" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('profileImage')?.addEventListener('change', function(e) {
            if(e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePreview').src = e.target.result;
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    </script>
</body>
</html>