<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$type = $_GET['type'] ?? 'full';
$college_name = getCollegeName();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="report_' . $type . '_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Add college header
fputcsv($output, [$college_name]);
fputcsv($output, ['System Report - ' . ucfirst($type)]);
fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
fputcsv($output, []);

if ($type == 'users') {
    fputcsv($output, ['USER REPORT']);
    fputcsv($output, ['ID', 'Username', 'Full Name', 'Email', 'Mobile', 'Role', 'Department', 'Status', 'Created At']);
    
    $users = $pdo->query("SELECT id, username, full_name, email, mobile_number, role, department, is_active, created_at FROM users ORDER BY role, full_name");
    while($user = $users->fetch()) {
        fputcsv($output, [
            $user['id'], $user['username'], $user['full_name'], $user['email'],
            $user['mobile_number'], $user['role'], $user['department'],
            $user['is_active'] ? 'Active' : 'Inactive', $user['created_at']
        ]);
    }
    
} elseif ($type == 'portfolios') {
    fputcsv($output, ['PORTFOLIO REPORT']);
    fputcsv($output, ['Page ID', 'User', 'Role', 'Department', 'Page Title', 'Blocks', 'Created At']);
    
    $portfolios = $pdo->query("
        SELECT p.id, u.full_name, u.role, u.department, p.title, 
               (SELECT COUNT(*) FROM content_blocks WHERE page_id = p.id) as block_count,
               p.created_at
        FROM portfolio_pages p
        JOIN users u ON p.user_id = u.id
        ORDER BY u.department, u.full_name
    ");
    while($row = $portfolios->fetch()) {
        fputcsv($output, [
            $row['id'], $row['full_name'], $row['role'], $row['department'],
            $row['title'], $row['block_count'], $row['created_at']
        ]);
    }
    
} elseif ($type == 'assessments') {
    fputcsv($output, ['ASSESSMENT REPORT']);
    fputcsv($output, ['Assessment ID', 'Title', 'Trainer', 'Department', 'Type', 'Submissions', 'Avg Score', 'Pass Rate', 'Created']);
    
    $assessments = $pdo->query("
        SELECT a.id, a.title, u.full_name as trainer, u.department, a.assessment_type,
               COUNT(s.id) as submissions,
               ROUND(AVG(s.score), 1) as avg_score,
               ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate,
               a.created_at
        FROM assessments a
        JOIN users u ON a.trainer_id = u.id
        LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
        GROUP BY a.id
        ORDER BY u.department, u.full_name
    ");
    while($row = $assessments->fetch()) {
        fputcsv($output, [
            $row['id'], $row['title'], $row['trainer'], $row['department'],
            $row['assessment_type'], $row['submissions'] ?: 0,
            $row['avg_score'] ?: 'N/A', $row['pass_rate'] ?: 'N/A', $row['created_at']
        ]);
    }
    
} else {
    // Full report
    fputcsv($output, ['FULL SYSTEM REPORT']);
    fputcsv($output, []);
    fputcsv($output, ['SYSTEM SUMMARY']);
    fputcsv($output, ['Total Users', $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()]);
    fputcsv($output, ['Total Trainers', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn()]);
    fputcsv($output, ['Total Trainees', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee'")->fetchColumn()]);
    fputcsv($output, ['Total Portfolio Pages', $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn()]);
    fputcsv($output, ['Total Assessments', $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn()]);
    fputcsv($output, ['Total Submissions', $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn()]);
    fputcsv($output, []);
    
    fputcsv($output, ['USER BREAKDOWN BY ROLE']);
    fputcsv($output, ['Role', 'Count']);
    $roles = ['admin', 'principal', 'deputy_academics', 'assessment_officer', 'hod', 'trainer', 'trainee'];
    foreach($roles as $role) {
        $count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
        $count->execute([$role]);
        fputcsv($output, [ucfirst(str_replace('_', ' ', $role)), $count->fetchColumn()]);
    }
}

fclose($output);
exit();
?>