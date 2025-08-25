<?php
require '../vendor/autoload.php'; // use dompdf
use Dompdf\Dompdf;

include("../db.php");

$result = $conn->query("SELECT id, first_name, last_name, email, phone, role, created_at FROM users");

$html = '
<h2>VO Barbershop - Users List</h2>
<table border="1" cellspacing="0" cellpadding="8">
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Role</th>
    <th>Created At</th>
</tr>';

while ($row = $result->fetch_assoc()) {
    $html .= "<tr>
        <td>{$row['id']}</td>
        <td>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>
        <td>{$row['email']}</td>
        <td>{$row['phone']}</td>
        <td>" . ucfirst($row['role']) . "</td>
        <td>{$row['created_at']}</td>
    </tr>";
}
$html .= '</table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("users_list.pdf", ["Attachment" => true]);
exit;
