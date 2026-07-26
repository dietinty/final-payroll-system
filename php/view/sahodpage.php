<?php
session_start();

require_once '../dbcon/dbcon.php';
require_once '../model/model.php';

$xml = new DOMDocument();
if (!$xml->load('http://localhost/php/view/employerXML.php')) {
    die("Failed to load employee data.");
}
$search_id = $_REQUEST['emp_id'];
$found = null;

$employees = $xml->getElementsByTagName('employee');
foreach ($employees as $emp) {
    $id = $emp->getElementsByTagName('emp_id')->item(0)->nodeValue;
    if ($id == $search_id) {
        $found = [
            'emp_id'   => $emp->getElementsByTagName('emp_id')->item(0)->nodeValue,
            'name'     => $emp->getElementsByTagName('name')->item(0)->nodeValue,
            'position' => $emp->getElementsByTagName('position')->item(0)->nodeValue,
            'salary'   => $emp->getElementsByTagName('salary')->item(0)->nodeValue,
        ];
        break;
    }
}
if (!$found) die("Employee not found.");

$rateStmt = $pdo->prepare("SELECT rate, shift_start, shift_end FROM job_positions WHERE job = :job");
$rateStmt->execute(['job' => $found['position']]);
$jobRate = $rateStmt->fetch(PDO::FETCH_ASSOC);
$hourlyRate = $jobRate['rate'] ?? 0;
$shift_start = $jobRate['shift_start'];
$shift_end = $jobRate['shift_end'];

$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$attendanceRecords = getMonthlyAttendance($found['emp_id'], $selectedMonth);

$lateCutoff = '10:00:00';
$lateCount = 0;
$presentCount = 0;
$totalHoursDisplay = 0;

foreach ($attendanceRecords as $rec) {
    $presentCount++;
    if ($rec['time_in'] && date('H:i:s', strtotime($rec['time_in'])) > $lateCutoff) {
        $lateCount++;
    }
    if ($rec['time_in'] && $rec['time_out']) {
        $totalHoursDisplay += (strtotime($rec['time_out']) - strtotime($rec['time_in'])) / 3600;
    }
}

$estimatedPay = $totalHoursDisplay * $hourlyRate;

$breakdown = calculatePayrollBreakdown($found['emp_id'], $selectedMonth);

$previewGrossBase = $breakdown['regularPay'] + $breakdown['overtimePay'];
$previewAfterLate = $previewGrossBase - $breakdown['lateDeduction'];

