<?php


// Reliable DB include and UI includes
include(__DIR__ . "/../db.php");              // ensures $conn exists
include("includes/header.php");
include("includes/sidebar.php");

$errors = [];
$success = "";

// Theme variables (also used in inline CSS below)
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Schedules - Manager</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
<style>
:root{
  --primary:#6a0572;
  --primary-dark:#4a034e;
  --success:#28a745;
  --warning:#f39c12;
  --danger:#dc3545;
  --bg-light:#f5f6fa;
  --table-stripe:#f9f9f9;
  --white:#ffffff;
  --text-dark:#333333;
  --text-light:#ffffff;
}

/* Layout */
*{box-sizing:border-box}
body{font-family:'Poppins',sans-serif;margin:0;background:var(--bg-light);color:var(--text-dark);}
.main-content{margin-left:220px;margin-top:60px;padding:40px;min-height:calc(100vh - 60px);}

/* Forms & cards */
.card{background:var(--white);border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.08);padding:18px;margin-bottom:18px;}
.form-inline{display:flex;gap:12px;flex-wrap:wrap;align-items:end;}
.form-inline label{font-weight:700;}
input, select, button{padding:8px 10px;border-radius:6px;border:1px solid #ccc;font-family:inherit;}
button{background:var(--primary);color:var(--text-light);border:none;cursor:pointer;font-weight:700;}
button:hover{background:var(--primary-dark);}

/* Alerts */
.alert{padding:12px;border-radius:8px;margin-bottom:12px;font-weight:600;}
.alert.error{background:#f8d7da;color:#721c24;}
.alert.success{background:#d4edda;color:#155724;}

/* Calendar (monthly) */
.calendar { display:grid; grid-template-columns: repeat(7, 1fr); gap:10px; max-width:900px; }
.cal-head { font-weight:800; text-align:center; padding:8px; color:var(--text-dark); }
.day { padding:10px; border-radius:8px; text-align:center; font-weight:700; color:var(--text-light); box-shadow:0 2px 6px rgba(0,0,0,0.06);}
.day.free { background: var(--success); }
.day.booked { background: var(--danger); }
.day.off { background: #bdc3c7; color:#2c3e50; }
.day.empty { background: transparent; box-shadow:none; }

.day a { color: inherit; text-decoration:none; display:block; }

/* Daily slots table */
.slots-table { border-collapse:collapse; width:100%; max-width:520px; }
.slots-table th, .slots-table td { border:1px solid #eee; padding:8px; text-align:center; }
.slot-free { background: #dff0d8; color: #155724; font-weight:700; }
.slot-booked { background: #f8d7da; color:#721c24; font-weight:700; }

/* Legend */
.legend{margin-top:12px;display:flex;gap:12px;align-items:center;}
.legend span{padding:6px 10px;border-radius:6px;color:white;font-weight:700;}
.legend .g{background:var(--success)} .legend .r{background:var(--danger)} .legend .o{background:var(--warning); color:#000}

/* Responsive */
@media (max-width:900px){
  .calendar{grid-template-columns:repeat(4,1fr)}
  .main-content{padding:20px;margin-left:60px}
}
</style>
</head>
<body>

<?php
// ---------------------- PHP logic ----------------------

// Fetch employee list (role = 'employee')
$employees_stmt = $conn->prepare("SELECT user_id, first_name, last_name FROM users WHERE role = 'employee' ORDER BY first_name, last_name");
$employees_stmt->execute();
$employees = $employees_stmt->get_result();

// Get selected filters (employee and date) from GET or POST
$selected_employee_id = 0;
$selected_date = "";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!empty($_GET['employee_id'])) $selected_employee_id = intval($_GET['employee_id']);
    if (!empty($_GET['date'])) $selected_date = $_GET['date'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['employee_id'])) $selected_employee_id = intval($_POST['employee_id']);
    if (!empty($_POST['date'])) $selected_date = $_POST['date'];
}


// Helper: get employee full name
function getEmployeeName($conn, $id){
    $stmt = $conn->prepare("SELECT first_name,last_name FROM users WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $stmt->bind_result($fn,$ln);
    if ($stmt->fetch()){ $stmt->close(); return $fn . ' ' . $ln; }
    $stmt->close();
    return "Unknown";
}

// Helper: booked dates in month for employee (returns array of Y-m-d)
function getBookedDates($conn, $employee_id, $year, $month){
    $out = [];
    if (!$employee_id) return $out;
    $start = sprintf("%04d-%02d-01", $year, $month);
    $end = date("Y-m-t", strtotime($start));
    $stmt = $conn->prepare("SELECT DISTINCT work_day FROM schedules WHERE user_id = ? AND work_day BETWEEN ? AND ?");
    $stmt->bind_param("iss", $employee_id, $start, $end);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $out[] = $r['work_day'];
    $stmt->close();
    return $out;
}

// Helper: booked slots for one day (returns array of ['start'=>'HH:MM:SS','end'=>'HH:MM:SS'])
function getBookedSlotsForDay($conn, $employee_id, $date){
    $out = [];
    if (!$employee_id || !$date) return $out;
    $stmt = $conn->prepare("SELECT start_time, end_time FROM schedules WHERE user_id = ? AND work_day = ? ORDER BY start_time");
    $stmt->bind_param("is", $employee_id, $date);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $out[] = $r;
    $stmt->close();
    return $out;
}

// Render monthly calendar (employee-specific). Clicking day links to same page with date param.
function renderMonthlyCalendar($employee_id, $year, $month, $booked_dates){
    $first = strtotime("$year-$month-01");
    $days = date('t',$first);
    $start_wk = date('N',$first); // 1..7 (Mon..Sun)

    echo "<div class='calendar'>";
    // week day headers
    $wds = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    foreach($wds as $wd) echo "<div class='cal-head'>$wd</div>";

    // empty before first day
    for($i=1;$i<$start_wk;$i++) echo "<div class='day empty'></div>";

    for($d=1;$d<=$days;$d++){
        $dateStr = sprintf("%04d-%02d-%02d",$year,$month,$d);
        // If no schedule on that date -> not working or free? We'll treat as not working unless schedule exists.
        $is_working = in_array($dateStr, $booked_dates) || true; 
        // To determine working day vs not working accurately you'd query schedules_days separately. For simplicity, we treat days with schedules as booked, otherwise free (green).
        $class = in_array($dateStr,$booked_dates) ? 'booked' : 'free';
        // If you want strict off days, you'd check whether the employee has a scheduled shift (schedules record) for that day — but booked_dates currently contains schedule days.
        $link = htmlspecialchars("?employee_id=" . intval($employee_id) . "&date={$dateStr}");
        echo "<div class='day {$class}'><a href='{$link}'>$d</a></div>";
    }

    // fill rest to complete 6 rows (42 cells)
    $used = $start_wk - 1 + $days;
    $total = 42;
    for($i=$used;$i<$total;$i++) echo "<div class='day empty'></div>";

    echo "</div>";
}

// Render daily 30-min slots table
function renderDailySlots($bookedSlots){
    // Build 48 half-hour slots
    echo "<table class='slots-table'><tr><th>Time</th><th>Status</th></tr>";
    $start = strtotime('00:00');
    for($i=0;$i<48;$i++){
        $s = date('H:i:s', $start + $i*30*60);
        $e = date('H:i:s', $start + ($i+1)*30*60);
        $display = date('g:i A', $start + $i*30*60) . ' - ' . date('g:i A', $start + ($i+1)*30*60);

        // determine overlap
        $booked = false;
        foreach($bookedSlots as $bs){
            // bs['start'], bs['end'] are time strings (HH:MM:SS)
            if (!(strtotime($e) <= strtotime($bs['start']) || strtotime($s) >= strtotime($bs['end']))){
                $booked = true;
                break;
            }
        }

        $cls = $booked ? 'slot-booked' : 'slot-free';
        echo "<tr><td style='width:60%;'>{$display}</td><td class='{$cls}'>" . ($booked ? "Booked" : "Free") . "</td></tr>";
    }
    echo "</table>";
}

// ---------- prepare views ----------
$year = date('Y');
$month = date('m');

// If employee chosen and no specific date given, fetch booked dates for that month
$booked_dates = [];
if ($selected_employee_id && !$selected_date) {
    $booked_dates = getBookedDates($conn, $selected_employee_id, $year, $month);
}

// If employee and date chosen, fetch booked slots for day
$bookedSlotsForDay = [];
if ($selected_employee_id && $selected_date) {
    $bookedSlotsForDay = getBookedSlotsForDay($conn, $selected_employee_id, $selected_date);
}
?>

<main class="main-content" role="main">
  <h1 style="color:var(--primary);margin-top:0;">Schedules</h1>

  <?php if($errors): ?>
    <div class="alert error">
      <?php foreach($errors as $err) echo "<div>".htmlspecialchars($err)."</div>"; ?>
    </div>
  <?php endif; ?>

  <?php if($success): ?>
    <div class="alert success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- FILTER & DATE (top) -->
  <div class="card">
    <form method="GET" class="form-inline" style="align-items:center;">
      <div style="min-width:220px;">
        <label for="employee_id">Employee</label>
        <select name="employee_id" id="employee_id" onchange="this.form.submit()">
          <option value="">-- Select Employee --</option>
          <?php
            $employees->data_seek(0);
            while($r = $employees->fetch_assoc()):
              $uid = intval($r['user_id']);
              $sel = ($uid === intval($selected_employee_id)) ? 'selected' : '';
              echo "<option value='{$uid}' $sel>" . htmlspecialchars($r['first_name'].' '.$r['last_name']) . "</option>";
            endwhile;
          ?>
        </select>
      </div>

      <div>
        <label for="date">Date (optional)</label>
        <input type="date" name="date" id="date" value="<?= htmlspecialchars($selected_date) ?>" onchange="this.form.submit()">
      </div>

      
    </form>
  </div>



  <!-- DISPLAY: monthly or daily -->
  <div class="card">
    <?php if ($selected_employee_id && $selected_date): ?>

        <h2 style="margin-top:0;"><?= htmlspecialchars(getEmployeeName($conn,$selected_employee_id)) ?> — <?= htmlspecialchars($selected_date) ?></h2>

        <?php
          // Daily 30-min slots table
          echo "<div>";
          // table header
          echo "<table class='slots-table'><tr><th style='width:65%'>Time Slot</th><th>Status</th></tr>";

          $start = strtotime('00:00');
          for($i=0;$i<48;$i++){
              $slotStart = date('H:i:s', $start + $i*30*60);
              $slotEnd   = date('H:i:s', $start + ($i+1)*30*60);
              $display = date('g:i A', $start + $i*30*60) . ' - ' . date('g:i A', $start + ($i+1)*30*60);

              // check overlap with booked slots
              $booked = false;
              foreach($bookedSlotsForDay as $bs){
                  if (!(strtotime($slotEnd) <= strtotime($bs['start_time']) || strtotime($slotStart) >= strtotime($bs['end_time']))){
                      $booked = true; break;
                  }
              }

              $cls = $booked ? 'slot-booked' : 'slot-free';
              $status = $booked ? 'Booked' : 'Free';
              $bg = $booked ? '#ffdddd' : '#eaf7ea';

              echo "<tr style='background:{$bg};'><td style='padding:10px'>{$display}</td><td style='font-weight:700'>{$status}</td></tr>";
          }
          echo "</table>";
          echo "</div>";
        ?>

    <?php elseif ($selected_employee_id): ?>

        <h2 style="margin-top:0;">Monthly Calendar — <?= htmlspecialchars(getEmployeeName($conn,$selected_employee_id)) ?> (<?= date('F Y', strtotime("$year-$month-01")) ?>)</h2>

        <?php
          // booked dates is already loaded earlier
          renderMonthlyCalendar($selected_employee_id, $year, $month, $booked_dates);
        ?>

        <div class="legend">
          <span class="g">Working Day (free)</span>
          <span class="r">Booked Day</span>
          
        </div>

    <?php else: ?>

        <p>Please choose an employee to view schedules.</p>

    <?php endif; ?>
  </div>

</main>

<?php
// include footer if exists (avoids fatal error when missing)
$footerPath = __DIR__ . "/includes/footer.php";
if (file_exists($footerPath)) {
    include($footerPath);
}
?>
</body>
</html>
