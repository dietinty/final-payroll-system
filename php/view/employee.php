<?php
session_start();
include 'chatWidget.php';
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
        header("Location: ../index.php?error=Employee record not found");
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Employee fetch error: " . $e->getMessage());
    die("System error, please try again later");
}

$payrollHistory = getPayrollHistory($emp_id);
$announcement = getLatestAnnouncement();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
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
        <h1><i class="fas fa-user-circle"></i> Welcome, <?php echo htmlspecialchars($employee['name'] ?? $employee['first_name'] ?? $emp_id); ?>!</h1>
    </div>

    <div class="card details-card">
        <h3><i class="fas fa-id-badge"></i> Your Employee Details</h3>
        <div class="table-responsive">
            <table class="employee-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Role</th>
                        <th>Salary</th>
                        <th>Incentives</th>
                        <th>Request Salary</th>
                        <th>Leave</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($employee['emp_id']); ?></td>
                        <td>
                            <?php 
                            if (isset($employee['first_name']) && isset($employee['last_name'])) {
                                echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']);
                            } elseif (isset($employee['name'])) {
                                echo htmlspecialchars($employee['name']);
                            } else {
                                echo htmlspecialchars($emp_id);
                            }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($employee['role'] ?? 'Employee'); ?></td>
                        <td><?php echo number_format($employee['salary'] ?? 0, 2); ?></td>
                        <td><?php echo htmlspecialchars($employee['currentIncentives'] ?? '0'); ?></td>
                        <td>
                            <a href="#salaryModal" class="btn btn-primary btn-sm">
                                <i class="fas fa-hand-holding-usd"></i> Request Salary </a></td>
                        <td>
                            <a href="#leaveModal" class="btn btn-primary btn-sm">
                                <i class="fas fa-hand-holding-medical"></i> Request Leave
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($announcement): ?>
    <div class="announcement-card">
        <div class="announcement-header">
            <span><i class="fas fa-bullhorn"></i> Company Announcement</span>
        </div>
        <p class="announcement-message"><?= nl2br(htmlspecialchars($announcement['message'])) ?></p>
        <p class="announcement-date"><?= date('F j, Y', strtotime($announcement['created_at'])) ?></p>
    </div>
    <?php endif; ?>
</div>
<!-- Request Salary Modal -->
<div class="modal-overlay" id="salaryModal">
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3><i class="fas fa-hand-holding-usd"></i> Request Salary</h3>
        <form action="../controller/crudcontroller.php" method="POST">
            <input type="hidden" name="action" value="requestSalary">
            <input type="hidden" name="emp_id" value="<?= htmlspecialchars($employee['emp_id']) ?>">

            <label for="salary_reason">Reason:</label>
            <textarea id="salary_reason" name="reason" rows="4" required></textarea>

            <button type="submit" class="btn btn-primary">Submit Request</button>
        </form>
    </div>
</div>

<!-- Request Leave Modal -->
<div class="modal-overlay" id="leaveModal">
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3><i class="fas fa-hand-holding-medical"></i> Request Leave</h3>
        <form action="../controller/crudcontroller.php" method="POST">
            <input type="hidden" name="action" value="requestLeave">
            <input type="hidden" name="emp_id" value="<?= htmlspecialchars($employee['emp_id']) ?>">

            <label for="date_from">Start Date:</label>
            <input type="date" id="date_from" name="date_from" required>

            <label for="date_to">End Date:</label>
            <input type="date" id="date_to" name="date_to" required>

            <label for="leave_reason">Reason:</label>
            <textarea id="leave_reason" name="reason" rows="4" required></textarea>

            <button type="submit" class="btn btn-primary">Submit Request</button>
        </form>
    </div>
</div>

</body>
</html>
