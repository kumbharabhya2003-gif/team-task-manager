<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Ensure task ID is provided
if (!isset($_GET['id'])) {
    die("Task ID missing.");
}
$id = intval($_GET['id']);

// Fetch task details with developer info
$sql = "
    SELECT t.*, d.first_name, d.last_name
    FROM tasks t
    LEFT JOIN developers d ON t.developer_id = d.id
    WHERE t.id = $id
";
$result = $conn->query($sql);
if ($result->num_rows === 0) die("Task not found.");
$task = $result->fetch_assoc();

// Fetch developer list
$developers = $conn->query("SELECT id, CONCAT(first_name, ' ', last_name) AS name FROM developers ORDER BY first_name ASC");

// Check if redirected after adding a new developer
$newDeveloperId = isset($_GET['newdev']) ? intval($_GET['newdev']) : null;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $project_task = $_POST['project_task'];
    $project_name = $_POST['project_name'];
    $developer_id = $_POST['developer_id'];
    $start_date = $_POST['start_date'];
    $start_time = $_POST['start_time'];
    $end_date = $_POST['end_date'];
    $end_time = $_POST['end_time'];
    $priority = $_POST['priority'];
    $remark = $_POST['remark'];

    $stmt = $conn->prepare("
        UPDATE tasks SET
            project_task=?, project_name=?, developer_id=?, start_date=?, start_time=?,
            end_date=?, end_time=?, priority=?, remark=?
        WHERE id=?
    ");
    $stmt->bind_param(
        "ssissssisi",
        $project_task,
        $project_name,
        $developer_id,
        $start_date,
        $start_time,
        $end_date,
        $end_time,
        $priority,
        $remark,
        $id
    );

    if ($stmt->execute()) {
        header("Location: tasks_master.php");
        exit();
    } else {
        $error = "Error updating task: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Task</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #74ebd5, #ACB6E5);
    font-family: 'Poppins', sans-serif;
    padding: 40px;
}
.card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    max-width: 750px;
    margin: auto;
    padding: 30px;
}
h3 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 25px;
    color: #333;
}
label { font-weight: 500; }
.btn-primary, .btn-success, .btn-warning { border-radius: 50px; }
</style>
</head>
<body>

<div class="card">
    <h3>✏️ Edit Task</h3>

    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <form method="POST">

        <!-- Project Name -->
        <div class="mb-3">
            <label class="form-label">Project Name</label>
            <input type="text" name="project_name" class="form-control" 
                   value="<?= htmlspecialchars($task['project_name']) ?>" required>
        </div>

        <!-- Project Task -->
        <div class="mb-3">
            <label class="form-label">Task Description</label>
            <input type="text" name="project_task" class="form-control"
                   value="<?= htmlspecialchars($task['project_task']) ?>" required>
        </div>

        <!-- Developer Dropdown -->
        <div class="mb-3">
            <label class="form-label">Developer</label>
            <div class="input-group">
                <select name="developer_id" class="form-select" required>
                    <option value="">-- Select Developer --</option>
                    <?php while($dev = $developers->fetch_assoc()): ?>
                        <option value="<?= $dev['id'] ?>"
                            <?= ($task['developer_id'] == $dev['id'] || $newDeveloperId == $dev['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dev['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <!-- Add new developer button -->
                <button type="button" class="btn btn-primary"
                    onclick="window.location.href='form.php?return=edit_task.php&id=<?= $id ?>'">➕</button>
            </div>
        </div>

        <!-- Dates -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control"
                    value="<?= $task['start_date'] && $task['start_date'] != '0000-00-00' ? $task['start_date'] : '' ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Start Time</label>
                <input type="time" name="start_time" class="form-control"
                    value="<?= htmlspecialchars($task['start_time']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control"
                    value="<?= $task['end_date'] && $task['end_date'] != '0000-00-00' ? $task['end_date'] : '' ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">End Time</label>
                <input type="time" name="end_time" class="form-control"
                    value="<?= htmlspecialchars($task['end_time']) ?>">
            </div>
        </div>

        <!-- Priority & Remark -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select" required>
                    <option value="1" <?= $task['priority'] == 1 ? 'selected' : '' ?>>Low</option>
                    <option value="2" <?= $task['priority'] == 2 ? 'selected' : '' ?>>Medium</option>
                    <option value="3" <?= $task['priority'] == 3 ? 'selected' : '' ?>>High</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Remark</label>
                <select name="remark" class="form-select" required>
                    <option value="Incomplete" <?= $task['remark'] == "Incomplete" ? 'selected' : '' ?>>Incomplete</option>
                    <option value="Complete" <?= $task['remark'] == "Complete" ? 'selected' : '' ?>>Complete</option>
                </select>
            </div>
        </div>

        <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn btn-success btn-lg">💾 Update Task</button>
            <a href="tasks_master.php" class="btn btn-warning btn-lg">⬅ Back to Task Master</a>
        </div>
    </form>
</div>

</body>
</html>
