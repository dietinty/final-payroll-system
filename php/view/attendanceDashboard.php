<?php
session_start();
require_once '../dbcon/dbcon.php';
require_once '../model/model.php';

$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$records = getAllAttendance($selectedDate);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Attendance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="../design/eD.css">
</head>
<body>

<div class="menu-trigger">
    <span class="bar"></span>
    <span class="bar"></span>
    <span class="bar"></span>
</div>

<nav class="sidebar">
    <a href="home.php"><i class="fas fa-house"></i> Home</a>
    <a href="employerDashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="attendanceDashboard.php"><i class="fas fa-calendar-check"></i> Attendance</a>
    <form action="../controller/logout.php" method="POST" class="sidebar-logout" onsubmit="return confirmLogout()">
        <button type="submit" name="logout_btn" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Log Out</button>
    </form>
</nav>

<div class="dashboard-header">
    <h2>Employee Attendance</h2>
    <form method="GET" action="attendanceDashboard.php" class="header-actions">
        <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
        <button type="submit" class="btn btn-primary">View</button>
    </form>
</div>

<table class="employee-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Time In</th>
            <th>Time Out</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($records as $rec): ?>
        <tr>
            <td><?= htmlspecialchars($rec['emp_id']) ?></td>
            <td><?= htmlspecialchars($rec['name']) ?></td>
            <td><?= $rec['time_in'] ? htmlspecialchars($rec['time_in']) : '—' ?></td>
            <td><?= $rec['time_out'] ? htmlspecialchars($rec['time_out']) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
include 'chatWidget.php';
include 'employerNotifWidget.php';
?>
</body>
</html>