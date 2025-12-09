<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: loginnew.php");
    exit();
}

$role = $_SESSION['role'] ?? 'customer';

// ---------------- STATS (manager only) ----------------
$total_employees = $total_tasks = $total_tickets = $total_customers = 0;
$completed = $incomplete = 0;

if ($role === 'manager') {
    $total_employees = $conn->query("SELECT COUNT(*) as total FROM developers")->fetch_assoc()['total'];
    $total_tasks     = $conn->query("SELECT COUNT(*) as total FROM tasks")->fetch_assoc()['total'];
    $total_tickets   = $conn->query("SELECT COUNT(*) as total FROM tickets")->fetch_assoc()['total'];
    $total_customers = $conn->query("SELECT COUNT(*) as total FROM customers")->fetch_assoc()['total'];

    $completed  = $conn->query("SELECT COUNT(*) as c FROM tasks WHERE remark='Complete'")->fetch_assoc()['c'];
    $incomplete = $conn->query("SELECT COUNT(*) as i FROM tasks WHERE remark='Incomplete'")->fetch_assoc()['i'];
}

// ---------------- ALERTS (manager only) ----------------
$alerts = [];
if ($role === 'manager') {
    $now       = date("Y-m-d H:i:s");
    $yesterday = date("Y-m-d H:i:s", strtotime("-1 day"));

    $task_sql = "
        SELECT 
            t.id, 
            t.project_name, 
            t.project_task, 
            CONCAT(d.first_name, ' ', d.last_name) AS developer, 
            t.end_date, 
            t.end_time
        FROM tasks t
        JOIN developers d ON t.developer_id = d.id
        WHERE t.remark = 'Incomplete'
          AND DATE(t.end_date) = CURDATE() + INTERVAL 1 DAY
    ";
    $task_result = $conn->query($task_sql);
    if ($task_result && $task_result->num_rows > 0) {
        while ($task = $task_result->fetch_assoc()) {
            $alerts[] = [
                'id' => "task-".$task['id'],
                'msg' => "⏰ Task <b>{$task['project_task']}</b> in <b>{$task['project_name']}</b> (Dev: {$task['developer']}) is due tomorrow ({$task['end_date']} {$task['end_time']})"
            ];
        }
    }

    $completed_sql = "
        SELECT t.id, t.project_name, t.project_task, u.username AS developer, t.completed_at
        FROM tasks t
        JOIN view_users u ON t.developer_id = u.id
        WHERE t.remark='Complete'
          AND t.completed_at BETWEEN '$yesterday' AND '$now'
    ";
    $res = $conn->query($completed_sql);
    if ($res && $res->num_rows > 0) {
        while ($task = $res->fetch_assoc()) {
            $alerts[] = [
                'id' => "task-done-".$task['id'],
                'msg' => "✅ Completed: <b>{$task['project_task']}</b> in <b>{$task['project_name']}</b> by {$task['developer']} at {$task['completed_at']}"
            ];
        }
    }

    $cust_sql = "
        SELECT id, customer_name, amc_amount, expiry_date, status 
        FROM customers 
        WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
        ORDER BY expiry_date ASC
    ";
    $cust_res = $conn->query($cust_sql);
    if ($cust_res && $cust_res->num_rows > 0) {
        while ($c = $cust_res->fetch_assoc()) {
            $status_text = ($c['status'] === 'paid') ? 'Paid' : 'Unpaid';
            $expiry_status = (strtotime($c['expiry_date']) < strtotime(date('Y-m-d')))
                ? "Expired"
                : "Expiring Soon";
            $alerts[] = [
                'id' => "cust-".$c['id'],
                'msg' => "⚠ AMC {$expiry_status}: <b>{$c['customer_name']}</b> (₹{$c['amc_amount']}, {$status_text}) - Expiry: {$c['expiry_date']}"
            ];
        }
    }
}

// ---------------- CUSTOMER AMC PAYMENTS (TOTAL AMOUNT FOR MONTHWISE CHART) ----------------
$month_labels = [];
$month_paid_amount = [];
$month_unpaid_amount = [];

