<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'assessment_officer') {
    header("Location: index.php");
    exit();
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="assessment_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Header
fputcsv($output, ['ASSESSMENT REPORT - ' . getCollegeName()]);
fputcsv($output, ['Generated on:', date('Y-m-d H:i:s')]);
fputcsv($output, []);

// Overall Statistics
fputcsv($output, ['OVERALL STATISTICS']);
fputcsv($output, ['Total Assessments', $pdo->query("SELECT COUNT(*) FROM assessments WHERE visible_to_officer = 1 OR is_public = 1")->fetchColumn()]);
fputcsv($output, ['Total Submissions', $pdo->query("SELECT COUNT(*) FROM assessment_submissions")->fetchColumn()]);
fputcsv($output, ['Graded Submissions', $pdo->query("SELECT COUNT(*) FROM assessment_submissions WHERE status = 'graded'")->fetchColumn()]);
fputcsv($output, ['Average Score', $pdo->query("SELECT ROUND(AVG(score), 1) FROM assessment_submissions WHERE score IS NOT NULL")->fetchColumn() . '%']);
fputcsv($output, []);

// Department Performance
fputcsv($output, ['DEPARTMENT PERFORMANCE']);
fputcsv($output, ['Department', 'Assessments', 'Submissions', 'Average Score', 'Pass Rate']);

$depts = $pdo->query("
    SELECT u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM assessments a
    JOIN users u ON a.trainer_id = u.id
    LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_public = 1
    GROUP BY u.department
");

while($dept = $depts->fetch()) {
    fputcsv($output, [$dept['department'], $dept['assessment_count'], $dept['submission_count'], $dept['avg_score'] . '%', $dept['pass_rate'] . '%']);
}

fputcsv($output, []);

// Trainer Performance
fputcsv($output, ['TRAINER PERFORMANCE']);
fputcsv($output, ['Trainer', 'Department', 'Assessments', 'Submissions', 'Average Score', 'Pass Rate']);

$trainers = $pdo->query("
    SELECT u.full_name, u.department,
           COUNT(DISTINCT a.id) as assessment_count,
           COUNT(s.id) as submission_count,
           ROUND(AVG(s.score), 1) as avg_score,
           ROUND(SUM(CASE WHEN s.score >= a.passing_score THEN 1 ELSE 0 END) / COUNT(s.id) * 100, 1) as pass_rate
    FROM users u
    JOIN assessments a ON a.trainer_id = u.id
    LEFT JOIN assessment_submissions s ON s.assessment_id = a.id
    WHERE a.visible_to_officer = 1 OR a.is_public = 1
    GROUP BY u.id
    ORDER BY avg_score DESC
");

while($trainer = $trainers->fetch()) {
    fputcsv($output, [$trainer['full_name'], $trainer['department'], $trainer['assessment_count'], $trainer['submission_count'], $trainer['avg_score'] . '%', $trainer['pass_rate'] . '%']);
}

fclose($output);
exit();
?>