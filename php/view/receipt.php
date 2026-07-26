<?php

session_start();

require_once '../dbcon/dbcon.php';
require_once '../model/model.php';

$emp_id = $_SESSION['emp_id'];

if (!isset($_GET['id'])) {
    header("Location: employee.php");
    exit();
}

$receipt = getPayrollReceipt($_GET['id'], $emp_id);

if (!$receipt) {
    die("Receipt not found.");
}

$empStmt = $pdo->prepare("SELECT * FROM employee WHERE emp_id = ?");
$empStmt->execute([$emp_id]);
$employee = $empStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payroll Receipt</title>
    <link rel="stylesheet" type="text/css" href="../design/employee.css">
    <link rel="stylesheet" type="text/css" href="../design/receipt.css">
</head>
<body>

<div class="receipt-box">
    <h2>Payroll Receipt</h2>
    <p class="receipt-sub"><?php echo htmlspecialchars($receipt['pay_month']); ?></p>

    <div class="receipt-row">
        <span>Employee</span>
        <span><?php echo htmlspecialchars($employee['name']); ?></span>
    </div>
    <div class="receipt-row">
        <span>Employee ID</span>
        <span><?php echo htmlspecialchars($employee['emp_id']); ?></span>
    </div>
    <div class="receipt-row">
        <span>Position</span>
        <span><?php echo htmlspecialchars($employee['position']); ?></span>
    </div>
    <div class="receipt-row">
        <span>Regular Hours</span>
        <span><?php echo number_format($receipt['total_hours'], 2); ?> hrs</span>
    </div>
    <div class="receipt-row">
        <span>Hourly Rate</span>
        <span>₱<?php echo number_format($receipt['hourly_rate'], 2); ?></span>
    </div>
    <div class="receipt-row">
        <span>Regular Pay</span>
        <span>₱<?php echo number_format($receipt['base_pay'], 2); ?></span>
    </div>
    <div class="receipt-row">
        <span>Overtime Hours</span>
        <span><?php echo number_format($receipt['overtime_hours'], 2); ?> hrs</span>
    </div>
    <div class="receipt-row">
        <span>Overtime Pay (1.25x)</span>
        <span>₱<?php echo number_format($receipt['overtime_pay'], 2); ?></span>
    </div>
    <div class="receipt-row">
        <span>Award</span>
        <span><?php echo htmlspecialchars($receipt['award']); ?></span>
    </div>
    <div class="receipt-row">
        <span>Bonus</span>
        <span>₱<?php echo number_format($receipt['bonus'], 2); ?></span>
    </div>
    <div class="receipt-row">
        <span>Gross Pay</span>
        <span>₱<?php echo number_format($receipt['gross_pay'], 2); ?></span>
    </div>
    <div class="receipt-row" style="color:#dc3545;">
        <span>Late (<?php echo $receipt['late_minutes']; ?> min)</span>
        <span>−₱<?php echo number_format($receipt['late_deduction'], 2); ?></span>
    </div>
    <div class="receipt-row" style="color:#dc3545;">
        <span>SSS</span>
        <span>−₱<?php echo number_format($receipt['sss_deduction'], 2); ?></span>
    </div>
    <div class="receipt-row" style="color:#dc3545;">
        <span>PhilHealth</span>
        <span>−₱<?php echo number_format($receipt['philhealth_deduction'], 2); ?></span>
    </div>
    <div class="receipt-row" style="color:#dc3545;">
        <span>Pag-IBIG</span>
        <span>−₱<?php echo number_format($receipt['pagibig_deduction'], 2); ?></span>
    </div>
    <div class="receipt-row" style="color:#dc3545;">
        <span>Withholding Tax</span>
        <span>−₱<?php echo number_format($receipt['tax_amount'], 2); ?></span>
    </div>
    <div class="receipt-row total">
        <span>Net Pay</span>
        <span>₱<?php echo number_format($receipt['final_salary'], 2); ?></span>
    </div>
    <div class="receipt-row">
        <span>Date Computed</span>
        <span><?php echo htmlspecialchars($receipt['date_computed']); ?></span>
    </div>

    <div class="receipt-actions">
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print / Save as PDF</button>
        <a href="employee.php" class="btn btn-secondary">Back</a>
    </div>
</div>

</body>
</html>
