<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'principal') {
    header("Location: index.php");
    exit();
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="institution_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Summary
fputcsv($output, ['INSTITUTION REPORT - ' . getCollegeName()]);
fputcsv($output, ['Generated on:', date('Y-m-d H:i:s')]);
fputcsv($output, []);

// User Statistics
fputcsv($output, ['USER STATISTICS']);
fputcsv($output, ['Total Users', $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()]);
fputcsv($output, ['Admins', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn()]);
fputcsv($output, ['Principals', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'principal'")->fetchColumn()]);
fputcsv($output, ['HODs', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hod'")->fetchColumn()]);
fputcsv($output, ['Trainers', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainer'")->fetchColumn()]);
fputcsv($output, ['Trainees', $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'trainee'")->fetchColumn()]);
fputcsv($output, []);

// Portfolio Statistics
fputcsv($output, ['PORTFOLIO STATISTICS']);
fputcsv($output, ['Total Portfolio Pages', $pdo->query("SELECT COUNT(*) FROM portfolio_pages")->fetchColumn()]);
fputcsv($output, ['Total Content Blocks', $pdo->query("SELECT COUNT(*) FROM content_blocks")->fetchColumn()]);
fputcsv($output, ['Total Comments', $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn()]);
fputcsv($output, []);

// Assessment Statistics
fputcsv($output, ['ASSESSMENT STATISTICS']);
fputcsv($output, ['Total Assessments', $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn()]);
fputcsv($output, ['Total Submissions', $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn()]);
fputcsv($output, ['Graded Submissions', $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'graded'")->fetchColumn()]);
fputcsv($output, ['Average Score', $pdo->query("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn() . '%']);
fputcsv($output, []);

// Department Breakdown
fputcsv($output, ['DEPARTMENT BREAKDOWN']);
fputcsv($output, ['Department', 'Trainers', 'Trainees', 'Portfolios']);

$depts = $pdo->query("
    SELECT department, 
           SUM(CASE WHEN role = 'trainer' THEN 1 ELSE 0 END) as trainers,
           SUM(CASE WHEN role = 'trainee' THEN 1 ELSE 0 END) as trainees,
           (SELECT COUNT(*) FROM portfolio_pages p JOIN users u ON p.user_id = u.id WHERE u.department = users.department) as portfolios
    FROM users 
    WHERE department IS NOT NULL AND department != ''
    GROUP BY department
");

while($dept = $depts->fetch()) {
    fputcsv($output, [$dept['department'], $dept['trainers'], $dept['trainees'], $dept['portfolios']]);
}

fclose($output);
exit();
?>