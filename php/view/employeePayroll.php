<?php
session_start();

require_once '../dbcon/dbcon.php';
require_once '../model/model.php';
include 'employeeNotifWidget.php';
include 'chatWidget.php';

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

$payrollHistory = getPayrollHistory($emp_id);
$latestSalary = !empty($payrollHistory) ? $payrollHistory[0]['final_salary'] : 0;
$totalEarnings = array_sum(array_column($payrollHistory, 'final_salary'));
$payslipCount = count($payrollHistory);

// Next payday: assumes a fixed 30th-of-the-month payout schedule
$today = new DateTime();
$thisMonth30th = new DateTime(date('Y-m-30'));
if ($today <= $thisMonth30th) {
    $nextPayday = $thisMonth30th;
} else {
    $nextPayday = new DateTime(date('Y-m-01'));
    $nextPayday->modify('+1 month')->setDate((int)$nextPayday->format('Y'), (int)$nextPayday->format('m'), 30);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payroll</title>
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
        <h1><i class="fas fa-file-invoice-dollar"></i> My Payroll History</h1>
    </div>
    
    <div class="card history-card">
        <?php if (empty($payrollHistory)): ?>
            <p>No payroll records yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="employee-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Hours</th>
                        <th>Award</th>
                        <th>Final Salary</th>
                        <th>Date Computed</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payrollHistory as $record): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($record['pay_month']); ?></td>
                        <td><?php echo number_format($record['total_hours'], 2); ?> hrs</td>
                        <td><?php echo htmlspecialchars($record['award']); ?></td>
                        <td>₱<?php echo number_format($record['final_salary'], 2); ?></td>
                        <td><?php echo htmlspecialchars($record['date_computed']); ?></td>
                        <td>
                            <a href="receipt.php?id=<?php echo htmlspecialchars($record['id']); ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-receipt"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
   <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon-wrap"><i class="fas fa-wallet"></i></div>
            <div class="stat-text">
                <h3>₱<?= number_format($latestSalary, 2) ?></h3>
                <p>Latest Salary</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrap"><i class="fas fa-coins"></i></div>
            <div class="stat-text">
                <h3>₱<?= number_format($totalEarnings, 2) ?></h3>
                <p>Total Earnings</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrap"><i class="fas fa-receipt"></i></div>
            <div class="stat-text">
                <h3><?= $payslipCount ?></h3>
                <p>Payslips</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon-wrap"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-text">
                <h3><?= $nextPayday->format('M j, Y') ?></h3>
                <p>Next Payday</p>
            </div>
        </div>
        </div>
</div>

</body>
</html>