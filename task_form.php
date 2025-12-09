<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Fetch projects
$projects = $conn->query("SELECT DISTINCT project_name FROM tasks ORDER BY project_name ASC");

// Get new developer ID if redirected from form.php
$newDeveloperId = isset($_GET['newdev']) ? intval($_GET['newdev']) : null;

// Default role filter
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';

// Fetch developers filtered by role if selected
$roleQuery = $roleFilter ? "WHERE role = '".$conn->real_escape_string($roleFilter)."'" : "";
$developers = $conn->query("SELECT id, CONCAT(first_name, ' ', last_name) AS name, role FROM developers $roleQuery ORDER BY first_name ASC");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $project_name = !empty($_POST['new_project_name']) ? $_POST['new_project_name'] : $_POST['project_name'];
    $project_task = $_POST['project_task'];
    $developer_id = $_POST['developer_id'];
    $start_date   = $_POST['start_date'];
    $end_date     = $_POST['end_date'];
    $priority     = $_POST['priority'];
    $remark       = $_POST['remark'];
    $start_time   = $_POST['start_time'];
    $end_time     = $_POST['end_time'];

    if (empty($developer_id)) {
        $error = "Please select a developer!";
    } else {
        $stmt = $conn->prepare("INSERT INTO tasks (project_task, project_name, developer_id, start_date, start_time, end_date, end_time, priority, remark)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissssss", $project_task, $project_name, $developer_id, $start_date, $start_time, $end_date, $end_time, $priority, $remark);
        if ($stmt->execute()) $success = "✅ Task added successfully!";
        else $error = "❌ Error: " . $stmt->error;
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Task</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #74ebd5, #ACB6E5); font-family: 'Poppins', sans-serif; padding: 20px; }
.card { background: #fff; border-radius: 15px; box-shadow: 0px 10px 25px rgba(0,0,0,0.15); }
.card-header { background: linear-gradient(90deg, #1cc88a, #4e73df); color: #fff; font-weight: bold; font-size: 1.4rem; border-radius: 15px 15px 0 0; }
.btn-primary, .btn-success, .btn-warning { border-radius: 50px; }
</style>
</head>
<body>
<div class="container">
    <div class="card mx-auto p-4" style="max-width: 800px;">
        <div class="card-header text-center mb-4">➕ Add New Task</div>

        <?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>
        <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

        <form method="POST" id="taskForm">
            <!-- Project Name -->
            <div class="mb-3">
                <label class="form-label">Project Name</label>
                <div class="input-group">
                    <input list="projectList" name="project_name" id="projectInput" class="form-control" placeholder="Type or select project" required>
                    <datalist id="projectList">
                        <?php while($row = $projects->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($row['project_name']) ?>"></option>
                        <?php endwhile; ?>
                    </datalist>
                    <button type="button" class="btn btn-primary" onclick="toggleNewProject()">➕</button>
                </div>
            </div>

            <div class="mb-3 d-none" id="newProjectDiv">
                <label class="form-label">New Project Name</label>
                <div class="input-group">
                    <input type="text" id="newProjectName" name="new_project_name" class="form-control" placeholder="Enter new project name">
                    <button type="button" class="btn btn-success" onclick="enableNewProject()">Use this project</button>
                </div>
            </div>

            <!-- Task Description -->
            <div class="mb-3">
                <label class="form-label">Project Description</label>
                <input type="text" name="project_task" class="form-control" placeholder="Enter Task Name" required>
            </div>

            <!-- Developer -->
            <div class="mb-3">
                <label class="form-label">Developer</label>
                <div class="input-group">
                    <select name="developer_id" class="form-select" required size="1">
                        <?php while($dev = $developers->fetch_assoc()): ?>
                            <option value="<?= $dev['id'] ?>" <?= ($newDeveloperId == $dev['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dev['name'])." (".$dev['role'].")" ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" class="btn btn-primary" onclick="window.location.href='form.php?return=task_form.php'">➕</button>
                </div>
            </div>

            <!-- Role Filter
            <div class="mb-3">
                <label class="form-label">Filter by Role</label>
                <select class="form-select" onchange="filterRole(this.value)">
                    <option value="">All Roles</option>
                    <option value="Developer" <?= ($roleFilter=='Developer')?'selected':'' ?>>Developer</option>
                    <option value="Tester" <?= ($roleFilter=='Tester')?'selected':'' ?>>Tester</option>
                    <option value="Manager" <?= ($roleFilter=='Manager')?'selected':'' ?>>Manager</option>
                    <option value="Other" <?= ($roleFilter=='Other')?'selected':'' ?>>Other</option>
                </select>
            </div> -->

            <!-- Dates -->
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control"></div>
            </div>

            <!-- Priority & Remark -->
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select" required>
                        <option value="1">Low</option>
                        <option value="2">Medium</option>
                        <option value="3">High</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Remark</label>
                    <select name="remark" class="form-select" required>
                        <option value="Incomplete">Incomplete</option>
                        <option value="Complete">Complete</option>
                    </select>
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-success btn-lg">Submit Task</button>
                <a href="dashboard.php" class="btn btn-warning btn-lg">⬅ Back to Dashboard</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleNewProject() { document.getElementById("newProjectDiv").classList.toggle("d-none"); }
function enableNewProject() {
    const newProject = document.getElementById("newProjectName").value.trim();
    if(!newProject) return alert("Enter project name!");
    document.getElementById("projectInput").value = newProject;
    document.getElementById("newProjectDiv").classList.add("d-none");
}

function filterRole(role) {
    let url = 'task_form.php';
    if(role) url += '?role=' + role;
    window.location.href = url;
}
</script>
</body>
</html>
