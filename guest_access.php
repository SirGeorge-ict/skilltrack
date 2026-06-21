<?php
session_start();
require_once 'config/db.php';

$error = '';

// Check if already logged in as guest
if (isset($_SESSION['guest_access']) && $_SESSION['guest_expires'] > time()) {
    header("Location: guest_portfolios.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $access_code = trim($_POST['access_code'] ?? '');
    
    // Check against database or hardcoded (you can change this)
    // For production, store access codes in a database table
    $valid_codes = ['VERIFIER2024', 'EXTERNAL2024', 'QA2024'];
    
    if (in_array($access_code, $valid_codes)) {
        $_SESSION['guest_access'] = true;
        $_SESSION['guest_expires'] = time() + (7 * 24 * 60 * 60); // 7 days
        $_SESSION['guest_name'] = 'External Verifier';
        
        // Log access
        if (function_exists('logAction')) {
            logAction(null, 'External Verifier Access', 'External verifier accessed using code: ' . $access_code);
        }
        
        header("Location: guest_portfolios.php");
        exit();
    } else {
        $error = "Invalid access code. Please contact the administrator.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>External Verifier Access - SkillTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .verifier-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .verifier-card { background: white; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; max-width: 450px; width: 100%; }
        .verifier-header { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; padding: 30px; text-align: center; }
        .verifier-header h2 { margin: 0; font-size: 28px; font-weight: bold; }
        .verifier-body { padding: 40px; }
        .form-control { border-radius: 10px; padding: 12px; }
        .btn-verify { background: linear-gradient(135deg, #2c3e50, #3498db); color: white; border: none; padding: 12px; width: 100%; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: transform 0.3s; }
        .btn-verify:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="verifier-container">
        <div class="verifier-card">
            <div class="verifier-header">
                <i class="fas fa-user-check fa-3x mb-3"></i>
                <h2>External Verifier Portal</h2>
                <p>Access Portfolios and Assessments</p>
            </div>
            <div class="verifier-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label><i class="fas fa-key"></i> Access Code</label>
                        <input type="password" class="form-control" name="access_code" required placeholder="Enter your access code">
                        <small class="text-muted">Contact the administrator for access code</small>
                    </div>
                    <button type="submit" class="btn-verify">Verify & Access</button>
                </form>
                
                <div class="text-center mt-4">
                    <small class="text-muted">This portal is for quality assurance and verification purposes only.<br>All access is logged and monitored.</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>