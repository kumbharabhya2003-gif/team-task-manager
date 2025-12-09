<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Fetch company info for print header
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

// Search functionality
$search = '';
if (isset($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $query = "SELECT * FROM developers 
              WHERE first_name LIKE '%$search%' 
                 OR last_name LIKE '%$search%' 
                 OR mobile LIKE '%$search%'
                 OR qualification LIKE '%$search%'
              ORDER BY id DESC";
} else {
    $query = "SELECT * FROM developers ORDER BY id DESC";
}

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Developer List</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
body {
    background: linear-gradient(135deg, #74ebd5 0%, #ACB6E5 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
header {
    background: linear-gradient(90deg, #4e73df, #1cc88a);
    color: #fff;
    padding: 20px;
    text-align: center;
    font-size: 1.8rem;
    font-weight: bold;
    border-radius: 0 0 15px 15px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}
.actions {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    margin-bottom: 20px;
    gap: 10px;
}
.actions form {
    display: flex;
    flex: 1 1 250px;
}
.actions input {
    flex: 1;
    border-radius: 8px 0 0 8px;
    border: 1px solid #ced4da;
    padding: 10px;
}
.actions button {
    border-radius: 0 8px 8px 0;
    border: none;
}
.btn-print {
    background: #007bff;
    color: white;
}
.btn-print:hover {
    background: #0056b3;
    color: white;
}
.card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}
.dev-card {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 6px 15px rgba(0,0,0,0.1);
    padding: 20px;
    transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
}
.dev-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
.dev-card h5 {
    color: #4e73df;
    font-weight: bold;
    margin-bottom: 10px;
}
.dev-card p {
    margin: 4px 0;
    color: #555;
}
.action-buttons {
    margin-top: 10px;
    display: flex;
    justify-content: space-around;
}
.action-buttons button,
.action-buttons a {
    border-radius: 8px;
    width: 40px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.btn-dashboard {
    background-color: orange;
    color: white;
    border: none;
    margin-top: 25px;
}
.btn-dashboard:hover {
    background-color: darkorange;
    color: white;
}
.modal-header {
    background: #1cc88a;
    color: #fff;
}
@media(max-width:768px){
    header {
        font-size: 1.5rem;
        padding: 15px;
    }
    .actions { flex-direction: column; }
    .actions form { flex-direction: column; }
    .actions input, .actions button, .actions a { width: 100%; margin-bottom: 8px; }
}
@media print {
    .actions, .btn, header { display: none !important; }
    body { background: #fff; }
}
</style>
</head>
<body>

<header>Employee List</header>

<div class="container">
    <div class="actions">
        <!-- Search -->
        <form method="GET">
            <input type="text" name="search" placeholder="Search developers..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
        <!-- Print Button -->
        <button class="btn btn-print" onclick="printDevelopers()"><i class="bi bi-printer"></i> Print</button>
        <a href="dashboard.php" class="btn btn-dashboard">⬅ Back to Dashboard</a>
    </div>

    <div class="card-grid" id="developerGrid">
        <?php if($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <div class="dev-card" id="card-<?= $row['id'] ?>">
                <h5><?= htmlspecialchars($row['first_name']) . " " . htmlspecialchars($row['last_name']) ?></h5>
                <p><i class="bi bi-telephone"></i> <strong>Mobile:</strong> <?= htmlspecialchars($row['mobile']) ?></p>
                <p><i class="bi bi-gender-ambiguous"></i> <strong>Gender:</strong> <?= htmlspecialchars($row['gender']) ?></p>
                <p><i class="bi bi-mortarboard"></i> <strong>Qualification:</strong> <?= htmlspecialchars($row['qualification']) ?></p>
                
                <div class="action-buttons">
                    <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewModal<?= $row['id'] ?>"><i class="bi bi-eye"></i></button>
                    <a href="edit_developer.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                    <button class="btn btn-danger btn-sm delete-btn" data-id="<?= $row['id'] ?>"><i class="bi bi-trash"></i></button>
                </div>
            </div>

            <!-- View Modal -->
            <div class="modal fade" id="viewModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Developer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body text-start">
                    <p><strong>ID:</strong> <?= $row['id'] ?></p>
                    <p><strong>First Name:</strong> <?= htmlspecialchars($row['first_name']) ?></p>
                    <p><strong>Last Name:</strong> <?= htmlspecialchars($row['last_name']) ?></p>
                    <p><strong>Mobile:</strong> <?= htmlspecialchars($row['mobile']) ?></p>
                    <p><strong>Gender:</strong> <?= htmlspecialchars($row['gender']) ?></p>
                    <p><strong>Qualification:</strong> <?= htmlspecialchars($row['qualification']) ?></p>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                  </div>
                </div>
              </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center text-muted w-100">No developers found.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    $('.delete-btn').click(function(){
        var id = $(this).data('id');
        if(confirm('Are you sure you want to delete this developer?')) {
            $.post('delete_developer.php', {id: id}, function(response){
                var res = JSON.parse(response);
                if(res.status === 'success'){
                    alert('Developer deleted successfully');
                    $('#card-'+id).fadeOut(300, function(){ $(this).remove(); });
                } else {
                    alert('Error: '+res.msg);
                }
            });
        }
    });
});

// Print developers with company info
function printDevelopers() {
    var content = document.getElementById('developerGrid').innerHTML;
    var win = window.open('', '', 'height=900,width=1000');
    win.document.write('<html><head><title>Developer List</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">');
    win.document.write('<style>body{font-family:sans-serif;} h2{text-align:center;margin-bottom:20px;} .dev-card{border:1px solid #ccc; margin-bottom:10px; padding:10px; border-radius:8px;} </style>');
    win.document.write('</head><body>');
    win.document.write('<div style="text-align:center; margin-bottom:20px;">');
    win.document.write('<h2><?= htmlspecialchars($company_info['company_name'] ?? 'Company Name') ?></h2>');
    win.document.write('<p><?= htmlspecialchars($company_info['address'] ?? '') ?></p>');
    win.document.write('<p>Email: <?= htmlspecialchars($company_info['email'] ?? '') ?> | Mobile: <?= htmlspecialchars($company_info['mobile'] ?? '') ?></p>');
    win.document.write('<hr style="margin:10px auto; border-top:1px solid #000;">');
    win.document.write('<h4>Developer List</h4>');
    win.document.write('</div>');
    win.document.write(content);
    win.document.write('</body></html>');
    win.document.close();
    win.print();
}
</script>

</body>
</html>
