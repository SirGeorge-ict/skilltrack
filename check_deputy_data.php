<?php
require_once 'config/db.php';

echo "<h2>Deputy Academics Data Check</h2>";

// Check current deputy academics user
$deputy = $pdo->query("SELECT * FROM users WHERE role = 'deputy_academics'")->fetch();
if ($deputy) {
    echo "<h3>Deputy Academics User:</h3>";
    echo "ID: " . $deputy['id'] . "<br>";
    echo "Name: " . $deputy['full_name'] . "<br>";
    echo "Department: " . $deputy['department'] . "<br>";
    echo "Session Department: " . ($_SESSION['department'] ?? 'Not set') . "<br>";
} else {
    echo "<p style='color:red'>No deputy academics user found!</p>";
}

// Check all trainers
echo "<h3>All Trainers in Database:</h3>";
$trainers = $pdo->query("SELECT * FROM users WHERE role = 'trainer'")->fetchAll();
if (empty($trainers)) {
    echo "<p style='color:red'>No trainers found in database!</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Department</th></tr>";
    foreach($trainers as $t) {
        echo "<tr>";
        echo "<td>" . $t['id'] . "</td>";
        echo "<td>" . $t['full_name'] . "</td>";
        echo "<td>" . $t['email'] . "</td>";
        echo "<td>" . ($t['department'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check departments
echo "<h3>Departments in Database:</h3>";
$depts = $pdo->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != ''")->fetchAll();
foreach($depts as $d) {
    echo "- " . $d['department'] . "<br>";
}

// Fix: Update deputy academics department to match trainers
if ($deputy && !empty($trainers)) {
    $trainer_dept = $trainers[0]['department'];
    echo "<p>Updating deputy academics department to: " . $trainer_dept . "</p>";
    $update = $pdo->prepare("UPDATE users SET department = ? WHERE role = 'deputy_academics'");
    $update->execute([$trainer_dept]);
    echo "<p style='color:green'>Updated! Please login again.</p>";
}
?>