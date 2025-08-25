<?php
session_start();


require_once '../db.php';

// Include header and sidebar
include 'header.php';
include 'sidebar.php';

$filter_name = trim($_GET['name'] ?? '');

// Handle Add Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $fname = trim($_POST['first_name']);
    $lname = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if ($fname && $lname && $email && $password) {
        $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, email, password, phone, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $fname, $lname, $email, $password, $phone);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "Employee added successfully.";
        header("Location: employees.php");
        exit;
    } else {
        $_SESSION['error'] = "Please fill in all required fields.";
    }
}

// Handle Update Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_employee'])) {
    $id = intval($_POST['employee_id']);
    $fname = trim($_POST['first_name']);
    $lname = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if ($fname && $lname && $email) {
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE employees SET first_name=?, last_name=?, email=?, phone=?, password=? WHERE employee_id=?");
            $stmt->bind_param("sssssi", $fname, $lname, $email, $phone, $password, $id);
        } else {
            $stmt = $conn->prepare("UPDATE employees SET first_name=?, last_name=?, email=?, phone=? WHERE employee_id=?");
            $stmt->bind_param("ssssi", $fname, $lname, $email, $phone, $id);
        }
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "Employee updated successfully.";
        header("Location: employees.php");
        exit;
    } else {
        $_SESSION['error'] = "Please fill in all required fields.";
    }
}

// Handle Delete Employee
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM employees WHERE employee_id=?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['msg'] = "Employee deleted successfully.";
    header("Location: employees.php");
    exit;
}

// Fetch Employees
$sql = "SELECT employee_id, first_name, last_name, email, phone, created_at FROM employees WHERE 1";
$params = [];
$types = "";

if ($filter_name !== '') {
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ?)";
    $name_like = "%$filter_name%";
    $params[] = $name_like;
    $params[] = $name_like;
    $types .= "ss";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!-- Import Fonts from Google -->
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Open+Sans&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<style>
/* Colors */
:root {
    --color-primary: #1C1C1C;       /* Deep Charcoal */
    --color-secondary: #7B2C3B;     /* Rich Burgundy */
    --color-accent: #C8A165;        /* Gold */
    --color-text-main: #F5F5F5;     /* Off-white */
    --color-text-light: #B0B0B0;    /* Light Gray */
    --color-info: #4B6F9E;          /* Steel Blue */
}

/* Global Reset */
* {
    box-sizing: border-box;
    transition: all 0.3s ease;
}

body {
    margin: 0;
    background: var(--color-primary);
    font-family: 'Open Sans', sans-serif;
    color: var(--color-text-main);
    min-height: 100vh;
    overflow-x: hidden;
    position: relative;
}

/* Animated Background Shapes */
body::before {
    content: "";
    position: fixed;
    top: -150px;
    left: -150px;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle at center, rgba(200, 161, 101, 0.1), transparent);
    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
    animation: drift 40s linear infinite;
    z-index: 0;
    opacity: 0.07;
}
body::after {
    content: "";
    position: fixed;
    bottom: -150px;
    right: -150px;
    width: 350px;
    height: 350px;
    background: radial-gradient(circle at center, rgba(123, 44, 59, 0.1), transparent);
    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
    animation: driftReverse 50s linear infinite;
    z-index: 0;
    opacity: 0.06;
}

@keyframes drift {
    0% { transform: translate(0, 0) rotate(0deg);}
    100% { transform: translate(50px, 100px) rotate(360deg);}
}
@keyframes driftReverse {
    0% { transform: translate(0, 0) rotate(0deg);}
    100% { transform: translate(-50px, -100px) rotate(-360deg);}
}

/* Container */
.container {
    max-width: 800px;
    margin: 3rem auto 5rem;
    background: var(--color-primary);
    padding: 30px 40px;
    border-radius: 16px;
    box-shadow: inset 0 0 12px rgba(200, 161, 101, 0.3);
    border: 1.5px solid var(--color-accent);
    position: relative;
    z-index: 10;
    animation: slideInFromLeft 0.8s ease forwards;
}

