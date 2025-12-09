<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: loginnew.php");
    exit();
}

// Check ticket ID
if (!isset($_GET['id'])) {
    header("Location: view_tickets.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch ticket details
$sql = "SELECT * FROM tickets WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

if (!$ticket) {
    echo "❌ Ticket not found!";
    exit();
}

$message = "";

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $priority    = trim($_POST['priority']);
    $status      = trim($_POST['status']);

    $image_path = $ticket['image']; // keep old image by default

    // Handle new image upload
    if (isset($_FILES['ticket_image']) && $_FILES['ticket_image']['error'] === 0) {
        $target_dir = "uploads/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_tmp  = $_FILES['ticket_image']['tmp_name'];
        $file_name = time() . '_' . basename($_FILES['ticket_image']['name']);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($file_tmp, $target_file)) {
            // Delete old image if exists
            if (!empty($ticket['image']) && file_exists($ticket['image'])) {
                unlink($ticket['image']);
            }
            $image_path = $conn->real_escape_string($target_file);
        } else {
            $message = "❌ Failed to upload new image!";
        }
    }

    // Update ticket in DB
    $update_sql = "UPDATE tickets SET title=?, description=?, priority=?, status=?, image=? WHERE id=?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssssi", $title, $description, $priority, $status, $image_path, $id);

    if ($update_stmt->execute()) {
        $message = "✅ Ticket updated successfully!";
        // Refresh ticket data
        $stmt->execute();
        $ticket = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "❌ Error updating ticket: " . $update_stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Ticket</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #6399e6ff, #9c66d1ff); }
.card { max-width:700px; margin:auto; }
.btn-dashboard { background-color: #ff8800; color: #fff; font-weight: bold; }
</style>
</head>
<body class="p-3">

<div class="container">
    <h2 class="mb-4 text-center">Edit Ticket</h2>

    <div class="card shadow p-4">
        <?php if ($message): ?>
            <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Ticket Title</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($ticket['title']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($ticket['description']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select" required>
                    <option value="Low" <?= $ticket['priority']=='Low'?'selected':'' ?>>Low</option>
                    <option value="Medium" <?= $ticket['priority']=='Medium'?'selected':'' ?>>Medium</option>
                    <option value="High" <?= $ticket['priority']=='High'?'selected':'' ?>>High</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="Open" <?= $ticket['status']=='Open'?'selected':'' ?>>Open</option>
                    <option value="Closed" <?= $ticket['status']=='Closed'?'selected':'' ?>>Closed</option>
                </select>
            </div>

            <?php if(!empty($ticket['image']) && file_exists($ticket['image'])): ?>
                <div class="mb-3">
                    <a href="<?= htmlspecialchars($ticket['image']) ?>" class="btn btn-primary" target="_blank">View Current Image</a>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">Upload New Image (optional)</label>
                <input type="file" name="ticket_image" class="form-control" accept="image/*">
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-success">💾 Save Changes</button>
                <a href="view_tickets.php" class="btn btn-dashboard mt-2">⬅ Back to Tickets</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
