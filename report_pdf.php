<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

require_once('tcpdf/tcpdf.php');

$start_date = $_GET['start_date'] ?? date("Y-m-d");
$end_date   = $_GET['end_date'] ?? date("Y-m-d");
$developer  = $_GET['developer'] ?? "";

// ------------------- Queries -------------------
$members_sql = "
    SELECT id, CONCAT(first_name,' ',last_name) AS name, mobile, gender, created_at
    FROM developers
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY created_at DESC
";
$members = $conn->query($members_sql);

$tasks_sql = "
    SELECT t.id, t.project_name, t.project_task, t.remark, t.start_date, t.end_date,
           CONCAT(d.first_name, ' ', d.last_name) AS developer, t.created_at
    FROM tasks t
    LEFT JOIN developers d ON t.developer_id = d.id
    WHERE DATE(t.created_at) BETWEEN '$start_date' AND '$end_date'
";
if ($developer !== "") {
    $tasks_sql .= " AND CONCAT(d.first_name, ' ', d.last_name) LIKE '%$developer%'";
}
$tasks_sql .= " ORDER BY t.created_at DESC";
$tasks = $conn->query($tasks_sql);

$tickets_sql = "
    SELECT id, title, description, created_at, status
    FROM tickets
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY created_at DESC
";
$tickets = $conn->query($tickets_sql);

