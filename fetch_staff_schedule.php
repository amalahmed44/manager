<?php
include("../db.php");

$employee_id = intval($_POST['employee_id']);
$result = $conn->query("SELECT * FROM schedules WHERE employee_id = $employee_id");

$events = [];

while ($row = $result->fetch_assoc()) {
    $events[] = [
        'title' => $row['work_day'],
        'start' => "2023-08-05T{$row['start_time']}",
        'end'   => "2023-08-05T{$row['end_time']}",
    ];
}

echo json_encode($events);
