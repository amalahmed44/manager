<?php
session_start();
require '../db.php'; // Your DB connection file
include("header.php");
include("sidebar.php");
// Handle Add Service
if (isset($_POST['add_service'])) {
    $name = trim($_POST['service_name']);
    $description = trim($_POST['service_description']);
    $price = floatval($_POST['service_price']);

    if ($name && $price > 0) {
        $stmt = $conn->prepare("INSERT INTO services (name, description, price, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('ssd', $name, $description, $price);
        if ($stmt->execute()) {
            $_SESSION['msg'] = "Service added successfully.";
        } else {
            $_SESSION['error'] = "Failed to add service.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Name and valid price are required.";
    }
    header("Location: services.php");
    exit;
}

// Handle Update Service
if (isset($_POST['update_service'])) {
    $id = intval($_POST['service_id']);
    $name = trim($_POST['service_name']);
    $description = trim($_POST['service_description']);
    $price = floatval($_POST['service_price']);

    if ($id && $name && $price > 0) {
        $stmt = $conn->prepare("UPDATE services SET name = ?, description = ?, price = ? WHERE service_id = ?");
        $stmt->bind_param('ssdi', $name, $description, $price, $id);
        if ($stmt->execute()) {
            $_SESSION['msg'] = "Service updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update service.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Invalid input for update.";
    }
    header("Location: services.php");
    exit;
}

// Handle Delete Service
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id) {
        $stmt = $conn->prepare("DELETE FROM services WHERE service_id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $_SESSION['msg'] = "Service deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete service.";
        }
        $stmt->close();
    }
    header("Location: services.php");
    exit;
}

// Search filter
$filter_name = '';
$where_clause = '';
$params = [];
$param_types = '';

if (!empty($_GET['name'])) {
    $filter_name = trim($_GET['name']);
    $where_clause = "WHERE name LIKE ?";
    $search_param = "%$filter_name%";
    $params[] = $search_param;
    $param_types .= 's';
}

// Fetch services
$sql = "SELECT * FROM services $where_clause ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if ($where_clause) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Service Management - Classic Gentleman</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Open+Sans&family=Playfair+Display&display=swap" rel="stylesheet" />
<style>
    :root {
        --color-primary: #1C1C1C;
        --color-secondary: #7B2C3B;
        --color-accent: #C8A165;
        --color-text-main: #F5F5F5;
        --color-text-light: #B0B0B0;
        --color-highlight: #4B6F9E;
    }
    /* Reset & base */
    * {
        box-sizing: border-box;
        margin: 0; padding: 0;
    }
    body {
        background: var(--color-primary);
        color: var(--color-text-main);
        font-family: 'Open Sans', sans-serif;
        min-height: 100vh;
        padding: 30px;
        -webkit-font-smoothing: antialiased;
    }
    h1 {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 2.8rem;
        margin-bottom: 24px;
        letter-spacing: 0.04em;
        text-align: center;
    }

    .container {
        max-width: 960px;
        margin: 0 auto;
        background: #222;
        padding: 24px 32px;
        border-radius: 12px;
        box-shadow: 0 0 30px rgba(200, 161, 101, 0.4);
        position: relative;
    }

    /* Message styles */
    .message {
        margin-bottom: 20px;
        padding: 12px 20px;
        border-radius: 12px;
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
        text-align: center;
    }
    .success {
        background: #4CAF50;
        color: #fff;
        box-shadow: 0 0 12px #4CAF50;
    }
    .error {
        background: #a83232;
        color: #fff;
        box-shadow: 0 0 12px #a83232;
    }

    /* Filter form */
    form.filters {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        justify-content: center;
    }
    form.filters input[type="text"] {
        flex: 1 1 300px;
        padding: 10px 14px;
        font-size: 1rem;
        border-radius: 10px;
        border: 1.8px solid var(--color-accent);
        background: transparent;
        color: var(--color-text-main);
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
        font-family: 'Open Sans', sans-serif;
    }
    form.filters input[type="text"]:focus {
        outline: none;
        border-color: var(--color-accent);
        box-shadow: 0 0 12px var(--color-accent);
    }
    form.filters button {
        background: var(--color-secondary);
        border: 2px solid var(--color-accent);
        color: var(--color-text-main);
        padding: 12px 20px;
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        border-radius: 24px;
        cursor: pointer;
        box-shadow: 0 6px 15px rgba(123, 44, 59, 0.8);
        transition: background-color 0.3s ease, box-shadow 0.3s ease, transform 0.1s ease;
        user-select: none;
    }
    form.filters button:hover {
        background: var(--color-accent);
        color: var(--color-primary);
        box-shadow: 0 0 20px var(--color-accent);
    }
    form.filters button:active {
        transform: scale(0.96);
    }

    /* Table */
    table {
        width: 100%;
        border-collapse: collapse;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 0 15px rgba(200, 161, 101, 0.4);
        background: var(--color-primary);
        font-family: 'Open Sans', sans-serif;
    }
    thead {
        background: var(--color-secondary);
    }
    thead th {
        padding: 16px;
        color: var(--color-text-main);
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
        letter-spacing: 0.06em;
        text-align: left;
        border-bottom: 2px solid var(--color-accent);
    }
    tbody tr {
        border-bottom: 1px solid var(--color-accent);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    tbody tr:hover {
        transform: perspective(1000px) rotateX(3deg) scale(1.02);
        box-shadow: 0 10px 25px rgba(200, 161, 101, 0.3);
        background: #2a2a2a;
    }
    tbody td {
        padding: 14px 16px;
        color: var(--color-text-light);
        font-size: 0.95rem;
    }

    tbody td.actions {
        display: flex;
        gap: 8px;
    }
    button.editBtn, a.deleteBtn {
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        border: none;
        padding: 8px 14px;
        border-radius: 20px;
        cursor: pointer;
        transition: background-color 0.3s ease, box-shadow 0.3s ease;
        user-select: none;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        letter-spacing: 0.05em;
    }
    button.editBtn {
        background: var(--color-secondary);
        color: var(--color-text-main);
        box-shadow: 0 6px 15px rgba(123, 44, 59, 0.8);
    }
    button.editBtn:hover {
        background: var(--color-accent);
        color: var(--color-primary);
        box-shadow: 0 0 20px var(--color-accent);
    }
    a.deleteBtn {
        background: #a83232;
        color: var(--color-text-main);
        border: 2px solid #a83232;
    }
    a.deleteBtn:hover {
        background: var(--color-accent);
        color: var(--color-primary);
        border-color: var(--color-accent);
        box-shadow: 0 0 20px var(--color-accent);
    }

    /* Modal BG */
    .modal-bg {
        position: fixed;
        inset: 0;
        background: rgba(28, 28, 28, 0.95);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 999;
        backdrop-filter: blur(3px);
    }

    /* Modal */
    .modal {
        background: var(--color-primary);
        padding: 32px 36px;
        border-radius: 16px;
        width: 100%;
        max-width: 480px;
        position: relative;
        box-shadow: 0 0 20px rgba(200, 161, 101, 0.6);
        font-family: 'Open Sans', sans-serif;
        color: var(--color-text-main);
        animation: slideInFromLeft 0.4s ease forwards;
    }

    /* Close Button */
    .close-btn {
        position: absolute;
        top: 14px;
        right: 18px;
        background: none;
        border: none;
        font-size: 2rem;
        color: var(--color-accent);
        cursor: pointer;
        user-select: none;
        transition: color 0.3s ease;
        font-family: 'Montserrat', sans-serif;
    }
    .close-btn:hover {
        color: var(--color-secondary);
    }

    .modal h2 {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 2rem;
        margin-bottom: 24px;
        text-align: center;
        letter-spacing: 0.04em;
    }

    /* Form Inputs */
    form#serviceForm label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        font-family: 'Montserrat', sans-serif;
        color: var(--color-text-light);
    }
    form#serviceForm input,
    form#serviceForm textarea {
        width: 100%;
        padding: 12px 14px;
        font-size: 1rem;
        border-radius: 10px;
        border: 1.8px solid var(--color-accent);
        background: transparent;
        color: var(--color-text-main);
        font-family: 'Open Sans', sans-serif;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
        resize: vertical;
    }
    form#serviceForm input:focus,
    form#serviceForm textarea:focus {
        outline: none;
        border-color: var(--color-accent);
        box-shadow: 0 0 12px var(--color-accent);
    }
    form#serviceForm textarea {
        min-height: 80px;
    }

    /* Submit Button */
    form#serviceForm button[type="submit"] {
        margin-top: 28px;
        width: 100%;
        padding: 14px;
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: 1.1rem;
        background: var(--color-secondary);
        border: 2px solid var(--color-accent);
        color: var(--color-text-main);
        border-radius: 24px;
        cursor: pointer;
        box-shadow: 0 6px 15px rgba(123, 44, 59, 0.8);
        transition: background-color 0.3s ease, box-shadow 0.3s ease, transform 0.1s ease;
        user-select: none;
    }
    form#serviceForm button[type="submit"]:hover {
        background: var(--color-accent);
        color: var(--color-primary);
        box-shadow: 0 0 20px var(--color-accent);
    }
    form#serviceForm button[type="submit"]:active {
        transform: scale(0.96);
    }

    /* Slide in animation */
    @keyframes slideInFromLeft {
        0% {
            opacity: 0;
            transform: translateX(-40px);
        }
        100% {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Link underline hover animation */
    a {
        position: relative;
        color: var(--color-text-main);
        text-decoration: none;
        font-weight: 600;
    }
    a::after {
        content: '';
        position: absolute;
        width: 0%;
        height: 1.5px;
        bottom: -2px;
        left: 0;
        background-color: var(--color-accent);
        transition: width 0.3s ease;
    }
    a:hover::after {
        width: 100%;
    }
</style>
</head>
<body>

<div class="container" role="main">
    <h1>Service Management</h1>

    <?php if (!empty($_SESSION['msg'])): ?>
        <p class="message success" role="alert"><?= htmlspecialchars($_SESSION['msg']) ?></p>
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <p class="message error" role="alert"><?= htmlspecialchars($_SESSION['error']) ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <form class="filters" method="GET" action="services.php" aria-label="Filter Services">
        <input type="text" name="name" id="filterName" placeholder="Search by service name..." value="<?= htmlspecialchars($filter_name) ?>" aria-label="Search Services by Name" />
        <button type="submit" aria-label="Search Services">Search</button>
        <button type="button" id="openAddModalBtn" aria-label="Add New Service">Add Service</button>
        <button type="button" id="downloadPDF" aria-label="Download Services List as PDF">Download PDF</button>
    </form>

    <table id="servicesTable" role="grid" aria-describedby="servicesDesc" style="margin-top: 20px;">
        <thead>
            <tr>
                <th scope="col">Service Name</th>
                <th scope="col">Description</th>
                <th scope="col">Price ($)</th>
                <th scope="col">Created At</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr data-id="<?= $row['service_id'] ?>"
                data-name="<?= htmlspecialchars($row['name']) ?>"
                data-description="<?= htmlspecialchars($row['description']) ?>"
                data-price="<?= number_format($row['price'], 2) ?>">
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= nl2br(htmlspecialchars($row['description'])) ?></td>
                <td><?= number_format($row['price'], 2) ?></td>
                <td><?= date("M d, Y", strtotime($row['created_at'])) ?></td>
                <td class="actions">
                    <button class="editBtn" aria-label="Edit Service <?= htmlspecialchars($row['name']) ?>">Edit</button>
                    <a href="services.php?delete=<?= $row['service_id'] ?>" onclick="return confirm('Delete this service?')" class="deleteBtn" aria-label="Delete Service <?= htmlspecialchars($row['name']) ?>">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Service Modal -->
<div class="modal-bg" id="modalBg" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal" role="document">
        <button class="close-btn" id="modalCloseBtn" aria-label="Close">&times;</button>
        <h2 id="modalTitle">Add Service</h2>
        <form id="serviceForm" method="POST" action="services.php" autocomplete="off" novalidate>
            <input type="hidden" name="service_id" id="serviceId" />
            
            <label for="serviceName">Service Name *</label>
            <input type="text" id="serviceName" name="service_name" required minlength="2" maxlength="255" placeholder="Enter service name" />

            <label for="serviceDescription">Description</label>
            <textarea id="serviceDescription" name="service_description" maxlength="1000" placeholder="Enter description (optional)"></textarea>

            <label for="servicePrice">Price ($) *</label>
            <input type="number" step="0.01" min="0" id="servicePrice" name="service_price" required placeholder="Enter price" />

            <button type="submit" name="add_service" id="submitBtn">Add Service</button>
        </form>
    </div>
</div>

<!-- jsPDF & AutoTable CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>

<script>
(() => {
    const modalBg = document.getElementById('modalBg');
    const modalCloseBtn = document.getElementById('modalCloseBtn');
    const openAddModalBtn = document.getElementById('openAddModalBtn');
    const modalTitle = document.getElementById('modalTitle');
    const serviceForm = document.getElementById('serviceForm');
    const submitBtn = document.getElementById('submitBtn');

    const serviceIdInput = document.getElementById('serviceId');
    const serviceNameInput = document.getElementById('serviceName');
    const serviceDescriptionInput = document.getElementById('serviceDescription');
    const servicePriceInput = document.getElementById('servicePrice');

    // Open Add Modal
    openAddModalBtn.addEventListener('click', () => {
        serviceForm.reset();
        serviceIdInput.value = '';
        modalTitle.textContent = 'Add Service';
        submitBtn.textContent = 'Add Service';
        submitBtn.name = 'add_service';
        modalBg.style.display = 'flex';
        serviceNameInput.focus();
    });

    // Close Modal
    modalCloseBtn.addEventListener('click', () => {
        modalBg.style.display = 'none';
    });
    modalBg.addEventListener('click', e => {
        if (e.target === modalBg) modalBg.style.display = 'none';
    });

    // Edit Service buttons
    document.querySelectorAll('.editBtn').forEach(btn => {
        btn.addEventListener('click', e => {
            const tr = btn.closest('tr');
            serviceIdInput.value = tr.dataset.id;
            serviceNameInput.value = tr.dataset.name;
            serviceDescriptionInput.value = tr.dataset.description;
            servicePriceInput.value = tr.dataset.price;

            modalTitle.textContent = 'Edit Service';
            submitBtn.textContent = 'Update Service';
            submitBtn.name = 'update_service';

            modalBg.style.display = 'flex';
            serviceNameInput.focus();
        });
    });

    // Download PDF
    document.getElementById('downloadPDF').addEventListener('click', () => {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        doc.setFont('Montserrat', 'bold');
        doc.setFontSize(20);
        doc.setTextColor('#C8A165');
        doc.text('Services List', 14, 22);

        doc.setFont('Open Sans', 'normal');
        doc.setFontSize(11);
        doc.setTextColor('#F5F5F5');

        doc.autoTable({
            html: '#servicesTable',
            startY: 30,
            theme: 'grid',
            styles: {
                font: 'Open Sans',
                fontSize: 10,
                textColor: '#1C1C1C'
            },
            headStyles: {
                fillColor: '#7B2C3B',
                textColor: '#F5F5F5',
                fontStyle: 'bold'
            },
            alternateRowStyles: {
                fillColor: '#F5F5F5',
                textColor: '#1C1C1C'
            },
            columnStyles: {
                3: { cellWidth: 30 }
            }
        });

        doc.save('services_list.pdf');
    });
})();
</script>

</body>
</html>
