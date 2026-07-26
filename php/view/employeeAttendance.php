<?php
session_start();

require_once '../dbcon/dbcon.php';
require_once '../model/model.php';
include 'employeeNotifWidget.php';

$emp_id = $_SESSION['emp_id'];
$employee = null;

try {
    $sql = "SELECT * FROM employee WHERE emp_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$emp_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        session_destroy();
        header("Location: index.php?error=Employee record not found");
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Employee fetch error: " . $e->getMessage());
    die("System error, please try again later");
}

$attendance = getTodayAttendance($emp_id);
$attendanceSummary = getAttendanceSummary($emp_id);
$todaySchedule = getTodaySchedule($emp_id);
$weekAttendance = getWeekAttendance($emp_id);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="../design/employee.css">
</head>

<body>

<div class="menu-trigger">
    <span class="bar"></span>
    <span class="bar"></span>
    <span class="bar"></span>
</div>

<nav class="sidebar">
    <a href="employee.php"><i class="fas fa-house"></i> Home</a>
    <a href="employeeAttendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
    <a href="employeePayroll.php"><i class="fas fa-file-invoice-dollar"></i> Payroll</a>
    <form action="../controller/logout.php" method="POST" class="sidebar-logout" onsubmit="return confirmLogout()">
        <button type="submit" name="logout_btn" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Log Out</button>
    </form>
</nav>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1><i class="fas fa-calendar-check"></i> My Attendance</h1>
        
    </div>

    <div class="card attendance-card">
        <div class="attendance-summary">
            <div class="summary-row">
                <span class="summary-label">Present This Month</span>
                <span class="summary-value"><?= $attendanceSummary['presentDays'] ?? 0 ?> Day/s</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Late</span>
                <span class="summary-value"><?= $attendanceSummary['lateDays'] ?? 0 ?> Day/s</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Absent</span>
                <span class="summary-value"><?= $attendanceSummary['absentDays'] ?? 0 ?> Day/s</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Overtime</span>
                <span class="summary-value"><?= $attendanceSummary['overtimeHours'] ?? 0 ?> Hour/s</span>
            </div>
           
        </div>

         <div class="schedule-week-grid">
        <?php if ($todaySchedule): ?>
        <div class="schedule-box">
            <h4>Today's Shift</h4>
            <p><strong>Position:</strong> <?= htmlspecialchars($todaySchedule['position']) ?></p>
            <p><strong>Shift:</strong> <?= date('g:i A', strtotime($todaySchedule['shift_start'])) ?> - <?= date('g:i A', strtotime($todaySchedule['shift_end'])) ?></p>
            <p class="schedule-status">
                <span class="status-dot <?= $todaySchedule['statusClass'] ?>"></span>
                <?= htmlspecialchars($todaySchedule['status']) ?>
            </p>
        </div>
        <?php endif; ?>

        <div class="week-box">
            <h4>This Week's Attendance</h4>
            <ul class="week-list">
                <?php foreach ($weekAttendance as $day): ?>
                <li>
                    <span class="week-day"><?= $day['label'] ?></span>
                    <span class="week-status week-status-<?= strtolower($day['status']) ?>">
                        <?php if ($day['status'] === 'Present'): ?>
                            <i class="fas fa-check"></i> Present
                        <?php elseif ($day['status'] === 'Off'): ?>
                            — Off
                        <?php elseif ($day['status'] === 'Upcoming'): ?>
                            — Upcoming
                        <?php else: ?>
                            <i class="fas fa-times"></i> Absent
                        <?php endif; ?>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    </div>
</div>


<?php 
include 'chatWidget.php';
?>

</body>
</html>