/* Page Title */
h1 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 2.8rem;
    color: var(--color-accent);
    margin-bottom: 25px;
    text-align: center;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    user-select: none;
}

/* Messages */
.message {
    text-align: center;
    margin-bottom: 20px;
    font-weight: 600;
    font-family: 'Montserrat', sans-serif;
    letter-spacing: 0.05em;
}
.message.success {
    color: var(--color-info);
}
.message.error {
    color: #D66B6B;
}

/* Filters */
.filters {
    display: flex;
    gap: 15px;
    margin-bottom: 30px;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
}
.filters input {
    padding: 10px 14px;
    border-radius: 10px;
    border: 1.8px solid var(--color-accent);
    background: transparent;
    color: var(--color-text-main);
    font-family: 'Open Sans', sans-serif;
    font-size: 1.05em;
    min-width: 230px;
    position: relative;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}
.filters input::placeholder {
    color: var(--color-text-light);
}
.filters input:focus {
    outline: none;
    border-color: var(--color-secondary);
    box-shadow: 0 0 10px var(--color-accent);
}

/* Floating label styles */
.filters input:focus + label,
.filters input:not(:placeholder-shown) + label {
    font-size: 0.75em;
    color: var(--color-accent);
    top: -14px;
    left: 12px;
    position: absolute;
    background: var(--color-primary);
    padding: 0 6px;
    transition: all 0.3s ease;
}

/* Buttons */
.filters button {
    background: var(--color-secondary);
    border: 2px solid var(--color-accent);
    color: var(--color-text-main);
    padding: 12px 30px;
    border-radius: 20px;
    cursor: pointer;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 1em;
    box-shadow: 0 4px 6px rgba(123, 44, 59, 0.6);
    transition: background-color 0.3s ease, box-shadow 0.3s ease, color 0.3s ease, transform 0.1s ease;
    user-select: none;
}
.filters button:hover {
    background-color: var(--color-accent);
    color: var(--color-primary);
    box-shadow: 0 0 15px var(--color-accent);
}
.filters button:active {
    transform: scale(0.97);
}

/* Table */
table {
    width: 50%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 25px rgba(0,0,0,0.6);
    background: var(--color-primary);
    border: 1.8px solid var(--color-accent);
    font-family: 'Open Sans', sans-serif;
}
th, td {
    padding: 14px 20px;
    text-align: left;
    color: var(--color-text-main);
    position: relative;
}
th {
    background: var(--color-secondary);
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.1em;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 2px solid var(--color-accent);
}
tbody tr {
    cursor: default;
    transition: box-shadow 0.25s ease, transform 0.3s ease;
    user-select: none;
}
tbody tr:hover {
    box-shadow: 0 10px 20px rgba(200, 161, 101, 0.4);
    background: #2e2e2e;
    transform: perspective(800px) rotateX(3deg) translateZ(6px);
    z-index: 5;
}
tbody tr td:first-child {
    font-weight: 600;
    font-family: 'Montserrat', sans-serif;
    text-transform: capitalize;
}

/* Actions */
.actions button,
.actions a {
    background: var(--color-secondary);
    border: 2px solid var(--color-accent);
    color: var(--color-text-main);
    padding: 8px 16px;
    margin-right: 8px;
    border-radius: 12px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 0.9em;
    cursor: pointer;
    box-shadow: 0 3px 5px rgba(123, 44, 59, 0.7);
    text-decoration: none;
    display: inline-block;
    transition: background-color 0.3s ease, box-shadow 0.3s ease, transform 0.1s ease;
}
.actions button:hover,
.actions a:hover {
    background-color: var(--color-accent);
    color: var(--color-primary);
    box-shadow: 0 0 12px var(--color-accent);
}
.actions button:active {
    transform: scale(0.95);
}

/* Modal Background */
.modal-bg {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(28, 28, 28, 0.95);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    backdrop-filter: blur(6px);
}

