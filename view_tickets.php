<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: loginnew.php");
    exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'user'; // default role

// ✅ Build query depending on role
if ($role === 'manager' || $role === 'admin') {
    // Managers or admins see all tickets
    $open_tickets = $conn->query("SELECT * FROM tickets WHERE status='Open' ORDER BY created_at DESC");
    $closed_tickets = $conn->query("SELECT * FROM tickets WHERE status='Closed' ORDER BY created_at DESC");
} else {
    // Normal users only see their own tickets
    $stmt_open = $conn->prepare("SELECT * FROM tickets WHERE status='Open' AND created_by = ? ORDER BY created_at DESC");
    $stmt_open->bind_param("s", $username);
    $stmt_open->execute();
    $open_tickets = $stmt_open->get_result();

    $stmt_closed = $conn->prepare("SELECT * FROM tickets WHERE status='Closed' AND created_by = ? ORDER BY created_at DESC");
    $stmt_closed->bind_param("s", $username);
    $stmt_closed->execute();
    $closed_tickets = $stmt_closed->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>View Tickets</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #6399e6ff, #9c66d1ff); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
.container { padding: 30px 15px; }
h2 { text-align: center; margin-bottom: 20px; font-weight: 700; color: #333; }
h3 { margin-top: 30px; margin-bottom: 15px; color: #1d3557; }
.ticket-card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 6px 18px rgba(0,0,0,0.1); transition: transform 0.3s, box-shadow 0.3s; }
.ticket-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
.ticket-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.ticket-title { font-weight: 600; font-size: 18px; color: #1d3557; }
.ticket-id { font-size: 14px; color: #555; margin-left: 10px; }
.ticket-body p { margin: 5px 0; }

.badge-priority { padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; color: #fff; }
.badge-Low { background-color: #28a745; }
.badge-Medium { background-color: #ffc107; color: #000; }
.badge-High { background-color: #dc3545; }

.btn-edit, .btn-delete, .btn-image { font-size: 14px; padding: 5px 10px; border-radius: 8px; }
.btn-delete { background-color: #dc3545; color: #fff; border: none; }
.btn-delete:hover { background-color: #a71d2a; }
.btn-dashboard { background-color: #ff8800; color: #fff; font-weight: bold; margin-bottom: 20px; }
.btn-image { background-color: #0d6efd; color: #fff; text-decoration: none; }
.btn-image:hover { background-color: #084298; color: #fff; }

@media(max-width:576px){
    .ticket-card { padding: 15px; }
    .ticket-title { font-size: 16px; }
}
</style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="btn btn-dashboard">⬅ Back to Dashboard</a>

    <!-- Open Tickets -->
    <h3>Open Tickets</h3>
    <?php if($open_tickets->num_rows > 0): ?>
        <?php while($row = $open_tickets->fetch_assoc()): ?>
            <?php $display_ticket_no = 1000 + $row['id']; ?>
            <div class="ticket-card" id="ticket-<?= $row['id'] ?>">
                <div class="ticket-header">
                    <div>
                        <span class="ticket-title"><?= htmlspecialchars($row['title']) ?></span>
                        <span class="ticket-id">#<?= $display_ticket_no ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if ($role === 'manager' || $role === 'admin' || $row['created_by'] === $username): ?>
                            <a href="edit_ticket.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-edit" title="Edit Ticket">✏️</a>
                            <button class="btn btn-delete" data-id="<?= $row['id'] ?>" title="Delete Ticket">&times;</button>
                        <?php endif; ?>
                        <?php if(!empty($row['image']) && file_exists($row['image'])): ?>
                            <a href="<?= htmlspecialchars($row['image']) ?>" class="btn btn-image" target="_blank">View Image</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="ticket-body">
                    <p><strong>Description:</strong> <?= htmlspecialchars($row['description']) ?></p>
                    <p><strong>Priority:</strong> <span class="badge-priority badge-<?= $row['priority'] ?>"><?= $row['priority'] ?></span></p>
                    <p><strong>Status:</strong> <?= htmlspecialchars($row['status']) ?></p>
                    <p><strong>Created By:</strong> <?= htmlspecialchars($row['created_by']) ?></p>
                    <p><strong>Created At:</strong> <?= $row['created_at'] ?></p>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="text-muted">No open tickets.</p>
    <?php endif; ?>

    <!-- Closed Tickets -->
    <h3>Closed Tickets</h3>
    <?php if($closed_tickets->num_rows > 0): ?>
        <?php while($row = $closed_tickets->fetch_assoc()): ?>
            <?php $display_ticket_no = 1000 + $row['id']; ?>
            <div class="ticket-card" id="ticket-<?= $row['id'] ?>">
                <div class="ticket-header">
                    <div>
                        <span class="ticket-title"><?= htmlspecialchars($row['title']) ?></span>
                        <span class="ticket-id">#<?= $display_ticket_no ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if ($role === 'manager' || $role === 'admin' || $row['created_by'] === $username): ?>
                            <a href="edit_ticket.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-edit" title="Edit Ticket">✏️</a>
                            <button class="btn btn-delete" data-id="<?= $row['id'] ?>" title="Delete Ticket">&times;</button>
                        <?php endif; ?>
                        <?php if(!empty($row['image']) && file_exists($row['image'])): ?>
                            <a href="<?= htmlspecialchars($row['image']) ?>" class="btn btn-image" target="_blank">View Image</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="ticket-body">
                    <p><strong>Description:</strong> <?= htmlspecialchars($row['description']) ?></p>
                    <p><strong>Priority:</strong> <span class="badge-priority badge-<?= $row['priority'] ?>"><?= $row['priority'] ?></span></p>
                    <p><strong>Status:</strong> <?= htmlspecialchars($row['status']) ?></p>
                    <p><strong>Created By:</strong> <?= htmlspecialchars($row['created_by']) ?></p>
                    <p><strong>Created At:</strong> <?= $row['created_at'] ?></p>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="text-muted">No closed tickets.</p>
    <?php endif; ?>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    $('.btn-delete').click(function(){
        var id = $(this).data('id');
        if(confirm('Are you sure you want to delete this ticket?')) {
            $.post('delete_ticket.php', {id: id}, function(response){
                try {
                    var res = JSON.parse(response);
                    if(res.status === 'success'){
                        alert('Ticket deleted successfully');
                        $('#ticket-'+id).remove();
                    } else {
                        alert('Error: ' + res.msg);
                    }
                } catch(e){
                    alert('Unexpected error');
                    console.error(response);
                }
            });
        }
    });
});
</script>

</body>
</html>
 