if ($previewAfterLate <= 0) {
    $previewSSS = 0;
    $previewPhilHealth = 0;
    $previewPagIbig = 0;
    $previewTax = 0;
    $previewNetNoBonus = 0;
} else {
    $previewSSS = calculateSSS($previewAfterLate);
    $previewPhilHealth = calculatePhilHealth($previewAfterLate);
    $previewPagIbig = calculatePagIbig($previewAfterLate);
    $previewTaxableIncome = $previewAfterLate - $previewSSS - $previewPhilHealth - $previewPagIbig;
    $previewTax = calculateWithholdingTax($previewTaxableIncome);
    $previewNetNoBonus = $previewTaxableIncome - $previewTax;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payroll System</title>
    <link rel="stylesheet" type="text/css" href="../design/sahodPage.css">
</head>
<body>
<div class="payroll-container">
    <div class="payroll-header">
        <h2>Payroll</h2>
        <form action="employerDashboard.php" method="POST">
            <button type="submit" name="logout_btn" class="btn btn-secondary">Back</button>
        </form>
    </div>
    <div class="payroll-columns">
        <div class="form-section column-attendance">
            <h2>Monthly Attendance</h2>

            <form method="GET" action="sahodPage.php" class="header-actions">
                <input type="hidden" name="emp_id" value="<?= htmlspecialchars($found['emp_id']) ?>">
                <input type="month" name="month" value="<?= htmlspecialchars($selectedMonth) ?>">
                <button type="submit" class="btn btn-primary">View</button>
            </form>

            <p>
                Days Present: <strong><?= $presentCount ?></strong> &nbsp;|&nbsp;
                Days Late: <strong><?= $lateCount ?></strong>
            </p>

            <table class="employee-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Hours Worked</th>
                        <th>Subtotal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceRecords)): ?>
                    <tr>
                        <td colspan="6">No attendance records for this month.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceRecords as $rec): 
                            $isLate = $rec['time_in'] && date('H:i:s', strtotime($rec['time_in'])) > $lateCutoff;
                            $hoursWorked = null;
                            $daySubtotal = null;
                            if ($rec['time_in'] && $rec['time_out']) {
                                $hoursWorked = (strtotime($rec['time_out']) - strtotime($rec['time_in'])) / 3600;
                                $daySubtotal = $hoursWorked * $hourlyRate;
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($rec['log_date']) ?></td>
                            <td><?= $rec['time_in'] ? htmlspecialchars($rec['time_in']) : '—' ?></td>
                            <td><?= $rec['time_out'] ? htmlspecialchars($rec['time_out']) : '—' ?></td>
                            <td><?= $hoursWorked !== null ? number_format($hoursWorked, 2) . ' hrs' : '—' ?></td>
                            <td><?= $daySubtotal !== null ? '₱' . number_format($daySubtotal, 2) : '—' ?></td>
                            <td><?= $isLate ? '<span class="badge-late">Late</span>' : '<span class="badge-ontime">On Time</span>' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <p>Total Hours This Month: <strong><?= number_format($totalHoursDisplay, 2) ?> hrs</strong></p>
        </div>

        <div class="column-payroll">
            <table class="employee-table">
                <tr><th>ID</th><td><?= htmlspecialchars($found['emp_id']) ?></td></tr>
                <tr><th>Name</th><td><?= htmlspecialchars($found['name']) ?></td></tr>
                <tr><th>Position</th><td><?= htmlspecialchars($found['position']) ?></td></tr>
                <tr><th>Hourly Rate</th><td>₱<?= number_format($hourlyRate, 2) ?></td></tr>
                <tr><th>Shift Start</th><td><?= htmlspecialchars($shift_start)?></td></tr>
                <tr><th>Shift End</th><td><?= htmlspecialchars($shift_end)?></td></tr>
            </table>

            <div class="salary-preview">
    <h3>Salary Preview</h3>
    <p>Regular Hours: <strong><?= number_format($breakdown['regularHours'], 2) ?> hrs</strong> — ₱<?= number_format($breakdown['regularPay'], 2) ?></p>
    <p>Overtime Hours: <strong><?= number_format($breakdown['overtimeHours'], 2) ?> hrs</strong> (1.25x) — ₱<?= number_format($breakdown['overtimePay'], 2) ?></p>
    <p>Late Minutes: <strong><?= round($breakdown['lateMinutes']) ?> min</strong> — <span style="color:#dc3545;">−₱<?= number_format($breakdown['lateDeduction'], 2) ?></span></p>
    <p>Subtotal After Late: <strong>₱<?= number_format($previewAfterLate, 2) ?></strong></p>
    <hr>
    <p>SSS: <span style="color:#dc3545;">−₱<?= number_format($previewSSS, 2) ?></span></p>
    <p>PhilHealth: <span style="color:#dc3545;">−₱<?= number_format($previewPhilHealth, 2) ?></span></p>
    <p>Pag-IBIG: <span style="color:#dc3545;">−₱<?= number_format($previewPagIbig, 2) ?></span></p>
    <p>Withholding Tax: <span style="color:#dc3545;">−₱<?= number_format($previewTax, 2) ?></span></p>
    <p class="preview-note">Award bonus is added before deductions, once selected below.</p>
    <p style="font-size:1.1rem;"><strong>Estimated Net (before award): ₱<?= number_format($previewNetNoBonus, 2) ?></strong></p>
</div>

<div class="form-section">
    <h2>Payroll Computation</h2>
    <form action="../controller/crudcontroller.php" method="POST" onsubmit="return confirmCompute()">
        <input type="hidden" name="action" value="compute">
        <input type="hidden" name="emp_id" value="<?= htmlspecialchars($found['emp_id']) ?>">
        <input type="hidden" name="month" value="<?= htmlspecialchars($selectedMonth) ?>">

        <label for="award">Award:</label>
        <select name="award" id="award" required>
            <option value="">Select Award</option>
            <option value="No Award">No Award - ₱0.00</option>
            <option value="Employee Of The Month">Employee of the Month - ₱5,000.00</option>
            <option value="Team Player">Team Player - ₱2,000.00</option>
            <option value="Perfect Attendance">Perfect Attendance - ₱3,000.00</option>
        </select>

        <button type="submit" class="btn btn-primary">Compute</button>
    </form>
</div>

<script>
    function confirmCompute() {
    const regularPay = "<?= number_format($breakdown['regularPay'], 2) ?>";
    const overtimePay = "<?= number_format($breakdown['overtimePay'], 2) ?>";
    const lateDeduction = "<?= number_format($breakdown['lateDeduction'], 2) ?>";
    const award = document.getElementById('award').value;
    const empName = "<?= htmlspecialchars($found['name']) ?>";

    return confirm(
        "Confirm payroll for " + empName + ":\n\n" +
        "Regular Pay: ₱" + regularPay + "\n" +
        "Overtime Pay: ₱" + overtimePay + "\n" +
        "Late Deduction: -₱" + lateDeduction + "\n" +
        "Award: " + (award || "None selected") + "\n" +
        "(SSS, PhilHealth, Pag-IBIG, and withholding tax will be deducted after these)\n\n" +
        "Are you sure you want to deposit this salary?"
    );
}
</script>
        </div>
    </div>
</div>
</body>
</html>