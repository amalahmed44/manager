<?php
session_start();


require_once '../db.php';

// Include header and sidebar
include 'header.php';
include 'sidebar.php';


// 2. Update status via modal form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
    $stmt->bind_param("si", $status, $appointment_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "Appointment status updated.";
    header("Location: appointments.php");
    exit();
}

// === Filters ===
$where = "1=1";
$params = [];
$param_types = "";

if (!empty($_GET['customer_id'])) {
    $where .= " AND a.customer_id = ?";
    $params[] = $_GET['customer_id'];
    $param_types .= "i";
}
if (!empty($_GET['employee_id'])) {
    $where .= " AND a.employee_id = ?";
    $params[] = $_GET['employee_id'];
    $param_types .= "i";
}
if (!empty($_GET['status'])) {
    $where .= " AND a.status = ?";
    $params[] = $_GET['status'];
    $param_types .= "s";
}
if (!empty($_GET['start_date'])) {
    $where .= " AND a.appointment_date >= ?";
    $params[] = $_GET['start_date'];
    $param_types .= "s";
}
if (!empty($_GET['end_date'])) {
    $where .= " AND a.appointment_date <= ?";
    $params[] = $_GET['end_date'];
    $param_types .= "s";
}

// Fetch appointments with customer, employee and services
$sql = "SELECT 
            a.appointment_id,
            CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
            CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
            a.appointment_date,
            a.start_time,
            a.end_time,
            a.total_price,
            a.status,
            GROUP_CONCAT(s.name SEPARATOR ', ') AS service_names
        FROM appointments a
        JOIN customers c ON a.customer_id = c.customer_id
        JOIN employees e ON a.employee_id = e.employee_id
        LEFT JOIN appointment_services aps ON a.appointment_id = aps.appointment_id
        LEFT JOIN services s ON aps.service_id = s.service_id
        WHERE $where
        GROUP BY a.appointment_id
        ORDER BY a.appointment_date DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch customers, employees, services for selects
$customers = $conn->query("SELECT customer_id, first_name, last_name FROM customers ORDER BY first_name");
$employees = $conn->query("SELECT employee_id, first_name, last_name FROM employees ORDER BY first_name");
$services = $conn->query("SELECT service_id, name, price FROM services ORDER BY name");


?>