// ------------------- Create PDF -------------------
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('My Project');
$pdf->SetAuthor('My Project');
$pdf->SetTitle('Daily Report');
$pdf->SetMargins(15, 20, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->setHeaderFont(['helvetica','',12]);
$pdf->setFooterFont(['helvetica','',10]);
$pdf->setPrintHeader(true);
$pdf->setPrintFooter(true);
$pdf->AddPage();

// Title
$pdf->SetFont('helvetica','B',16);
$pdf->Cell(0,10,"Daily Report",0,1,'C');
$pdf->Ln(2);
$pdf->SetFont('helvetica','',12);
// The image shows '?' in the period, but '->' is standard and clearer
$pdf->Cell(0,8,"Period: $start_date → $end_date" . ($developer ? " | Developer: $developer" : ""),0,1,'C');
$pdf->Ln(5);

// Colors
$BLUE = [50,50,150]; 
$GREEN = [50,150,50]; 
$RED = [150,50,50]; 
$LIGHT_GRAY = [245,245,245];

// ------------------- Members Table -------------------
$pdf->SetFont('helvetica','B',13);
$pdf->SetFillColor(...$BLUE);
$pdf->SetTextColor(255,255,255);
// Total: 155mm
$COL_W_M = [15, 50, 30, 20, 40]; 
$pdf->Cell(array_sum($COL_W_M),8,"Members Added",1,1,'L',1);

$pdf->SetFont('helvetica','B',11);
$headers = ['ID','Name','Mobile','Gender','Created At'];
foreach($COL_W_M as $i=>$w) $pdf->Cell($w,7,$headers[$i],1,0,'C',1);
$pdf->Ln();

$pdf->SetFont('helvetica','',11);
$pdf->SetTextColor(0,0,0);
$pdf->SetFillColor(...$LIGHT_GRAY);
$fill=0;
if($members && $members->num_rows>0){
    while($m=$members->fetch_assoc()){
        $fill = !$fill;
        // Set fill color to white or light gray based on $fill
        $pdf->SetFillColor($fill ? $LIGHT_GRAY[0] : 255, $fill ? $LIGHT_GRAY[1] : 255, $fill ? $LIGHT_GRAY[2] : 255);
        
        // Use a minimum height of 8mm for better spacing
        $row_h = 8;
        $pdf->Cell($COL_W_M[0],$row_h,$m['id'],1,0,'C',true);
        $pdf->Cell($COL_W_M[1],$row_h,$m['name'],1,0,'C',true);
        $pdf->Cell($COL_W_M[2],$row_h,$m['mobile'],1,0,'C',true);
        $pdf->Cell($COL_W_M[3],$row_h,$m['gender'],1,0,'C',true);
        $pdf->Cell($COL_W_M[4],$row_h,$m['created_at'],1,1,'C',true);
    }
}else{
    $pdf->Cell(array_sum($COL_W_M),7,"No members found",1,1,'C',1);
}
$pdf->Ln(5);

// ------------------- Tasks Table -------------------
$pdf->SetFont('helvetica','B',13);
$pdf->SetFillColor(...$GREEN);
$pdf->SetTextColor(255,255,255);
// Widths optimized for max text display. Total: 180mm
$COL_W_T = [10,40,60,25,20,15,10]; // ID(10), Project(40), Task(60), Developer(25), Start(20), End(15), Remark(10)
$pdf->Cell(array_sum($COL_W_T),8,"Tasks Added",1,1,'L',1);

$pdf->SetFont('helvetica','B',11);
$headers = ['ID','Project','Task','Developer','Start','End','Remark'];
foreach($COL_W_T as $i=>$w) $pdf->Cell($w,7,$headers[$i],1,0,'C',1);
$pdf->Ln();

$pdf->SetFont('helvetica','',11);
$pdf->SetTextColor(0,0,0);
$pdf->SetFillColor(...$LIGHT_GRAY); 
$fill=0;
if($tasks && $tasks->num_rows>0){
    while($t=$tasks->fetch_assoc()){
        $fill = !$fill;
        
        // 1. Calculate height based on wrapping cells (Project, Task, Remark) and set a MINIMUM of 10mm
        $h = max(
            10, // MINIMUM ROW HEIGHT INCREASED
            $pdf->getStringHeight($COL_W_T[1],$t['project_name'], false, true, '', 1)+2,
            $pdf->getStringHeight($COL_W_T[2],$t['project_task'], false, true, '', 1)+2,
            $pdf->getStringHeight($COL_W_T[6],$t['remark'], false, true, '', 1)+2
        );

        // Save starting position
        $start_x = $pdf->GetX();
        $start_y = $pdf->GetY();
        
        // Set fill color for the row
        $pdf->SetFillColor($fill ? $LIGHT_GRAY[0] : 255, $fill ? $LIGHT_GRAY[1] : 255, $fill ? $LIGHT_GRAY[2] : 255);

        // 2. Draw ID
        $pdf->Cell($COL_W_T[0],$h,$t['id'],1,0,'C',true);
        $current_x = $pdf->GetX();

        // 3. Draw Project (MultiCell)
        $pdf->MultiCell($COL_W_T[1], $h, $t['project_name'], 1, 'L', true, 0, '', '', true, 0, false, true, $h, 'M', true);
        $pdf->SetY($start_y); // Reset Y
        $pdf->SetX($current_x + $COL_W_T[1]); // Set X after Project

        // 4. Draw Task (MultiCell)
        $current_x = $pdf->GetX();
        $pdf->MultiCell($COL_W_T[2], $h, $t['project_task'], 1, 'L', true, 0, '', '', true, 0, false, true, $h, 'M', true);
        $pdf->SetY($start_y); // Reset Y
        $pdf->SetX($current_x + $COL_W_T[2]); // Set X after Task
        
        // 5. Draw Developer, Start, End (Simple Cells)
        $pdf->Cell($COL_W_T[3],$h,$t['developer'],1,0,'C',true);
        $pdf->Cell($COL_W_T[4],$h,$t['start_date'],1,0,'C',true);
        $pdf->Cell($COL_W_T[5],$h,$t['end_date'],1,0,'C',true);
        
        // 6. Draw final wrapping cell (Remark)
        $pdf->MultiCell($COL_W_T[6], $h, $t['remark'], 1, 'L', true, 1, '', '', true, 0, false, true, $h, 'M', true);
    }
}else{
    $pdf->Cell(array_sum($COL_W_T),7,"No tasks found",1,1,'C',1);
}
$pdf->Ln(5);

// ------------------- Tickets Table -------------------
$pdf->SetFont('helvetica','B',13);
$pdf->SetFillColor(...$RED);
$pdf->SetTextColor(255,255,255);
// Widths optimized for max text display. Total: 180mm
$COL_W_TK = [10,30,85,20,35]; // ID(10), Title(30), Description(85), Status(20), Created(35)
$pdf->Cell(array_sum($COL_W_TK),8,"Tickets Added",1,1,'L',1);

$pdf->SetFont('helvetica','B',11);
$headers = ['ID','Title','Description','Status','Created At'];
foreach($COL_W_TK as $i=>$w) $pdf->Cell($w,7,$headers[$i],1,0,'C',1);
$pdf->Ln();

$pdf->SetFont('helvetica','',11);
$pdf->SetTextColor(0,0,0);
$pdf->SetFillColor(...$LIGHT_GRAY);
$fill=0;
if($tickets && $tickets->num_rows>0){
    while($tk=$tickets->fetch_assoc()){
        $fill = !$fill;
        
        // 1. Calculate height based on wrapping cell (Description) and set a MINIMUM of 10mm
        $h = max(
            10, // MINIMUM ROW HEIGHT INCREASED
            $pdf->getStringHeight($COL_W_TK[2],$tk['description'], false, true, '', 1)+2
        );

        // Save starting position
        $start_x = $pdf->GetX();
        $start_y = $pdf->GetY();
        
        // Set fill color for the row
        $pdf->SetFillColor($fill ? $LIGHT_GRAY[0] : 255, $fill ? $LIGHT_GRAY[1] : 255, $fill ? $LIGHT_GRAY[2] : 255);

        // 2. Draw non-wrapping cells (ID, Title)
        $pdf->Cell($COL_W_TK[0],$h,$tk['id'],1,0,'C',true);
        $pdf->Cell($COL_W_TK[1],$h,$tk['title'],1,0,'C',true);
        
        // 3. Draw wrapping cell (Description).
        $current_x = $pdf->GetX();
        $pdf->MultiCell($COL_W_TK[2], $h, $tk['description'], 1, 'L', true, 0, '', '', true, 0, false, true, $h, 'M', true);
        
        // 4. Reset position to align subsequent cells correctly.
        $pdf->SetY($start_y);
        $pdf->SetX($current_x + $COL_W_TK[2]);

        // 5. Draw remaining cells (Status, Created At).
        $pdf->Cell($COL_W_TK[3],$h,$tk['status'],1,0,'C',true);
        $pdf->Cell($COL_W_TK[4],$h,$tk['created_at'],1,1,'C',true); // '1' moves to next line, ending the row.
    }
}else{
    $pdf->Cell(array_sum($COL_W_TK),7,"No tickets found",1,1,'C',1);
}

$pdf->Output('daily_report.pdf','I');