<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Check user ID
if (!isset($_GET['id'])) {
    header("Location: view_users.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch user details
$sql = "SELECT * FROM view_users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "❌ User not found!";
    exit();
}

$message = "";

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username       = trim($_POST['username']);
    $email          = trim($_POST['email']);
    $password       = trim($_POST['password']); // new password

    $can_add_task    = isset($_POST['can_add_task']) ? 1 : 0;
    $can_view_task   = isset($_POST['can_view_task']) ? 1 : 0;
    $can_add_member  = isset($_POST['can_add_member']) ? 1 : 0;
    $can_view_member = isset($_POST['can_view_member']) ? 1 : 0;
    $can_add_ticket  = isset($_POST['can_add_ticket']) ? 1 : 0;
    $can_view_ticket = isset($_POST['can_view_ticket']) ? 1 : 0;

    // --- Update password if provided ---
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update users table (for login)
        $update_login_sql = "UPDATE users SET password=? WHERE id=?";
        $stmt_login = $conn->prepare($update_login_sql);
        $stmt_login->bind_param("si", $hashed_password, $id);
        $stmt_login->execute();

        // Update view_users table (to show plain password)
        $update_view_password_sql = "UPDATE view_users SET password=? WHERE id=?";
        $stmt_view = $conn->prepare($update_view_password_sql);
        $stmt_view->bind_param("si", $password, $id);
        $stmt_view->execute();
    }

    // --- Update other details in view_users ---
    $update_sql = "UPDATE view_users 
                   SET username=?, email=?, 
                       can_add_task=?, can_view_task=?, 
                       can_add_member=?, can_view_member=?, 
                       can_add_ticket=?, can_view_ticket=? 
                   WHERE id=?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param(
        "ssiiiiiii",
        $username, $email,
        $can_add_task, $can_view_task,
        $can_add_member, $can_view_member,
        $can_add_ticket, $can_view_ticket,
        $id
    );

    if ($update_stmt->execute()) {
        $message = "✅ User updated successfully!";
        // Refresh data
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "❌ Error updating user: " . $update_stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f8f9fa; }
        .card { border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
        .card-header { background:#0d6efd; color:#fff; font-size:18px; font-weight:600; }
        .form-check { margin-bottom:10px; }
    </style>
</head>
<body class="p-3">

<div class="container" style="max-width:650px;">
    <div class="card">
        <div class="card-header">✏ Edit User</div>
        <div class="card-body">
            
            <?php if ($message): ?>
                <div class="alert alert-info"><?= $message ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">👤 Username</label>
                    <input type="text" name="username" class="form-control" 
                           value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">📧 Email</label>
                    <input type="email" name="email" class="form-control" 
                           value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">🔒 New Password (leave blank to keep current)</label>
                    <input type="text" name="password" class="form-control" 
                           value="<?= htmlspecialchars($user['password']) ?>" 
                           placeholder="Enter new password if you want to change">
                </div>

                <h5 class="mt-4 mb-3">🔑 Permissions</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_add_task" <?= $user['can_add_task'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Add Task</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_view_task" <?= $user['can_view_task'] ? 'checked' : '' ?>>
                            <label class="form-check-label">View Task</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_add_member" <?= $user['can_add_member'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Add Member</label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_view_member" <?= $user['can_view_member'] ? 'checked' : '' ?>>
                            <label class="form-check-label">View Member</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_add_ticket" <?= $user['can_add_ticket'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Add Ticket</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="can_view_ticket" <?= $user['can_view_ticket'] ? 'checked' : '' ?>>
                            <label class="form-check-label">View Ticket</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="view_users.php" class="btn btn-secondary">⬅ Back</a>
                    <button type="submit" class="btn btn-success">💾 Save Changes</button>
                </div>
            </form>

        </div>
    </div>
</div>

</body>
</html>