<style>
    /* Fix layout so content doesn't go under sidebar/header */
    .content {
        padding: 20px;
        margin-left: 260px; /* Assuming sidebar width ~260px */
        margin-top: 70px; /* header height */
        color: #F5F5F5;
        font-family: 'Roboto', sans-serif;
        min-height: calc(100vh - 70px);
        background-color: #1C1C1C;
        transition: background-color 0.3s ease;
    }

    /* Buttons & inputs */
    button, select, input[type="date"], input[type="time"], input[type="number"] {
        background: #333;
        color: #F5F5F5;
        border: 1px solid #C8A165;
        border-radius: 5px;
        padding: 8px 12px;
        font-size: 14px;
        transition: background-color 0.3s, box-shadow 0.3s;
        cursor: pointer;
        font-family: 'Roboto', sans-serif;
    }
    button:hover, select:hover, input:hover {
        background: #7B2C3B;
        box-shadow: 0 0 8px #C8A165;
    }

    /* Table style */
    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 40px;
        color: #F5F5F5;
    }
    th, td {
        border: 1px solid #C8A165;
        padding: 10px;
        text-align: left;
    }
    th {
        background-color: #7B2C3B;
        font-weight: 600;
    }
    tr:nth-child(even) {
        background-color: #2B2B2B;
        transition: background-color 0.3s;
    }
    tr:hover {
        background-color: #4A1F2F;
        transition: background-color 0.3s;
    }

    /* Form container */
    form#add-appointment-form {
        background-color: #222;
        border: 1px solid #C8A165;
        border-radius: 8px;
        max-width: 650px;
        padding: 20px;
        margin-bottom: 60px;
    }

    /* Labels */
    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #C8A165;
        font-size: 15px;
    }

    /* Multiple select height */
    select[multiple] {
        height: 130px;
    }

    /* Filter form */
    form#filter-form {
        margin-bottom: 20px;
    }
    form#filter-form label {
        margin-right: 15px;
        font-weight: normal;
        color: #F5F5F5;
    }

    /* Success and error messages */
    .message {
        padding: 10px 20px;
        margin-bottom: 20px;
        border-radius: 6px;
        font-weight: 600;
        max-width: 650px;
    }
    .success {
        background-color: #3a703a;
        color: #d4f5d4;
    }
    .error {
        background-color: #9c3a3a;
        color: #f5d4d4;
    }

    /* Modal styles */
    .modal {
        display: none; 
        position: fixed; 
        z-index: 9999; 
        left: 0; top: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.75);
        backdrop-filter: blur(3px);
        animation: fadeIn 0.3s ease forwards;
    }
    .modal-content {
        background: #222;
        margin: 100px auto;
        padding: 20px;
        border-radius: 8px;
        width: 320px;
        color: #F5F5F5;
        box-shadow: 0 0 10px #C8A165;
        position: relative;
        animation: slideDown 0.4s ease forwards;
    }
    .modal-close {
        position: absolute;
        right: 15px;
        top: 15px;
        cursor: pointer;
        font-size: 20px;
        color: #C8A165;
    }
    .modal h2 {
        margin-top: 0;
        margin-bottom: 20px;
        font-weight: 700;
        color: #C8A165;
        text-align: center;
    }
    .modal button {
        width: 100%;
        font-weight: 700;
    }

    @keyframes fadeIn {
        from {opacity: 0;}
        to {opacity: 1;}
    }
    @keyframes slideDown {
        from {transform: translateY(-20px); opacity: 0;}
        to {transform: translateY(0); opacity: 1;}
    }
</style>

