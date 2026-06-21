<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'timetabler') {
    header("Location: index.php");
    exit();
}

$current_term_id = $_GET['term_id'] ?? null;
$selected_class_id = $_GET['class_id'] ?? null;

if (!$current_term_id) {
    $active_term = $pdo->query("SELECT id, term_name FROM academic_terms WHERE is_active = 1 LIMIT 1")->fetch();
    if ($active_term) $current_term_id = $active_term['id'];
}

$terms = $pdo->query("SELECT * FROM academic_terms ORDER BY academic_year DESC, term_number")->fetchAll();

// Get all classes for dropdown
$classes = $pdo->query("SELECT * FROM school_classes WHERE is_active = 1 ORDER BY class_code")->fetchAll();

// Get days and periods
$days = $pdo->query("SELECT * FROM days WHERE is_active = 1 ORDER BY day_order")->fetchAll();
$periods = $pdo->query("SELECT * FROM periods WHERE is_active = 1 ORDER BY period_number")->fetchAll();

// Build timetable matrix
$timetable_matrix = [];
foreach($days as $day) {
    foreach($periods as $period) {
        $timetable_matrix[$day['id']][$period['id']] = [];
    }
}

$class_info = null;

if ($selected_class_id) {
    $class_info = $pdo->prepare("SELECT * FROM school_classes WHERE id = ?");
    $class_info->execute([$selected_class_id]);
    $class_info = $class_info->fetch();
    
    $stmt = $pdo->prepare("
        SELECT te.*, 
               t.full_name as teacher_name,
               r.venue_name, r.venue_code,
               d.day_name, p.period_number, p.start_time, p.end_time
        FROM timetable_entries te
        JOIN users t ON te.teacher_id = t.id
        LEFT JOIN venues r ON te.room_id = r.id
        JOIN days d ON te.day_id = d.id
        JOIN periods p ON te.period_id = p.id
        WHERE te.class_id = ? AND te.term_id = ?
        ORDER BY d.day_order, p.period_number
    ");
    $stmt->execute([$selected_class_id, $current_term_id]);
    $timetable = $stmt->fetchAll();
    
    foreach($timetable as $entry) {
        $timetable_matrix[$entry['day_id']][$entry['period_id']][] = $entry;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Class Timetable - Timetabler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main-content { margin-left: 260px; padding: 20px; }
        .timetable-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; overflow-x: auto; }
        .timetable-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .timetable-table th, .timetable-table td { border: 1px solid #ddd; padding: 8px; vertical-align: top; }
        .timetable-table th { background: #2c3e50; color: white; text-align: center; }
        .period-col { background: #f8f9fa; font-weight: bold; width: 80px; text-align: center; }
        .entry-card { background: #e8f5e9; margin-bottom: 5px; padding: 6px; border-radius: 4px; }
        .info-card { background: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .filter-bar { background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        @media (max-width: 768px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><i class="fas fa-book"></i> Class Timetable</div>
            <a href="timetabler_master_timetable.php" class="btn btn-secondary">Master Timetable</a>
            <a href="timetabler_teacher_timetable.php" class="btn btn-info">Teacher Timetable</a>
        </div>
        
        <div class="filter-bar">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <label>Select Term</label>
                    <select name="term_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach($terms as $term): ?>
                            <option value="<?php echo $term['id']; ?>" <?php echo ($current_term_id == $term['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($term['term_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label>Select Class</label>
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Select Class --</option>
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo ($selected_class_id == $class['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['class_code'] . ' - ' . $class['class_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">View Timetable</button>
                </div>
            </form>
        </div>
        
        <div class="timetable-card">
            <?php if($selected_class_id && $class_info): ?>
                <div class="info-card">
                    <h5><?php echo htmlspecialchars($class_info['class_code'] . ' - ' . $class_info['class_name']); ?></h5>
                    <p class="mb-0">Grade Level: <?php echo $class_info['grade_level']; ?> | Section: <?php echo htmlspecialchars($class_info['section']); ?></p>
                    <p>Capacity: <?php echo $class_info['capacity']; ?> students</p>
                </div>
                
                <h4><i class="fas fa-calendar-week"></i> Timetable for <?php echo htmlspecialchars($class_info['class_name']); ?></h4>
                <p class="text-muted">This schedule repeats weekly for the entire term.</p>
                
                <div class="table-responsive">
                    <table class="timetable-table">
                        <thead>
                            <tr>
                                <th class="period-col">Period</th>
                                <?php foreach($days as $day): ?>
                                    <th><?php echo $day['day_name']; ?></th>
                                <?php endforeach; ?>
                             </div>
                        </thead>
                        <tbody>
                            <?php foreach($periods as $period): ?>
                            <tr>
                                <td class="period-col">
                                    <strong>P<?php echo $period['period_number']; ?></strong><br>
                                    <small><?php echo date('H:i', strtotime($period['start_time'])); ?></small>
                                 </div>
                                <?php foreach($days as $day): ?>
                                    <td>
                                        <?php 
                                        $entries = $timetable_matrix[$day['id']][$period['id']] ?? [];
                                        foreach($entries as $entry):
                                        ?>
                                            <div class="entry-card">
                                                <strong><?php echo htmlspecialchars($entry['teacher_name']); ?></strong><br>
                                                <?php if($entry['room_name']): ?>
                                                    <small><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($entry['room_name']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                     </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                     </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Please select a class to view its timetable.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>