if ($role === 'manager') {
    for ($m=1; $m<=12; $m++) {
        $month_labels[] = date('M', mktime(0,0,0,$m,1));
        $paid_amount = $conn->query("SELECT IFNULL(SUM(amc_amount),0) as total FROM customers WHERE MONTH(expiry_date) = $m AND status='paid'")->fetch_assoc()['total'];
        $unpaid_amount = $conn->query("SELECT IFNULL(SUM(amc_amount),0) as total FROM customers WHERE MONTH(expiry_date) = $m AND status='unpaid'")->fetch_assoc()['total'];
        $month_paid_amount[] = $paid_amount;
        $month_unpaid_amount[] = $unpaid_amount;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
/* Your original styles are intact */
body { margin:0; font-family:'Poppins', sans-serif; background:#f4f6f9; }
.wrapper { display:flex; min-height:100vh; transition:0.3s; }
.sidebar { width:260px; background: linear-gradient(180deg,#0f2027,#203a43,#2c5364); color:white; padding:25px 15px; flex-shrink:0; height:100vh; overflow-y:auto; border-right:1px solid rgba(255,255,255,0.1); position:relative; transition:0.3s; box-shadow:5px 0 25px rgba(0,0,0,0.25); border-radius:0 25px 25px 0; }
.sidebar img.logo { width:100%; max-width:110px; margin-bottom:25px; border-radius:12px; border:3px solid white; }
.sidebar h4 { margin-bottom:25px; font-size:22px; font-weight:700; letter-spacing:1px; color:#f8f9fa; }
.sidebar a { display:flex; align-items:center; gap:12px; color:white; margin:10px 0; text-decoration:none; padding:12px 15px; border-radius:10px; font-weight:500; transition:0.3s; position:relative; }
.sidebar a i { font-size:20px; transition:0.3s; }
.sidebar a:hover { background: rgba(255,255,255,0.15); transform:translateX(6px); box-shadow:0 6px 15px rgba(0,0,0,0.3); }
.sidebar a:hover i { transform:scale(1.2); color:#ffdd57; }
.sidebar a span.tooltip { position:absolute; left:105%; top:50%; transform:translateY(-50%); background:#1d3557; color:white; padding:5px 10px; border-radius:6px; font-size:12px; white-space:nowrap; opacity:0; pointer-events:none; transition:0.3s; }
.sidebar a:hover span.tooltip { opacity:1; }
.sidebar .close-btn { display:none; font-size:28px; color:white; position:absolute; top:15px; right:15px; cursor:pointer; }
.content { flex:1; padding:25px; overflow-y:auto; }
.top-navbar { display:flex; justify-content:space-between; align-items:center; background:#fff; padding:12px 20px; border-radius:12px; margin-bottom:25px; box-shadow:0 6px 20px rgba(0,0,0,0.12);}
.notification { position:relative; cursor:pointer; margin-right:15px;}
.notification i { font-size:24px; color:#333; transition:0.3s; }
.notification i:hover { color:#ff4757; }
.notification .badge { position:absolute; top:-5px; right:-10px; background:#ff4757; color:white; border-radius:50%; padding:4px 8px; font-size:12px; font-weight:600; }
.stats-card { border-radius:20px; box-shadow:0 12px 28px rgba(0,0,0,0.18); padding:25px; color:white; display:flex; justify-content:space-between; align-items:center; transition:0.3s; }
.stats-card i { font-size:48px; opacity:0.3; }
.stats-card:hover { transform:translateY(-10px); box-shadow:0 16px 35px rgba(0,0,0,0.25); }
.stats-text h2 { font-size:36px; margin:0; }
.stats-text h5 { font-weight:500; opacity:0.8; }
.chart-container { display:flex; gap:20px; flex-wrap:wrap; }
.chart-card { flex:1 1 48%; background:#fff; padding:15px; border-radius:12px; box-shadow:0 8px 20px rgba(0,0,0,0.12); }
canvas { width:100% !important; height:300px !important; }
.amc-filter-btns { margin-bottom:10px; }
.amc-filter-btns .btn { margin-right:5px; }
.dropdown-menu .dropdown-item { white-space: normal; word-wrap: break-word; max-width: 300px; border-radius:8px; margin-bottom:5px; padding:10px 15px; transition:0.3s; }
.dropdown-menu .dropdown-item:hover { background:#f1f3f5; }
.dropdown-item button { border:none; background:none; color:#ff4757; float:right; font-size:18px; cursor:pointer; }
@media(max-width:768px){.sidebar{position:fixed;top:0;left:0;height:100%;transform:translateX(-100%);z-index:1050;}.sidebar.active{transform:translateX(0);}.sidebar .close-btn{display:block;}.content{margin-left:0;padding:15px;}}
.sidebar .dropdown-menu { background: linear-gradient(180deg,#0f2027,#203a43,#2c5364); border:none; padding:0; margin:0; }
.sidebar .dropdown-menu a { color:white; padding:10px 25px; display:block; }
.sidebar .dropdown-menu a:hover { background: rgba(255,255,255,0.1); color:#ffdd57; }
</style>
</head>
<body>

<div class="wrapper">
    <div class="sidebar" id="sidebar">
        <span class="close-btn" onclick="toggleSidebar()">&times;</span>
        <img src="ITIAN.png" alt="Logo" class="logo">
        <h4>Menu</h4>

        <?php if($role==='manager'): ?>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard <span class="tooltip">Dashboard</span></a>
            <a href="form.php"><i class="bi bi-person-plus"></i> Add Employee <span class="tooltip">Add Employee</span></a>
            <a href="members.php"><i class="bi bi-people"></i> View Employee <span class="tooltip">View Employee</span></a>
            <a href="add_user.php"><i class="bi bi-person-plus"></i> Add Users <span class="tooltip">Add Users</span></a>
            <a href="view_users.php"><i class="bi bi-people"></i> View Users <span class="tooltip">View Users</span></a>
            <a href="task_form.php"><i class="bi bi-plus-square"></i> Add Task <span class="tooltip">Add Task</span></a>
            <a href="tasks_master.php"><i class="bi bi-kanban"></i> View Tasks <span class="tooltip">View Tasks</span></a>
            <a href="add_ticket.php"><i class="bi bi-ticket-perforated"></i> Add Ticket <span class="tooltip">Add Ticket</span></a>
            <a href="view_tickets.php"><i class="bi bi-card-checklist"></i> View Tickets <span class="tooltip">View Tickets</span></a>
            <a href="customers.php"><i class="bi bi-building"></i> Customers <span class="tooltip">Customers</span></a>
            <a href="referrals.php"><i class="bi bi-person-badge"></i> Referrals <span class="tooltip">Referrals</span></a>

            <!-- ✅ Task Reports Dropdown -->
            <div class="dropdown">
                <a class="d-flex justify-content-between align-items-center" href="#" data-bs-toggle="dropdown">
                    <span><i class="bi bi-clipboard-data"></i> Task Reports</span>
                    <i class="bi bi-caret-down-fill"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="report.php"> General Report</a></li>
                    <li><a class="dropdown-item" href="employee_report.php">Employee Report</a></li>
                    <li><a class="dropdown-item" href="tasks_master.php">Employee List</a></li>
                    <li><a class="dropdown-item" href="project_report.php">Project List</a></li>
                </ul>
            </div>

            <!-- ✅ AMC Dropdown -->
            <div class="dropdown">
                <a class="d-flex justify-content-between align-items-center" href="#" data-bs-toggle="dropdown">
                    <span><i class="bi bi-building"></i> AMC</span>
                    <i class="bi bi-caret-down-fill"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="customer_report.php">Customer Report</a></li>
                    <li><a class="dropdown-item" href="amc_report.php">AMC Report</a></li>
                    <li><a class="dropdown-item" href="referral_amc_report.php">Referral AMC</a></li>
                </ul>
            </div>
            <li><a href="company_form.php">🏢 Company Info</a></li>

        <?php else: ?>
            <?php if(!empty($_SESSION['can_add_task'])): ?>
                <a href="task_form.php"><i class="bi bi-plus-square"></i> Add Task <span class="tooltip">Add Task</span></a>
            <?php endif; ?>
            <?php if(!empty($_SESSION['can_view_task'])): ?>
                <a href="tasks_master.php"><i class="bi bi-kanban"></i> View Tasks <span class="tooltip">View Tasks</span></a>
            <?php endif; ?>
            <?php if(!empty($_SESSION['can_add_member'])): ?>
                <a href="form.php"><i class="bi bi-person-plus"></i> Add Member <span class="tooltip">Add Member</span></a>
            <?php endif; ?>
            <?php if(!empty($_SESSION['can_view_member'])): ?>
                <a href="members.php"><i class="bi bi-people"></i> View Members <span class="tooltip">View Members</span></a>
            <?php endif; ?>
            <?php if(!empty($_SESSION['can_add_ticket'])): ?>
                <a href="add_ticket.php"><i class="bi bi-ticket-perforated"></i> Add Ticket <span class="tooltip">Add Ticket</span></a>
            <?php endif; ?>
            <?php if(!empty($_SESSION['can_view_ticket'])): ?>
                <a href="view_tickets.php"><i class="bi bi-card-checklist"></i> View Tickets <span class="tooltip">View Tickets</span></a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="content">
        <div class="top-navbar">
            <button class="btn btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>

            <?php if($role==='manager'): ?>
            <div class="notification dropdown">
                <i class="bi bi-bell" data-bs-toggle="dropdown"></i>
                <?php if(!empty($alerts)): ?><span class="badge" id="notifCount"><?= count($alerts) ?></span><?php endif; ?>
                <ul class="dropdown-menu dropdown-menu-end" style="max-height:300px;overflow-y:auto;">
                    <?php if(!empty($alerts)): foreach($alerts as $alert): ?>
                        <li class="dropdown-item" id="alert-<?= $alert['id'] ?>">
                            <span><?= $alert['msg'] ?></span>
                            <button onclick="dismissAlert('alert-<?= $alert['id'] ?>')">&times;</button>
                        </li>
                    <?php endforeach; else: ?>
                        <li class="dropdown-item">No notifications</li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <?= ucfirst($_SESSION['username']) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>

<?php if($role==='manager'): ?>
<div class="row g-4 mt-3">
    <div class="col-md-3 col-6">
        <div class="stats-card bg-primary"><i class="bi bi-people"></i><div class="stats-text"><h5> Employees</h5><h2><?= $total_employees ?></h2></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stats-card bg-success"><i class="bi bi-kanban"></i><div class="stats-text"><h5>Total Tasks</h5><h2><?= $total_tasks ?></h2></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stats-card bg-info"><i class="bi bi-ticket-perforated"></i><div class="stats-text"><h5>Total Tickets</h5><h2><?= $total_tickets ?></h2></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stats-card bg-warning text-dark"><i class="bi bi-building"></i><div class="stats-text"><h5>Customers</h5><h2><?= $total_customers ?></h2></div></div>
    </div>
</div>

<div class="chart-container mt-4">
    <div class="chart-card">
        <h5>Task Status Overview</h5>
        <canvas id="taskChart"></canvas>
    </div>
    <div class="chart-card">
        <h5>Customer AMC Payments (Amount Month-wise)</h5>
        <div class="amc-filter-btns">
            <button class="btn btn-success btn-sm" onclick="filterAMC('paid')">Paid</button>
            <button class="btn btn-danger btn-sm" onclick="filterAMC('unpaid')">Unpaid</button>
            <button class="btn btn-secondary btn-sm" onclick="filterAMC('all')">All</button>
        </div>
        <canvas id="customerChart"></canvas>
    </div>
</div>
<?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if($role==='manager'): ?>
new Chart(document.getElementById('taskChart').getContext('2d'), {
    type:'bar',
    data:{labels:['Complete','Incomplete'],datasets:[{label:'Tasks',data:[<?= $completed ?>,<?= $incomplete ?>],backgroundColor:['#28a745','#dc3545']}]},
    options:{indexAxis:'y',plugins:{legend:{display:false}},responsive:true,scales:{x:{beginAtZero:true},y:{beginAtZero:true}}}
});

const customerChartCtx = document.getElementById('customerChart').getContext('2d');
const customerChart = new Chart(customerChartCtx,{
    type:'bar',
    data:{
        labels:<?= json_encode($month_labels) ?>,
        datasets:[
            {label:'Paid Amount',data:<?= json_encode($month_paid_amount) ?>,backgroundColor:'#28a745'},
            {label:'Unpaid Amount',data:<?= json_encode($month_unpaid_amount) ?>,backgroundColor:'#dc3545'}
        ]
    },
    options:{
        responsive:true,
        plugins:{legend:{position:'top'}},
        scales:{y:{beginAtZero:true,title:{display:true,text:'Amount (₹)'}},x:{title:{display:true,text:'Month'}}}
    }
});

function filterAMC(type){
    if(type === 'paid'){ customerChart.data.datasets[0].hidden=false; customerChart.data.datasets[1].hidden=true; }
    else if(type==='unpaid'){ customerChart.data.datasets[0].hidden=true; customerChart.data.datasets[1].hidden=false; }
    else{ customerChart.data.datasets[0].hidden=false; customerChart.data.datasets[1].hidden=false; }
    customerChart.update();
}

function dismissAlert(id){
    var el=document.getElementById(id); if(el) el.remove();
    var badge=document.getElementById('notifCount'); if(badge){var count=parseInt(badge.innerText)-1;if(count>0){badge.innerText=count;}else{badge.remove();}}
}
<?php endif; ?>

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('active');}
</script>
</body>
</html>
