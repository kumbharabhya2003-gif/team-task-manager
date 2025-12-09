<?php
session_start();
if (!isset($_SESSION['username'])) {
    echo json_encode([]);
    exit();
}
include 'db.php';
header('Content-Type: application/json');

// Combine date + time into one deadline
$sql = "SELECT id, project_task, project_name, developer, end_date, end_time
        FROM tasks
        WHERE remark = 'Incomplete'
        AND TIMESTAMP(end_date, IFNULL(end_time,'00:00:00')) 
            BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 DAY)
        ORDER BY end_date, end_time
        LIMIT 50";

$res = $conn->query($sql);
$tasks = [];
while ($row = $res->fetch_assoc()) {
    $tasks[] = $row;
}
echo json_encode($tasks);
