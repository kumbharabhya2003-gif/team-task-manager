<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

if(!isset($_GET['id'])){
    die("Task ID not specified.");
}

$id = (int)$_GET['id']; // Get task ID safely

// Fetch task with developer name using JOIN
$sql = "
    SELECT t.*, u.username AS developer_name
    FROM tasks t
    LEFT JOIN users u ON t.developer_id = u.id
    WHERE t.id = $id
";
$result = $conn->query($sql);

if($result->num_rows == 0){
    die("Task not found.");
}

$task = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Task</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
body { background: #f4f6f9; font-family: Arial, sans-serif; }
.card {
    background: #fff;
    border-radius: 15px;
    padding: 20px;
    max-width: 600px;
    margin: 40px auto;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}
.card h3 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}
.card p {
    font-size: 1rem;
    margin-bottom: 12px;
}
.badge {
    font-size: 0.9rem;
    padding: 0.5em 0.8em;
}
.btn-orange {
    background: #ff7e5f;
    color: #fff;
    border: none;
}
.btn-orange:hover {
    background: #feb47b;
    color: #fff;
}
@media(max-width: 500px){
    .card { margin: 20px 10px; padding: 15px; }
    .card p { font-size: 0.9rem; }
}
</style>
</head>
<body>

<div class="card">
    <h3>📋 Task Details</h3>
    <p><strong>Project Task:</strong> <?= htmlspecialchars($task['project_task']) ?></p>
    <p><strong>Project Name:</strong> <?= htmlspecialchars($task['project_name']) ?></p>
    <p><strong>Developer:</strong> <?= htmlspecialchars($task['developer_name']) ?></p>
    <p><strong>Start Date:</strong> <?= $task['start_date'] ?> at <?= $task['start_time'] ?></p>
    <p><strong>End Date:</strong> <?= $task['end_date'] ?> at <?= $task['end_time'] ?></p>
    <p><strong>Priority:</strong> <?= $task['priority'] ?></p>
    <p><strong>Status:</strong> 
        <?php if(strtolower($task['remark']) == 'complete'): ?>
            <span class="badge bg-success">Complete</span>
        <?php else: ?>
            <span class="badge bg-danger">Incomplete</span>
        <?php endif; ?>
    </p>

    <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap">
        <a href="tasks_master.php" class="btn btn-orange"><i class="bi bi-arrow-left-circle"></i> Back to Tasks</a>
        <a href="edit_task.php?id=<?= $task['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil-square"></i> Edit Task</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
