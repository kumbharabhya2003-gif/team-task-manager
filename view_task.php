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

$id = (int)$_GET['id'];

// Fetch task with developer name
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
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>View Task</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    background: linear-gradient(135deg, #74ebd5, #ACB6E5);
    font-family: 'Segoe UI', sans-serif;
    padding: 20px;
}
.task-card {
    background: #fff;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 6px 16px rgba(0,0,0,0.1);
    max-width: 650px;
    margin: 0 auto;
    transition: transform 0.2s ease-in-out;
}
.task-card:hover {
    transform: scale(1.01);
}
h3 {
    font-weight: 600;
    color: #0d6efd;
    margin-bottom: 15px;
    text-align: center;
}
.task-detail {
    border-bottom: 1px solid #eaeaea;
    padding: 10px 0;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
}
.task-detail strong {
    color: #333;
    flex: 1;
}
.task-detail span {
    flex: 2;
    text-align: right;
    color: #555;
    word-break: break-word;
}
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    color: #fff;
    font-weight: 500;
}
.complete {
    background-color: #28a745;
}
.incomplete {
    background-color: #dc3545;
}
.btn-back {
    background: #0d6efd;
    color: #fff;
    border: none;
    width: 100%;
    margin-top: 20px;
    font-weight: 500;
    border-radius: 10px;
    padding: 10px;
}
.btn-back:hover {
    background: #0b5ed7;
}
@media (max-width: 600px) {
    .task-card {
        padding: 20px;
        border-radius: 12px;
    }
    .task-detail {
        flex-direction: column;
        align-items: flex-start;
    }
    .task-detail span {
        text-align: left;
        margin-top: 4px;
    }
    h3 {
        font-size: 1.3rem;
    }
}
</style>
</head>
<body>

<div class="task-card">
    <h3><i class="fa-solid fa-clipboard-list me-2"></i>Task Details</h3>

    <div class="task-detail"><strong>Project Task:</strong><span><?= htmlspecialchars($task['project_task']) ?></span></div>
    <div class="task-detail"><strong>Project Name:</strong><span><?= htmlspecialchars($task['project_name']) ?></span></div>
    <div class="task-detail"><strong>Developer:</strong><span><?= htmlspecialchars($task['developer_name']) ?></span></div>
    <div class="task-detail"><strong>Start Date:</strong><span><?= $task['start_date'] ?> at <?= $task['start_time'] ?></span></div>
    <div class="task-detail"><strong>End Date:</strong><span><?= $task['end_date'] ?> at <?= $task['end_time'] ?></span></div>
    <div class="task-detail"><strong>Priority:</strong><span><?= htmlspecialchars($task['priority']) ?></span></div>
    <div class="task-detail"><strong>Remark:</strong>
        <span>
            <span class="status-badge <?= strtolower($task['remark']) ?>">
                <?= htmlspecialchars($task['remark']) ?>
            </span>
        </span>
    </div>

    <a href="tasks_master.php" class="btn btn-back">
        ⬅ Back to Task Master
    </a>
</div>

</body>
</html>
