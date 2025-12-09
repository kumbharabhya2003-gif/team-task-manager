<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: loginnew.php");
    exit();
}

// Get next ticket number based on AUTO_INCREMENT
$result = $conn->query("SELECT MAX(id) AS max_id FROM tickets");
$row = $result->fetch_assoc();
$next_id = $row['max_id'] ? $row['max_id'] + 1 : 1;

// Display ticket number starting from 1001
$display_ticket_no = 1000 + $next_id;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add Ticket</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #6399e6ff, #9c66d1ff);
}
.card {
    max-width: 700px;
    margin: auto;
}
.btn-dashboard {
    background-color: #ff8800;
    color: #fff;
    font-weight: bold;
}
.ticket-number {
    font-weight: bold;
    font-size: 1.1rem;
    margin-bottom: 15px;
    color: #333;
}
</style>
</head>
<body class="p-3">

<div class="container">
    <h2 class="mb-4 text-center">Add Ticket</h2>

    <div class="card shadow p-4">
        <!-- enctype="multipart/form-data" is required for file upload -->
        <form method="POST" action="save_ticket.php" enctype="multipart/form-data">

            <!-- Display next ticket number starting from 1001 -->
            <p class="ticket-number">Ticket No: <?= $display_ticket_no ?></p>

            <div class="mb-3">
                <label class="form-label">Ticket Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4" required></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select" required>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload Image (optional)</label>
                <input type="file" name="ticket_image" class="form-control" accept="image/*">
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary">Add Ticket</button>
                <a href="dashboard.php" class="btn btn-dashboard mb-4">⬅ Back to Dashboard</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
