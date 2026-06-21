<?php
require_once 'config/db.php';

// Get school settings
$school_settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $school_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $school_settings = [];
}

$school_name = $school_settings['school_name'] ?? 'SkillTrack Institute';
$school_logo = $school_settings['school_logo'] ?? '';
$school_motto = $school_settings['school_motto'] ?? 'Excellence in Education';
$login_page_text = $school_settings['login_page_text'] ?? 'Welcome to SkillTrack Portfolio Management System. Please login to continue.';
$system_name = $school_settings['system_name'] ?? 'SkillTrack Portfolio Management System';
$school_favicon = $school_settings['school_favicon'] ?? '';

// Set favicon
if ($school_favicon && file_exists($school_favicon)) {
    echo '<link rel="icon" type="image/x-icon" href="' . $school_favicon . '">';
}

// Session check
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['department'] = $user['department'] ?? '';
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - <?php echo htmlspecialchars($school_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php if($school_favicon && file_exists($school_favicon)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo $school_favicon; ?>">
    <?php endif; ?>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }
        .login-header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 3px solid white;
        }
        .login-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }
        .login-header .school-name {
            margin: 10px 0 0;
            font-size: 18px;
            opacity: 0.9;
        }
        .login-header .school-motto {
            margin: 5px 0 0;
            font-size: 12px;
            opacity: 0.7;
        }
        .login-body {
            padding: 40px;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px;
        }
        .btn-login {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
        }
        .login-footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <?php if($school_logo && file_exists($school_logo)): ?>
                    <img src="<?php echo $school_logo; ?>" class="login-logo" alt="School Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap fa-4x mb-3"></i>
                <?php endif; ?>
                <h2><?php echo htmlspecialchars($school_name); ?></h2>
                <div class="school-name"><?php echo htmlspecialchars($school_name); ?></div>
                <div class="school-motto"><?php echo htmlspecialchars($school_motto); ?></div>
            </div>
            <div class="login-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="alert alert-info mb-4">
                    <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($login_page_text); ?>
                </div>
                
                <form method="POST">
                    <div class="mb-3">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" class="form-control" name="username" required placeholder="Enter your username">
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-key"></i> Password</label>
                        <input type="password" class="form-control" name="password" required placeholder="Enter your password">
                    </div>
                    <button type="submit" class="btn-login">Login to System</button>
                </form>
            </div>
            <div class="login-footer">
                <?php echo nl2br(htmlspecialchars($school_settings['footer_text'] ?? '© 2024 SkillTrack Portfolio Management System. All rights reserved.')); ?>
            </div>
        </div>
    </div>
</body>
</html>