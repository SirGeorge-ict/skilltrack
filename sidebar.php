<?php
// Check if session exists
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    return;
}

// Get school settings from database
global $pdo;
$school_settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $school_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $school_settings = [];
}

$school_short_name = $school_settings['school_short_name'] ?? 'SkillTrack';
$school_logo = $school_settings['school_logo'] ?? '';
$school_name = $school_settings['school_name'] ?? 'SkillTrack Institute';
$school_motto = $school_settings['school_motto'] ?? 'Excellence in Education';

$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'guest';
$user_email = $_SESSION['email'] ?? '';

// Function to get unread notification count
if (!function_exists('getUnreadNotificationCount')) {
    function getUnreadNotificationCount($user_id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
$unread_count = getUnreadNotificationCount($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if($school_settings['school_favicon'] ?? false): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo $school_settings['school_favicon']; ?>">
    <?php endif; ?>
    <style>
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #fff;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h4 {
            margin: 10px 0 0;
            font-size: 1.2rem;
            color: #fff;
        }
        
        .sidebar-header h4 i {
            color: #4fc3f7;
        }
        
        .sidebar-header p {
            margin: 5px 0 0;
            font-size: 0.7rem;
            color: rgba(255,255,255,0.6);
        }
        
        .school-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            border: 2px solid #4fc3f7;
        }
        
        .user-info {
            padding: 15px 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            margin: 0 15px 20px 15px;
        }
        
        .user-info .user-name {
            font-weight: bold;
            font-size: 1rem;
            margin-bottom: 5px;
        }
        
        .user-info .user-name i {
            margin-right: 8px;
            color: #4fc3f7;
        }
        
        .user-info .user-role {
            font-size: 0.75rem;
            color: #4fc3f7;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .user-info .user-role i {
            margin-right: 5px;
        }
        
        .user-info .user-email {
            font-size: 0.7rem;
            color: rgba(255,255,255,0.5);
            word-break: break-all;
        }
        
        .sidebar-nav {
            padding: 0 15px;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .sidebar-nav a i {
            width: 25px;
            margin-right: 10px;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .sidebar-nav a:hover {
            background: rgba(79, 195, 247, 0.2);
            color: #4fc3f7;
            padding-left: 20px;
        }
        
        .sidebar-nav a.active {
            background: linear-gradient(90deg, #4fc3f7, #0288d1);
            color: #fff;
        }
        
        .sidebar-nav .nav-header {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.4);
            padding: 15px 15px 5px 15px;
            margin-top: 10px;
        }
        
        .sidebar-nav .nav-header i {
            margin-right: 5px;
            font-size: 0.7rem;
        }
        
        .sidebar-nav hr {
            margin: 15px 0;
            border-color: rgba(255,255,255,0.1);
        }
        
        .logout-btn {
            margin-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
            margin-bottom: 30px;
        }
        
        .logout-btn a {
            color: #ff6b6b;
        }
        
        .logout-btn a:hover {
            background: rgba(255,107,107,0.2);
            color: #ff6b6b;
        }
        
        .badge-notification {
            margin-left: auto;
            background: #ff6b6b;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: bold;
        }
        
        /* Scrollbar Styling */
        .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: #4fc3f7;
            border-radius: 5px;
        }
        
        /* Main content offset */
        body {
            margin: 0;
            padding: 0;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
            min-height: 100vh;
            background: #f4f6f9;
        }
        
        /* Top bar styles */
        .top-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .page-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
        }
        
        .page-title i {
            margin-right: 10px;
            color: #4fc3f7;
        }
        
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .content-card h4 {
            margin-bottom: 15px;
            color: #333;
            border-left: 4px solid #4fc3f7;
            padding-left: 15px;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1001;
                background: #1a1a2e;
                color: white;
                border: none;
                padding: 10px 15px;
                border-radius: 5px;
                cursor: pointer;
                box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            }
            .menu-toggle i {
                font-size: 1.2rem;
            }
        }
        
        @media (min-width: 769px) {
            .menu-toggle {
                display: none;
            }
        }
    </style>
