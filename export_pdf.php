<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once('tcpdf/tcpdf.php');
include 'db.php';

// Fetch from developers table instead of members
$result = $conn->query("SELECT * FROM developers ORDER BY id DESC");

// create new PDF
$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);

$html = '<h2>Employee List</h2>
<table border="1" cellpadding="4">
<thead>
<tr>
<th>ID</th><th>First Name</th><th>Last Name</th><th>Mobile</th><th>Gender</th><th>Qualification</th>
</tr>
</thead>
<tbody>';

while($row = $result->fetch_assoc()){
    $html .= "<tr>
    <td>{$row['id']}</td>
    <td>{$row['first_name']}</td>
    <td>{$row['last_name']}</td>
    <td>{$row['mobile']}</td>
    <td>{$row['gender']}</td>
    <td>{$row['qualification']}</td>
    </tr>";
}

$html .= '</tbody></table>';

// Write HTML to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Output PDF in browser
$pdf->Output('employees.pdf', 'I');
?>
