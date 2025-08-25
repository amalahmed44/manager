<?php
include '../db.php';
include 'header.php';
include 'sidebar.php';
?>

<style>
/* Same styles as before */
.main-content {
    margin-left: 250px;
    padding-top: 60px;
    padding: 20px;
    background-color: #1C1C1C;
    min-height: 100vh;
    color: #F5F5F5;
    font-family: 'Roboto', sans-serif;
}
.main-content h1 {
    font-family: 'Playfair Display', serif;
    color: white;
    margin-bottom: 20px;
}
form { margin-bottom: 20px; }
input[type=date] {
    background: #1C1C1C;
    border: 1px solid #C8A165;
    padding: 8px;
    color: #F5F5F5;
    border-radius: 5px;
    margin-right: 10px;
}
button {
    background: #7B2C3B;
    border: none;
    color: #F5F5F5;
    padding: 10px 20px;
    border-radius: 5px;
    font-family: 'Montserrat', sans-serif;
    text-transform: uppercase;
    font-weight: bold;
    cursor: pointer;
}
button:hover {
    background: #C8A165;
    color: #1C1C1C;
    box-shadow: 0 0 8px #C8A165;
}
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid white; padding: 10px; text-align: left; }
th { background-color: #7B2C3B; }
tr:hover { background-color: #4B6F9E; cursor: default; }
.total { margin-top: 15px; font-size: 1.2rem; font-weight: bold; color: white; }
.summary { margin-top: 20px; padding: 15px; background: #2C2C2C; border-radius: 8px; }
.summary h2 { margin-bottom: 10px; color: #C8A165; }
.summary p { margin: 5px 0; }
</style>

<div class="main-content">
<?php
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if ($start_date && !validateDate($start_date)) $start_date = '';
if ($end_date && !validateDate($end_date)) $end_date = '';

$where = "a.status = 'confirmed'";
$params = [];
$types = "";

if ($start_date) {
    $where .= " AND a.appointment_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}
if ($end_date) {
    $where .= " AND a.appointment_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}

$sql = "
SELECT 
    a.appointment_id,
    a.appointment_date,
    a.start_time,
    a.end_time,
    a.total_price,
    c.first_name AS customer_first,
    c.last_name AS customer_last,
    e.first_name AS employee_first,
    e.last_name AS employee_last
FROM appointments a
JOIN customers c ON a.customer_id = c.customer_id
JOIN employees e ON a.employee_id = e.employee_id
WHERE $where
ORDER BY a.appointment_date DESC, a.start_time DESC
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}
if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$total_income = 0;
$total_customers = [];
$data = [];

while ($row = $result->fetch_assoc()) {
    $total_income += (float)$row['total_price'];
    $total_customers[$row['customer_first'] . ' ' . $row['customer_last']] = true;
    $data[] = $row;
}

// Compute stats
$total_customers_served = count($total_customers);

// Most requested service
$service_sql = "
SELECT s.name, COUNT(*) as count
FROM appointment_services aps
JOIN services s ON aps.service_id = s.service_id
JOIN appointments a ON aps.appointment_id = a.appointment_id
WHERE $where
GROUP BY s.service_id
ORDER BY count DESC
LIMIT 1
";
$service_stmt = $conn->prepare($service_sql);
if (count($params) > 0) {
    $service_stmt->bind_param($types, ...$params);
}
$service_stmt->execute();
$service_result = $service_stmt->get_result();
$most_requested_service = $service_result->num_rows > 0 ? $service_result->fetch_assoc()['name'] : "N/A";

// JSON export option
if (isset($_GET['export']) && $_GET['export'] === 'json') {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename=\"sales_report.json\"');
    echo json_encode([
        'total_income' => number_format($total_income, 2),
        'total_customers_served' => $total_customers_served,
        'most_requested_service' => $most_requested_service,
        'sales' => $data
    ], JSON_PRETTY_PRINT);
    exit;
}
?>

<h1>Sales Report</h1>

<form method="GET" action="">
    <label for="start_date">Start Date:</label>
    <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" />

    <label for="end_date">End Date:</label>
    <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" />

    <button type="submit">Filter</button>
</form>

<div class="summary">
    <h2>Summary</h2>
    <p><strong>Total Customers Served:</strong> <?= $total_customers_served ?></p>
    <p><strong>Total Income:</strong> $<?= number_format($total_income, 2) ?></p>
    <p><strong>Most Requested Service:</strong> <?= htmlspecialchars($most_requested_service) ?></p>
</div>

<div style="margin-top: 15px;">
    <button id="downloadPDF" style="background:#C8A165; color:#1C1C1C; border:none; padding:10px 20px; border-radius:5px; font-weight:bold; cursor:pointer; margin-left:10px;">
        Export PDF
    </button>
</div>

<table id="salesTable">
    <thead>
        <tr>
            <th>Appointment ID</th>
            <th>Date</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Total Price</th>
            <th>Customer</th>
            <th>Employee</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($data) === 0): ?>
        <tr><td colspan="7" style="text-align:center;">No records found.</td></tr>
    <?php else: ?>
        <?php foreach ($data as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['appointment_id']) ?></td>
            <td><?= htmlspecialchars($row['appointment_date']) ?></td>
            <td><?= htmlspecialchars($row['start_time']) ?></td>
            <td><?= htmlspecialchars($row['end_time']) ?></td>
            <td>$<?= number_format($row['total_price'], 2) ?></td>
            <td><?= htmlspecialchars($row['customer_first'] . ' ' . $row['customer_last']) ?></td>
            <td><?= htmlspecialchars($row['employee_first'] . ' ' . $row['employee_last']) ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>

<!-- jsPDF & AutoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>

<script>
document.getElementById('downloadPDF').addEventListener('click', () => {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Title
    doc.setFontSize(18);
    doc.setTextColor('#C8A165');
    doc.text('Sales Report', 14, 20);

    // Filter info
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    let filterText = '';
    if(startDate && endDate) {
        filterText = `From ${startDate} to ${endDate}`;
    } else if(startDate) {
        filterText = `From ${startDate}`;
    } else if(endDate) {
        filterText = `Up to ${endDate}`;
    }
    if(filterText) {
        doc.setFontSize(11);
        doc.setTextColor('#7B2C3B');
        doc.text(filterText, 14, 28);
    }

    // Summary block
    doc.setFontSize(12);
    doc.setTextColor('#1C1C1C');
    let summaryY = filterText ? 36 : 28;
    doc.text("Total Customers Served: <?= $total_customers_served ?>", 14, summaryY);
    doc.text("Total Income: $<?= number_format($total_income, 2) ?>", 14, summaryY + 6);
    doc.text("Most Requested Service: <?= htmlspecialchars($most_requested_service) ?>", 14, summaryY + 12);

    // Table
    doc.autoTable({
        startY: summaryY + 20,
        theme: 'grid',
        styles: { fontSize: 9, textColor: '#1C1C1C', cellPadding: 3 },
        headStyles: { fillColor: '#7B2C3B', textColor: '#F5F5F5', fontStyle: 'bold' },
        alternateRowStyles: { fillColor: '#F5F5F5', textColor: '#1C1C1C' },
        html: '#salesTable',
    });

    doc.save('sales_report.pdf');
});
</script>
