<?php
session_start();
include 'db.php';

$success = $error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $email    = trim($_POST['email']);

    // ✅ Sanitize username
    $username = strtolower($username);

    // Checkbox permissions
    $can_add_task    = isset($_POST['can_add_task']) ? 1 : 0;
    $can_view_task   = isset($_POST['can_view_task']) ? 1 : 0;
    $can_add_member  = isset($_POST['can_add_member']) ? 1 : 0;
    $can_view_member = isset($_POST['can_view_member']) ? 1 : 0;
    $can_add_ticket  = isset($_POST['can_add_ticket']) ? 1 : 0;
    $can_view_ticket = isset($_POST['can_view_ticket']) ? 1 : 0;

    // ✅ Check if username already exists
    $check = $conn->prepare("SELECT id FROM view_users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "⚠️ Username already exists!";
    } else {
        // ✅ Insert user record
        $sql = "INSERT INTO view_users 
                (username, password, email, can_add_task, can_view_task, can_add_member, can_view_member, can_add_ticket, can_view_ticket) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssiiiiii", $username, $password, $email, 
                          $can_add_task, $can_view_task, 
                          $can_add_member, $can_view_member,
                          $can_add_ticket, $can_view_ticket);

        if ($stmt->execute()) {
            $success = "✅ User added successfully!";
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add User</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { 
    background: linear-gradient(135deg, #4e73df, #1cc88a);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}
.container {
    max-width: 600px;
    width: 100%;
}
.card {
    border-radius: 15px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.15);
    overflow: hidden;
}
.card-header {
    background: linear-gradient(90deg,#4e73df,#1cc88a);
    color: #fff;
    font-size: 1.3rem;
    font-weight: bold;
    text-align: center;
    padding: 15px;
}
.btn-success { background: #1cc88a; border: none; }
.btn-success:hover { background: #17a673; }
.btn-secondary { background: #4e73df; border: none; }
.btn-secondary:hover { background: #2e59d9; }
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">➕ Add User</div>
        <div class="card-body p-4">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">👤 Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Enter username" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">🔑 Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">📧 Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter email" required>
                </div>

                <h5 class="mt-4">🔐 Permissions</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_add_task">
                            <label class="form-check-label">Add Task</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_view_task">
                            <label class="form-check-label">View Task</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_add_member">
                            <label class="form-check-label">Add Member</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_view_member">
                            <label class="form-check-label">View Member</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_add_ticket">
                            <label class="form-check-label">Add Tickets</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="can_view_ticket">
                            <label class="form-check-label">View Tickets</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="dashboard.php" class="btn btn-secondary">⬅ Back</a>
                    <button type="submit" class="btn btn-success">✅ Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