</head>
<body>

<!-- Mobile Menu Toggle Button -->
<button class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar" id="sidebar">
    <!-- Sidebar Header with School Logo and Name -->
    <div class="sidebar-header">
        <?php if($school_logo && file_exists($school_logo)): ?>
            <img src="<?php echo $school_logo; ?>" class="school-logo" alt="School Logo">
        <?php else: ?>
            <i class="fas fa-graduation-cap fa-3x mb-2"></i>
        <?php endif; ?>
        <h4><?php echo htmlspecialchars($school_short_name); ?></h4>
        <p><?php echo htmlspecialchars($school_motto); ?></p>
    </div>
    
    <div class="user-info">
        <div class="user-name">
            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($user_name); ?>
        </div>
        <div class="user-role">
            <i class="fas <?php 
                switch($user_role) {
                    case 'admin': echo 'fa-crown'; break;
                    case 'principal': echo 'fa-building'; break;
                    case 'deputy_academics': echo 'fa-chalkboard-user'; break;
                    case 'assessment_officer': echo 'fa-clipboard-list'; break;
                    case 'hod': echo 'fa-chalkboard-user'; break;
                    case 'trainer': echo 'fa-chalkboard-teacher'; break;
                    case 'trainee': echo 'fa-user-graduate'; break;
                    default: echo 'fa-user';
                }
            ?>"></i>
            <?php 
            switch($user_role) {
                case 'admin': echo 'Administrator'; break;
                case 'principal': echo 'Principal'; break;
                case 'deputy_academics': echo 'Deputy Principal - Academics'; break;
                case 'assessment_officer': echo 'Assessment Officer'; break;
                case 'hod': echo 'Head of Department'; break;
                case 'trainer': echo 'Trainer'; break;
                case 'trainee': echo 'Trainee'; break;
                default: echo ucfirst($user_role);
            }
            ?>
        </div>
        <div class="user-email">
            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_email); ?>
        </div>
    </div>
    
    <div class="sidebar-nav">
        
        <!-- ============================================ -->
        <!-- DASHBOARD (All Users) -->
        <!-- ============================================ -->
        <a href="dashboard.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <!-- ============================================ -->
        <!-- PORTFOLIO (All Users) -->
        <!-- ============================================ -->
        <div class="nav-header">
            <i class="fas fa-folder-open"></i> Portfolio
        </div>
        <a href="portfolio_builder.php">
            <i class="fas fa-edit"></i> Portfolio Builder
        </a>
        <a href="view_portfolio.php?user_id=<?php echo $_SESSION['user_id']; ?>" target="_blank">
            <i class="fas fa-eye"></i> View My Portfolio
        </a>
        
        <!-- ============================================ -->
        <!-- ASSESSMENTS (All Users except Trainees) -->
        <!-- ============================================ -->
        <?php if($user_role != 'trainee'): ?>
        <hr>
        <div class="nav-header">
            <i class="fas fa-tasks"></i> Assessments
        </div>
        
        <!-- Create Assessment - Universal for ALL roles -->
        <a href="create_assessment_universal.php">
            <i class="fas fa-plus-circle"></i> Create Assessment
        </a>
        
        <!-- My Assessments - Different for each role -->
        <?php if($user_role == 'admin'): ?>
            <a href="admin_assessments.php">
                <i class="fas fa-list"></i> My Assessments
            </a>
            <a href="admin_grade_submissions.php">
                <i class="fas fa-check-double"></i> Grade Submissions
            </a>
        <?php elseif(in_array($user_role, ['principal', 'deputy_academics', 'assessment_officer'])): ?>
            <a href="my_assessments_universal.php">
                <i class="fas fa-list"></i> My Assessments
            </a>
            <a href="assessment_submissions.php">
                <i class="fas fa-check-double"></i> View Submissions
            </a>
        <?php elseif($user_role == 'hod'): ?>
            <a href="trainer_assessments.php">
                <i class="fas fa-list"></i> My Assessments
            </a>
            <a href="trainer_grade_assessments.php">
                <i class="fas fa-check-double"></i> Grade Submissions
            </a>
        <?php elseif($user_role == 'trainer'): ?>
            <a href="trainer_assessments.php">
                <i class="fas fa-list"></i> My Assessments
            </a>
            <a href="trainer_grade_assessments.php">
                <i class="fas fa-check-double"></i> Grade Submissions
            </a>
        <?php endif; ?>
        
        <?php endif; // End of assessments section for non-trainee ?>
        
        <!-- ============================================ -->
        <!-- ADMIN MENU -->
        <!-- ============================================ -->
        <?php if($user_role == 'admin'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-building"></i> Institution
            </div>
            <a href="admin_departments.php">
                <i class="fas fa-building"></i> Departments
            </a>
            <a href="admin_courses.php">
                <i class="fas fa-book"></i> Courses
            </a>
            <a href="admin_units.php">
                <i class="fas fa-layer-group"></i> Units
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-calendar-alt"></i> Academic
            </div>
            <a href="admin_academic_years.php">
                <i class="fas fa-calendar-alt"></i> Academic Years
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-users"></i> User Management
            </div>
            <a href="admin_users.php">
                <i class="fas fa-users"></i> All Users
            </a>
            <a href="admin_hod_list.php">
                <i class="fas fa-chalkboard-user"></i> HODs
            </a>
            <a href="admin_trainers.php">
                <i class="fas fa-chalkboard-teacher"></i> Trainers
            </a>
            <a href="admin_trainees.php">
                <i class="fas fa-user-graduate"></i> Trainees
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-cog"></i> System
            </div>
            <a href="admin_settings.php">
                <i class="fas fa-cog"></i> System Settings
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-chart-line"></i> Reports
            </div>
            <a href="admin_reports.php">
                <i class="fas fa-chart-line"></i> System Reports
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-user-check"></i> External Access
            </div>
            <a href="guest_access.php" target="_blank">
                <i class="fas fa-user-check"></i> External Verifier Portal
            </a>
        
        <!-- ============================================ -->
        <!-- PRINCIPAL MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'principal'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-building"></i> Institution Overview
            </div>
            <a href="principal_portfolios.php">
                <i class="fas fa-folder-open"></i> All Portfolios
            </a>
            <a href="principal_reports.php">
                <i class="fas fa-chart-line"></i> Institution Reports
            </a>
        
        <!-- ============================================ -->
        <!-- DEPUTY PRINCIPAL ACADEMICS MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'deputy_academics'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-graduation-cap"></i> Academic Overview
            </div>
            <a href="deputy_portfolios.php">
                <i class="fas fa-chalkboard-teacher"></i> Trainer Portfolios
            </a>
            <a href="deputy_trainee_portfolios.php">
                <i class="fas fa-user-graduate"></i> Trainee Portfolios
            </a>
            <a href="deputy_reports.php">
                <i class="fas fa-chart-line"></i> Academic Reports
            </a>
        
        <!-- ============================================ -->
        <!-- ASSESSMENT OFFICER MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'assessment_officer'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-clipboard-list"></i> Assessment Management
            </div>
            <a href="officer_assessments.php">
                <i class="fas fa-clipboard-list"></i> All Assessments
            </a>
            <a href="officer_assessment_reports.php">
                <i class="fas fa-chart-line"></i> Assessment Reports
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-folder-open"></i> Portfolio Monitoring
            </div>
            <a href="officer_portfolios.php">
                <i class="fas fa-folder-open"></i> Trainer Portfolios
            </a>
        
        <!-- ============================================ -->
        <!-- HOD MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'hod'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-users"></i> Staff Management
            </div>
            <a href="hod_trainers.php">
                <i class="fas fa-chalkboard-teacher"></i> Manage Trainers
            </a>
            <a href="hod_trainees.php">
                <i class="fas fa-user-graduate"></i> Manage Trainees
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-tasks"></i> Unit Assignment
            </div>
            <a href="hod_assign_units.php">
                <i class="fas fa-user-plus"></i> Assign Units to Staff
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-chart-line"></i> Department Reports
            </div>
            <a href="hod_reports.php">
                <i class="fas fa-chart-line"></i> Department Reports
            </a>
        
        <!-- ============================================ -->
        <!-- TRAINER MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'trainer'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-book"></i> My Units
            </div>
            <a href="trainer_units.php">
                <i class="fas fa-book"></i> My Assigned Units
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-users"></i> Students
            </div>
            <a href="trainer_trainees.php">
                <i class="fas fa-users"></i> My Trainees
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-chart-line"></i> Performance
            </div>
            <a href="trainer_reports.php">
                <i class="fas fa-chart-bar"></i> My Reports
            </a>
        
        <!-- ============================================ -->
        <!-- TRAINEE MENU -->
        <!-- ============================================ -->
        <?php elseif($user_role == 'trainee'): ?>
            <hr>
            <div class="nav-header">
                <i class="fas fa-user-plus"></i> Enrollment
            </div>
            <a href="trainee_select_trainer.php">
                <i class="fas fa-user-plus"></i> Select Trainers / Enroll
            </a>
            <a href="trainee_my_enrollments.php">
                <i class="fas fa-list-check"></i> My Enrolled Units
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-tasks"></i> Assessments
            </div>
            <a href="trainee_view_assessments.php">
                <i class="fas fa-tasks"></i> My Assessments
            </a>
            <a href="trainee_submissions.php">
                <i class="fas fa-paper-plane"></i> My Submissions
            </a>
            <hr>
            <div class="nav-header">
                <i class="fas fa-chart-line"></i> My Progress
            </div>
            <a href="trainee_results.php">
                <i class="fas fa-chart-line"></i> My Results
            </a>
        
        <?php endif; ?>
        
        <!-- ============================================ -->
        <!-- PROFILE & SETTINGS (All Users) -->
        <!-- ============================================ -->
        <hr>
        <div class="nav-header">
            <i class="fas fa-user"></i> Account
        </div>
        <a href="profile.php">
            <i class="fas fa-user-circle"></i> My Profile
        </a>
        <a href="change_password.php">
            <i class="fas fa-key"></i> Change Password
        </a>
        <a href="notifications.php">
            <i class="fas fa-bell"></i> Notifications
            <?php if($unread_count > 0): ?>
                <span class="badge-notification"><?php echo $unread_count; ?></span>
            <?php else: ?>
                <span class="badge-notification">0</span>
            <?php endif; ?>
        </a>
        
        <!-- ============================================ -->
        <!-- LOGOUT -->
        <!-- ============================================ -->
        <div class="logout-btn">
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
    </div>
</div>

<script>
    // Toggle sidebar for mobile
    function toggleSidebar() {
        var sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('open');
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        var sidebar = document.getElementById('sidebar');
        var toggleBtn = document.querySelector('.menu-toggle');
        
        if (window.innerWidth <= 768) {
            if (sidebar && toggleBtn && !sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                sidebar.classList.remove('open');
            }
        }
    });
    
    // Set active class based on current URL
    document.addEventListener('DOMContentLoaded', function() {
        var currentUrl = window.location.pathname.split('/').pop();
        var links = document.querySelectorAll('.sidebar-nav a');
        
        links.forEach(function(link) {
            var href = link.getAttribute('href');
            if (href === currentUrl) {
                link.classList.add('active');
            } else if ((currentUrl === '' || currentUrl === 'index.php') && href === 'dashboard.php') {
                link.classList.add('active');
            }
        });
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        var sidebar = document.getElementById('sidebar');
        if (window.innerWidth > 768 && sidebar) {
            sidebar.classList.remove('open');
        }
    });
</script>

</body>
</html>