<div class="content">

    <h1>Manage Appointments</h1>

    <!-- Show messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="message success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="message error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <!-- Filter form -->
    <form id="filter-form" method="GET" action="appointments.php">
        <label>Customer:
            <select name="customer_id">
                <option value="">All</option>
                <?php while ($c = $customers->fetch_assoc()): ?>
                    <option value="<?= $c['customer_id'] ?>" <?= (isset($_GET['customer_id']) && $_GET['customer_id'] == $c['customer_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>

        <label>Employee:
            <select name="employee_id">
                <option value="">All</option>
                <?php
                // Reset employees pointer
                $employees->data_seek(0);
                while ($e = $employees->fetch_assoc()): ?>
                    <option value="<?= $e['employee_id'] ?>" <?= (isset($_GET['employee_id']) && $_GET['employee_id'] == $e['employee_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['first_name'] . ' ' . $e['last_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>

        <label>Status:
            <select name="status">
                <option value="">All</option>
                <?php 
                $statuses = ['pending', 'confirmed', 'cancelled'];
                foreach ($statuses as $status):
                    $sel = (isset($_GET['status']) && $_GET['status'] === $status) ? 'selected' : '';
                ?>
                    <option value="<?= $status ?>" <?= $sel ?>><?= ucfirst($status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>From:
            <input type="date" name="start_date" value="<?= $_GET['start_date'] ?? '' ?>">
        </label>
        <label>To:
            <input type="date" name="end_date" value="<?= $_GET['end_date'] ?? '' ?>">
        </label>

        <button type="submit">Filter</button>
        <a href="appointments.php" style="margin-left:10px; color:#C8A165; font-weight:700;">Clear</a>
        <button id="downloadPDF" style="margin-bottom: 20px; background:#7B2C3B; color:white; padding:8px 14px; border:none; border-radius:5px; cursor:pointer;">
    Download PDF
</button>
    </form>

    <!-- Appointments Table -->
 <!-- Appointments Table -->
<table id="appointmentsTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Services</th>
            <th>Employee</th>
            <th>Date</th>
            <th>Start</th>
            <th>End</th>
            <th>Total Price</th>
            <th>Status</th>
             <th>Edit</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['appointment_id'] ?></td>
                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                <td><?= htmlspecialchars($row['service_names']) ?></td>
                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                <td><?= $row['appointment_date'] ?></td>
                <td><?= $row['start_time'] ?></td>
                <td><?= $row['end_time'] ?></td>
                <td>$<?= number_format($row['total_price'], 2) ?></td>
                <td><?= ucfirst($row['status']) ?></td>
                <td>
          <!-- restored edit button -->
          <button class="btn-edit-status"
                  data-id="<?= $row['appointment_id'] ?>"
                  data-status="<?= $row['status'] ?>">
            Edit
          </button>
        </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>



</div>

<!-- Edit Status Modal -->
<!-- Edit Status Modal -->
<div id="editStatusModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" style="display:none;">
  <div class="modal-content">
    <span class="modal-close" aria-label="Close">&times;</span>
    <h2 id="modalTitle">Edit Appointment Status</h2>
    <form id="edit-status-form" method="POST" action="appointments.php">
      <input type="hidden" name="appointment_id" id="modal_appointment_id">
      <label for="modal_status">Status:</label>
      <select name="status" id="modal_status" required>
        <option value="pending">Pending</option>
        <option value="confirmed">Confirmed</option>
        
        <option value="cancelled">Cancelled</option>
      </select>
      <button type="submit" name="update_status">Update Status</button>
    </form>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>

<script>
    document.getElementById('downloadPDF').addEventListener('click', () => {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF("landscape"); // landscape for wide tables

        // Title
        doc.setFont("helvetica", "bold");
        doc.setFontSize(18);
        doc.text("Appointments List", 14, 20);

        // Table export
        doc.autoTable({
            html: "#appointmentsTable",
            startY: 30,
            theme: "grid",
            styles: { 
                font: "helvetica",
                fontSize: 9,
                textColor: "#1C1C1C",
            },
            headStyles: {
                fillColor: "#7B2C3B",
                textColor: "#F5F5F5",
                fontStyle: "bold",
            },
            alternateRowStyles: {
                fillColor: "#F5F5F5",
                textColor: "#1C1C1C",
            }
        });

        doc.save("appointments.pdf");
    });
</script>
<script>
    // Modal open/close logic
    const modal = document.getElementById('editStatusModal');
    const modalClose = modal.querySelector('.modal-close');
    const editButtons = document.querySelectorAll('.btn-edit-status');
    const modalStatusSelect = document.getElementById('modal_status');
    const modalAppointmentId = document.getElementById('modal_appointment_id');

    editButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            modal.style.display = 'block';
            modalAppointmentId.value = btn.getAttribute('data-id');
            modalStatusSelect.value = btn.getAttribute('data-status');
        });
    });

    modalClose.addEventListener('click', () => {
        modal.style.display = 'none';
    });

    window.onclick = function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    };

    // Calculate total price on service selection
    const serviceSelect = document.getElementById('service_ids');
    const totalPriceInput = document.getElementById('total_price');

    function calculateTotalPrice() {
        let total = 0;
        [...serviceSelect.options].forEach(option => {
            if (option.selected) {
                total += parseFloat(option.dataset.price);
            }
        });
        totalPriceInput.value = total.toFixed(2);
    }

    serviceSelect.addEventListener('change', calculateTotalPrice);

    // Validate appointment before submit
    function validateAppointment() {
        const startTime = document.getElementById('start_time').value;
        const endTime = document.getElementById('end_time').value;
        if (startTime >= endTime) {
            alert("End time must be after start time.");
            return false;
        }
        if (serviceSelect.selectedOptions.length === 0) {
            alert("Please select at least one service.");
            return false;
        }
        return true;
    }
</script>
