<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'customer';

// ✅ Only allow access if the user has "view task" permission
if (empty($_SESSION['can_view_task']) || $_SESSION['can_view_task'] != 1) {
    echo "<script>alert('You do not have permission to view tasks!'); window.location.href='dashboard.php';</script>";
    exit();
}

// ✅ Get logged-in developer ID based on username
$dev_stmt = $conn->prepare("SELECT id FROM developers WHERE first_name = ?");
$dev_stmt->bind_param("s", $username);
$dev_stmt->execute();
$dev_result = $dev_stmt->get_result();
$developer = $dev_result->fetch_assoc();
$developer_id = $developer['id'] ?? 0;

// ✅ Fetch tasks conditionally
if ($role === 'manager') {
    // Manager sees all tasks
    $query = "
        SELECT 
            t.id, 
            t.project_task, 
            t.project_name, 
            t.start_date, 
            t.end_date, 
            t.priority, 
            t.remark,
            t.created_by,
            CONCAT(d.first_name, ' ', d.last_name) AS developer_name,
            d.role AS developer_role
        FROM tasks t
        LEFT JOIN developers d ON t.developer_id = d.id
        ORDER BY t.id DESC
    ";
    $stmt = $conn->prepare($query);
} else {
    // Normal user sees only their assigned tasks
    $query = "
        SELECT 
            t.id, 
            t.project_task, 
            t.project_name, 
            t.start_date, 
            t.end_date, 
            t.priority, 
            t.remark,
            t.created_by,
            CONCAT(d.first_name, ' ', d.last_name) AS developer_name,
            d.role AS developer_role
        FROM tasks t
        LEFT JOIN developers d ON t.developer_id = d.id
        WHERE t.developer_id = ?
        ORDER BY t.id DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $developer_id);
}

$stmt->execute();
$tasks_result = $stmt->get_result();

// Count total tasks for display numbering
$total_tasks = $tasks_result->num_rows;
$tasks = [];
while ($row = $tasks_result->fetch_assoc()) {
    $row['display_id'] = 1000 + $total_tasks--;
    $tasks[] = $row;
}

// Priority map
$priority_map = [
    1 => 'Low',
    2 => 'Medium',
    3 => 'High'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tasks Master</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #74ebd5, #ACB6E5);
    font-family: 'Poppins', sans-serif;
}
.card {
    margin: 40px auto;
    padding: 20px;
    max-width: 1000px;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
h3 {
    font-weight: 700;
    color: #333;
    text-align: center;
}
.table-responsive {
    border-radius: 10px;
    overflow-x: auto;
}
.table th, .table td {
    text-align: center;
    vertical-align: middle;
}
.table td {
    font-size: 0.95rem;
}
.btn-orange { background-color: orange; color: #fff; border: none; transition: 0.3s; }
.btn-orange:hover { background-color: #e69500; }
.btn { border-radius: 8px; }
.badge-low { background-color: #28a745; color: #fff; padding: 5px 10px; border-radius: 6px; }
.badge-medium { background-color: #ffc107; color: #000; padding: 5px 10px; border-radius: 6px; }
.badge-high { background-color: #dc3545; color: #fff; padding: 5px 10px; border-radius: 6px; }

@media (max-width: 768px) {
    .card { margin: 15px; padding: 15px; }
    .table thead { display: none; }
    .table, .table tbody, .table tr, .table td { display: block; width: 100%; }
    .table tr { background: #fff; margin-bottom: 15px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); padding: 10px; }
    .table td { text-align: left; padding: 10px 15px; border: none; position: relative; }
    .table td::before { content: attr(data-label); font-weight: 600; color: #555; display: block; margin-bottom: 5px; }
    .btn-group { display: flex; gap: 8px; justify-content: flex-start; flex-wrap: wrap; }
    .btn { flex: 1 1 auto; text-align: center; }
}
</style>
</head>
<body>

<div class="card">
    <h3 class="mb-4">📋 View Tasks</h3>
    <div class="table-responsive" id="printArea">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Task No.</th>
                    <th>Project</th>
                    <th>Task</th>
                    <th>Developer</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Priority</th>
                    <th>Remark</th>
                    <th>Created By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($tasks) > 0): ?>
                <?php foreach ($tasks as $t): ?>
                <tr id="row-<?= $t['id'] ?>">
                    <td data-label="Task No.">#<?= $t['display_id'] ?></td>
                    <td data-label="Project"><?= htmlspecialchars($t['project_name']) ?></td>
                    <td data-label="Task"><?= htmlspecialchars($t['project_task']) ?></td>
                    <td data-label="Developer">
                        <?= !empty($t['developer_name']) 
                            ? htmlspecialchars($t['developer_name'] . " (" . $t['developer_role'] . ")") 
                            : "<span class='text-muted'>Unassigned</span>" ?>
                    </td>
                    <td data-label="Start"><?= $t['start_date'] ?></td>
                    <td data-label="End"><?= $t['end_date'] ?></td>
                    <td data-label="Priority">
                        <?php 
                            $p = isset($priority_map[$t['priority']]) ? $priority_map[$t['priority']] : $t['priority'];
                            $color_class = strtolower($p);
                        ?>
                        <span class="badge-<?= $color_class ?>"><?= $p ?></span>
                    </td>
                    <td data-label="Remark"><?= htmlspecialchars($t['remark']) ?></td>
                    <td data-label="Created By"><?= htmlspecialchars($t['created_by']) ?></td>
                    <td data-label="Actions">
                        <div class="btn-group">
                            <a href="view_task.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                            <?php if ($role === 'manager' || $t['created_by'] === $username): ?>
                                <a href="edit_task.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil-square"></i></a>
                                <button class="btn btn-sm btn-danger delete-btn" data-id="<?= $t['id'] ?>"><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="10" class="text-center text-muted">No tasks found</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex gap-2 mt-3">
        <a href="dashboard.php" class="btn btn-orange flex-fill">⬅ Back to Dashboard</a>
        <button class="btn btn-primary flex-fill" onclick="window.print()">🖨 Print Tasks</button>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    $('.delete-btn').click(function(){
        var id = $(this).data('id');
        if(confirm('Are you sure you want to delete this task?')) {
            $.post('delete_task.php', {id: id}, function(response){
                var res = JSON.parse(response);
                if(res.status === 'success'){
                    alert('Task deleted successfully');
                    $('#row-'+id).remove();
                } else {
                    alert('Error: '+res.msg);
                }
            });
        }
    });
});
</script>
</body>
</html>