/* Modal */
.modal {
    background: var(--color-primary);
    border-radius: 18px;
    max-width: 450px;
    width: 90%;
    padding: 50px 40px;
    box-shadow: 0 8px 30px rgba(200, 161, 101, 0.7);
    position: relative;
    font-family: 'Open Sans', sans-serif;
    color: var(--color-text-main);
    animation: slideInFromRight 0.6s ease forwards;
}

/* Modal Title */
.modal h2 {
    margin-top: 0;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 2rem;
    color: var(--color-accent);
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

/* Close Button */
.modal .close-btn {
    position: absolute;
    top: 15px;
    right: 22px;
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: var(--color-text-light);
    transition: color 0.3s ease;
}
.modal .close-btn:hover {
    color: var(--color-accent);
}

/* Modal Form Labels & Inputs */
.modal label {
    font-weight: 700;
    display: block;
    margin: 16px 0 8px 0;
    font-family: 'Montserrat', sans-serif;
    letter-spacing: 0.04em;
    color: var(--color-text-light);
    user-select: none;
}

/* Floating Label Styles for inputs in modal */
.modal input {
    width: 100%;
    padding: 12px 14px;
    font-size: 1rem;
    border-radius: 10px;
    border: 1.8px solid var(--color-accent);
    background: transparent;
    color: var(--color-text-main);
    font-family: 'Open Sans', sans-serif;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.modal input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 12px var(--color-accent);
}

/* Placeholder to invisible for floating label effect */
.modal input::placeholder {
    color: transparent;
}

/* Floating label effect */
.modal input:focus + label,
.modal input:not(:placeholder-shown) + label {
    font-size: 0.75rem;
    color: var(--color-accent);
    transform: translateY(-30px);
    transition: all 0.3s ease;
}

/* Modal Submit Button */
.modal button[type="submit"] {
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
}
.modal button[type="submit"]:hover {
    background: var(--color-accent);
    color: var(--color-primary);
    box-shadow: 0 0 20px var(--color-accent);
}
.modal button[type="submit"]:active {
    transform: scale(0.96);
}

/* Slide in animations */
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
@keyframes slideInFromRight {
    0% {
        opacity: 0;
        transform: translateX(40px);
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

/* Scrollbar styling */
::-webkit-scrollbar {
    width: 10px;
}
::-webkit-scrollbar-track {
    background: var(--color-primary);
}
::-webkit-scrollbar-thumb {
    background: var(--color-secondary);
    border-radius: 10px;
    border: 2px solid var(--color-primary);
}
</style>

<div class="container">
    <h1>Employee Management</h1>

    <?php if (!empty($_SESSION['msg'])): ?>
        <p class="message success"><?= htmlspecialchars($_SESSION['msg']) ?></p>
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <p class="message error"><?= htmlspecialchars($_SESSION['error']) ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <form class="filters" method="GET" action="employees.php" aria-label="Filter Employees">
        <input type="text" name="name" id="filterName" placeholder="Search by name..." value="<?= htmlspecialchars($filter_name) ?>" aria-label="Search Employees by Name">
        <button type="submit" aria-label="Search Employees">Search</button>
        <button type="button" id="openAddModalBtn" aria-label="Add New Employee">Add Employee</button>
        <button type="button" id="downloadPDF" style="background: var(--color-secondary); border-color: var(--color-accent);">Download PDF</button>
    </form>

    <table id="employeesTable" aria-describedby="employeesDesc" role="grid">
        <thead>
            <tr>
                <th scope="col">Employee Name</th>
                <th scope="col">Email</th>
                <th scope="col">Phone</th>
                <th scope="col">Joined</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr data-id="<?= $row['employee_id'] ?>"
                    data-fname="<?= htmlspecialchars($row['first_name']) ?>"
                    data-lname="<?= htmlspecialchars($row['last_name']) ?>"
                    data-email="<?= htmlspecialchars($row['email']) ?>"
                    data-phone="<?= htmlspecialchars($row['phone']) ?>">
                    <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= date("M d, Y", strtotime($row['created_at'])) ?></td>
                    <td class="actions">
                        <button class="editBtn" aria-label="Edit Employee <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>">Edit</button>
                        <a href="employees.php?delete=<?= $row['employee_id'] ?>" onclick="return confirm('Delete this employee?')" style="color: #a83232;" aria-label="Delete Employee <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Employee Modal -->
<div class="modal-bg" id="modalBg" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal">
        <button class="close-btn" id="modalCloseBtn" aria-label="Close">&times;</button>
        <h2 id="modalTitle">Add Employee</h2>
        <form id="employeeForm" method="POST" action="employees.php" autocomplete="off">
            <input type="hidden" name="employee_id" id="employeeId">
            
            <label for="firstName">First Name *</label>
            <input type="text" id="firstName" name="first_name" required placeholder=" ">
            
            <label for="lastName">Last Name *</label>
            <input type="text" id="lastName" name="last_name" required placeholder=" ">
            
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required placeholder=" ">
            
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" placeholder=" ">
            
            <label for="password">Password <small>(leave empty to keep unchanged on edit)</small></label>
            <input type="password" id="password" name="password" placeholder=" ">

            <button type="submit" id="submitBtn" name="add_employee">Add Employee</button>
        </form>
    </div>
</div>

<!-- jsPDF and AutoTable -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<script>
(() => {
    const modalBg = document.getElementById('modalBg');
    const modalCloseBtn = document.getElementById('modalCloseBtn');
    const openAddModalBtn = document.getElementById('openAddModalBtn');
    const employeeForm = document.getElementById('employeeForm');
    const modalTitle = document.getElementById('modalTitle');
    const submitBtn = document.getElementById('submitBtn');

    const employeeIdInput = document.getElementById('employeeId');
    const firstNameInput = document.getElementById('firstName');
    const lastNameInput = document.getElementById('lastName');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const passwordInput = document.getElementById('password');

    // Open Add Modal
    openAddModalBtn.addEventListener('click', () => {
        employeeForm.reset();
        employeeIdInput.value = '';
        modalTitle.textContent = 'Add Employee';
        submitBtn.textContent = 'Add Employee';
        submitBtn.name = 'add_employee';
        passwordInput.required = true;
        modalBg.style.display = 'flex';
    });

    // Close Modal
    modalCloseBtn.addEventListener('click', () => {
        modalBg.style.display = 'none';
    });
    modalBg.addEventListener('click', (e) => {
        if (e.target === modalBg) {
            modalBg.style.display = 'none';
        }
    });

    // Edit Employee
    document.querySelectorAll('.editBtn').forEach(button => {
        button.addEventListener('click', () => {
            const tr = button.closest('tr');
            employeeIdInput.value = tr.dataset.id;
            firstNameInput.value = tr.dataset.fname;
            lastNameInput.value = tr.dataset.lname;
            emailInput.value = tr.dataset.email;
            phoneInput.value = tr.dataset.phone;
            passwordInput.value = '';
            passwordInput.required = false;
            modalTitle.textContent = 'Edit Employee';
            submitBtn.textContent = 'Update Employee';
            submitBtn.name = 'update_employee';
            modalBg.style.display = 'flex';
        });
    });

    // Download PDF of table
    document.getElementById('downloadPDF').addEventListener('click', () => {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        doc.setFont('Montserrat', 'bold');
        doc.setFontSize(18);
        doc.text('Employee List', 14, 22);

        doc.setFont('Roboto', 'normal');
        doc.setFontSize(11);
        
        // AutoTable
        doc.autoTable({ 
            html: '#employeesTable', 
            startY: 30,
            theme: 'grid',
            styles: { 
                font: 'Roboto', 
                fontSize: 10,
                textColor: '#1C1C1C'
            },
            headStyles: {
                fillColor: '#7B2C3B',
                textColor: '#F5F5F5',
                fontStyle: 'bold',
            },
            alternateRowStyles: {
                fillColor: '#F5F5F5',
                textColor: '#1C1C1C'
            }
        });
        doc.save('employees.pdf');
    });
})();
</script>
