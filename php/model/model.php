<?php
require_once "../dbcon/dbcon.php";

function addEmployee($emp_id, $password, $name, $position, $role, $status, $photoFile) {
    global $pdo;

    $photoPath = null;

    if ($photoFile && $photoFile['error'] === 0) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($photoFile['type'], $allowedTypes)) {
            $ext = pathinfo($photoFile['name'], PATHINFO_EXTENSION);
            $newFileName = 'emp_' . $emp_id . '_' . time() . '.' . $ext;
            $destination = '../uploads/employee_photos/' . $newFileName;

            if (move_uploaded_file($photoFile['tmp_name'], $destination)) {
                $photoPath = 'uploads/employee_photos/' . $newFileName;
            }
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO employee (emp_id, password, name, position, role, status, photo) VALUES (:emp_id, :password, :name, :position, :role, :status, :photo)");
        $stmt->execute(['emp_id' => $emp_id, 'password' => $password, 'name' => $name, 'position' => $position, 'role' => $role, 'status' => $status, 'photo' => $photoPath]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header('Location: ../view/employerDashboard.php?error=Employee ID already exists');
            exit();
        }
        throw $e;
    }
}

function updateEmployee($emp_id, $password, $name, $position, $role, $status, $photoFile = null) {
    global $pdo;

    $photoPath = null;

    if ($photoFile && $photoFile['error'] === 0) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($photoFile['type'], $allowedTypes)) {
            $ext = pathinfo($photoFile['name'], PATHINFO_EXTENSION);
            $newFileName = 'emp_' . $emp_id . '_' . time() . '.' . $ext;
            $destination = '../uploads/employee_photos/' . $newFileName;

            if (move_uploaded_file($photoFile['tmp_name'], $destination)) {
                $photoPath = 'uploads/employee_photos/' . $newFileName;
            }
        }
    }

    $fields = "name = :name, position = :position, role = :role, status = :status";
    $params = ['emp_id' => $emp_id, 'name' => $name, 'position' => $position, 'role' => $role, 'status' => $status];

    if (!empty($password)) {
        $fields .= ", password = :password";
        $params['password'] = $password;
    }

    if ($photoPath) {
        $fields .= ", photo = :photo";
        $params['photo'] = $photoPath;
    }

    $stmt = $pdo->prepare("UPDATE employee SET $fields WHERE emp_id = :emp_id");
    $stmt->execute($params);
}

function deleteEmployee($emp_id) {
    global $pdo;

    $stmt1 = $pdo->prepare("DELETE FROM attendance WHERE emp_id = :emp_id");
    $stmt1->execute(['emp_id' => $emp_id]);

    $stmt2 = $pdo->prepare("DELETE FROM payroll_history WHERE emp_id = :emp_id");
    $stmt2->execute(['emp_id' => $emp_id]);

    $stmt3 = $pdo->prepare("DELETE FROM ai_insights WHERE emp_id = :emp_id");
    $stmt3->execute(['emp_id' => $emp_id]);

    $stmt4 = $pdo->prepare("DELETE FROM leave_requests WHERE emp_id = :emp_id");
    $stmt4->execute(['emp_id' => $emp_id]);

    $stmt5 = $pdo->prepare("DELETE FROM employee WHERE emp_id = :emp_id");
    $stmt5->execute(['emp_id' => $emp_id]);
}

function calculatePayrollBreakdown($emp_id, $yearMonth) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT position FROM employee WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt2 = $pdo->prepare("SELECT rate, shift_start, shift_end FROM job_positions WHERE job = :job");
    $stmt2->execute(['job' => $employee['position']]);
    $job = $stmt2->fetch(PDO::FETCH_ASSOC);

    $hourlyRate = $job['rate'];
    $shiftStart = $job['shift_start'];
    $shiftEnd = $job['shift_end'];
    $perMinuteRate = $hourlyRate / 60;

    $stmt3 = $pdo->prepare("
        SELECT log_date, time_in, time_out
        FROM attendance
        WHERE emp_id = :emp_id
        AND DATE_FORMAT(log_date, '%Y-%m') = :yearMonth
        AND time_in IS NOT NULL
        AND time_out IS NOT NULL
    ");
    $stmt3->execute(['emp_id' => $emp_id, 'yearMonth' => $yearMonth]);
    $records = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    $totalRegularHours = 0;
    $totalOvertimeHours = 0;
    $totalLateMinutes = 0;

    foreach ($records as $rec) {
        $shiftStartTs = strtotime($rec['log_date'] . ' ' . $shiftStart);
        $shiftEndTs   = strtotime($rec['log_date'] . ' ' . $shiftEnd);
        $timeInTs     = strtotime($rec['time_in']);
        $timeOutTs    = strtotime($rec['time_out']);

        // Late minutes: only if they clocked in after shift start
        if ($timeInTs > $shiftStartTs) {
            $totalLateMinutes += ($timeInTs - $shiftStartTs) / 60;
        }

        // Regular hours: time actually worked within shift window
        $regularStart = max($timeInTs, $shiftStartTs);
        $regularEnd = min($timeOutTs, $shiftEndTs);
        if ($regularEnd > $regularStart) {
            $totalRegularHours += ($regularEnd - $regularStart) / 3600;
        }

        // Overtime: time worked beyond shift end
        if ($timeOutTs > $shiftEndTs) {
            $overtimeStart = max($timeInTs, $shiftEndTs);
            $totalOvertimeHours += ($timeOutTs - $overtimeStart) / 3600;
        }
    }

    $regularPay = $totalRegularHours * $hourlyRate;
    $overtimePay = $totalOvertimeHours * $hourlyRate * 1.25;
    $lateDeduction = $totalLateMinutes * $perMinuteRate;

    return [
        'hourlyRate' => $hourlyRate,
        'regularHours' => $totalRegularHours,
        'regularPay' => $regularPay,
        'overtimeHours' => $totalOvertimeHours,
        'overtimePay' => $overtimePay,
        'lateMinutes' => $totalLateMinutes,
        'lateDeduction' => $lateDeduction,
    ];
}
function calculateSSS($monthlyGross) {
    // Simplified approximation of the SSS employee-share table (~4.5% of MSC, capped at 30,000 MSC)
    $msc = min($monthlyGross, 30000);
    $employeeShare = $msc * 0.045;
    return round(max($employeeShare, 180), 2); // 180 is the minimum bracket contribution
}

function calculatePhilHealth($monthlyGross) {
    // 2024 PhilHealth rate: 5% total premium, split evenly (2.5% employee share)
    // Salary floor 10,000, ceiling 100,000
    $base = max(min($monthlyGross, 100000), 10000);
    return round($base * 0.025, 2);
}

function calculatePagIbig($monthlyGross) {
    // Employee share: 1% if salary <= 1500, otherwise 2%, computed on a capped base of 10,000
    $base = min($monthlyGross, 10000);
    $rate = $monthlyGross <= 1500 ? 0.01 : 0.02;
    return round($base * $rate, 2);
}

function calculateWithholdingTax($taxableIncome) {
    // Simplified monthly BIR withholding table (TRAIN law brackets)
    if ($taxableIncome <= 20833) {
        return 0;
    } elseif ($taxableIncome <= 33332) {
        return round(($taxableIncome - 20833) * 0.15, 2);
    } elseif ($taxableIncome <= 66666) {
        return round(1875 + ($taxableIncome - 33333) * 0.20, 2);
    } elseif ($taxableIncome <= 166666) {
        return round(8541.80 + ($taxableIncome - 66667) * 0.25, 2);
    } elseif ($taxableIncome <= 666666) {
        return round(33541.80 + ($taxableIncome - 166667) * 0.30, 2);
    } else {
        return round(183541.80 + ($taxableIncome - 666667) * 0.35, 2);
    }
}

function computeSalary($emp_id, $yearMonth, $award) { 
    global $pdo;

    $breakdown = calculatePayrollBreakdown($emp_id, $yearMonth);

    $bonus = 0;
    switch ($award) {
        case 'Employee Of The Month':
            $bonus = 5000; 
            break;
        case 'Team Player':
            $bonus = 2000;
            break;
        case 'Perfect Attendance':
            $bonus = 3000;
            break;
        case 'No Award':
        default:
            $bonus = 0;
            break;
    }

    $grossPay = $breakdown['regularPay'] + $breakdown['overtimePay'] + $bonus;
    $afterLateDeduction = $grossPay - $breakdown['lateDeduction'];

    if ($afterLateDeduction <= 0) {
    $sssDeduction = 0;
    $philhealthDeduction = 0;
    $pagibigDeduction = 0;
    $taxAmount = 0;
    $taxableIncome = 0;
    $finalSalary = 0;
} else {
    $sssDeduction = calculateSSS($afterLateDeduction);
    $philhealthDeduction = calculatePhilHealth($afterLateDeduction);
    $pagibigDeduction = calculatePagIbig($afterLateDeduction);

    $taxableIncome = $afterLateDeduction - $sssDeduction - $philhealthDeduction - $pagibigDeduction;
    $taxAmount = calculateWithholdingTax($taxableIncome);

    $finalSalary = $taxableIncome - $taxAmount;
}

    $stmt4 = $pdo->prepare("UPDATE employee SET salary = :salary, didRequest = 'Payroll Deposited', currentIncentives = :award, salaryNotifSeen = 0 WHERE emp_id = :emp_id");
    $stmt4->execute(['salary' => $finalSalary, 'award' => $award, 'emp_id' => $emp_id]);

    $stmt5 = $pdo->prepare("
        INSERT INTO payroll_history 
        (emp_id, pay_month, total_hours, hourly_rate, base_pay, award, bonus, 
         late_minutes, late_deduction, overtime_hours, overtime_pay, gross_pay, 
         sss_deduction, philhealth_deduction, pagibig_deduction, tax_amount, final_salary)
        VALUES 
        (:emp_id, :pay_month, :total_hours, :hourly_rate, :base_pay, :award, :bonus,
         :late_minutes, :late_deduction, :overtime_hours, :overtime_pay, :gross_pay,
         :sss_deduction, :philhealth_deduction, :pagibig_deduction, :tax_amount, :final_salary)
    ");
    $stmt5->execute([
        'emp_id' => $emp_id,
        'pay_month' => $yearMonth,
        'total_hours' => $breakdown['regularHours'],
        'hourly_rate' => $breakdown['hourlyRate'],
        'base_pay' => $breakdown['regularPay'],
        'award' => $award,
        'bonus' => $bonus,
        'late_minutes' => round($breakdown['lateMinutes']),
        'late_deduction' => $breakdown['lateDeduction'],
        'overtime_hours' => $breakdown['overtimeHours'],
        'overtime_pay' => $breakdown['overtimePay'],
        'gross_pay' => $grossPay,
        'sss_deduction' => $sssDeduction,
        'philhealth_deduction' => $philhealthDeduction,
        'pagibig_deduction' => $pagibigDeduction,
        'tax_amount' => $taxAmount,
        'final_salary' => $finalSalary
    ]);
    
    return $finalSalary;
}

function getPayrollHistory($emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM payroll_history WHERE emp_id = :emp_id ORDER BY date_computed DESC");
    $stmt->execute(['emp_id' => $emp_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPayrollReceipt($id, $emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM payroll_history WHERE id = :id AND emp_id = :emp_id");
    $stmt->execute(['id' => $id, 'emp_id' => $emp_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function timeIn($emp_id) {
    global $pdo;
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE emp_id = :emp_id AND log_date = :log_date");
    $stmt->execute(['emp_id' => $emp_id, 'log_date' => $today]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing && $existing['time_in']) {
        return 'already_timed_in';
    }

    $stmt2 = $pdo->prepare("INSERT INTO attendance (emp_id, log_date, time_in) VALUES (:emp_id, :log_date, NOW())");
    $stmt2->execute(['emp_id' => $emp_id, 'log_date' => $today]);
    return 'success';
}

function timeOut($emp_id) {
    global $pdo;
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE emp_id = :emp_id AND log_date = :log_date");
    $stmt->execute(['emp_id' => $emp_id, 'log_date' => $today]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing || !$existing['time_in']) {
        return 'not_timed_in';
    }

    if ($existing['time_out']) {
        return 'already_timed_out';
    }

    $stmt2 = $pdo->prepare("UPDATE attendance SET time_out = NOW() WHERE emp_id = :emp_id AND log_date = :log_date");
    $stmt2->execute(['emp_id' => $emp_id, 'log_date' => $today]);
    return 'success';
}

function getTodayAttendance($emp_id) {
    global $pdo;
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE emp_id = :emp_id AND log_date = :log_date");
    $stmt->execute(['emp_id' => $emp_id, 'log_date' => $today]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAllAttendance($date = null) {
    global $pdo;
    if (!$date) {
        $date = date('Y-m-d');
    }

    $stmt = $pdo->prepare("
        SELECT e.emp_id, e.name, a.time_in, a.time_out
        FROM employee e
        LEFT JOIN attendance a ON e.emp_id = a.emp_id AND a.log_date = :log_date
        ORDER BY e.emp_id ASC
    ");
    $stmt->execute(['log_date' => $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getMonthlyAttendance($emp_id, $yearMonth) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT log_date, time_in, time_out
        FROM attendance
        WHERE emp_id = :emp_id
        AND DATE_FORMAT(log_date, '%Y-%m') = :yearMonth
        ORDER BY log_date ASC
    ");
    $stmt->execute(['emp_id' => $emp_id, 'yearMonth' => $yearMonth]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllPositions() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM job_positions ORDER BY job ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updatePositionRate($job, $rate) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE job_positions SET rate = :rate WHERE job = :job");
    $stmt->execute(['rate' => $rate, 'job' => $job]);
}

function updatePositionShift($job, $shiftStart, $shiftEnd) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE job_positions SET shift_start = :shift_start, shift_end = :shift_end WHERE job = :job");
    $stmt->execute(['shift_start' => $shiftStart, 'shift_end' => $shiftEnd, 'job' => $job]);
}

function addPosition($job, $rate, $shiftStart, $shiftEnd) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO job_positions (job, rate, shift_start, shift_end) VALUES (:job, :rate, :shift_start, :shift_end)");
        $stmt->execute(['job' => $job, 'rate' => $rate, 'shift_start' => $shiftStart, 'shift_end' => $shiftEnd]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header('Location: ../view/employerDashboard.php?error=That position already exists');
            exit();
        }
        throw $e;
    }
}

function requestSalary($emp_id, $reason) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE employee SET didRequest = 'Request Salary', requestReason = :reason WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id, 'reason' => $reason]);
}

function requestLeave($emp_id, $date_from, $date_to, $reason) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO leave_requests (emp_id, date_from, date_to, reason) VALUES (:emp_id, :date_from, :date_to, :reason)");
    $stmt->execute(['emp_id' => $emp_id, 'date_from' => $date_from, 'date_to' => $date_to, 'reason' => $reason]);
}

function getLeaveRequests($emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE emp_id = :emp_id ORDER BY date_requested DESC");
    $stmt->execute(['emp_id' => $emp_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPendingLeaveRequests() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT lr.*, e.name 
        FROM leave_requests lr
        JOIN employee e ON lr.emp_id = e.emp_id
        WHERE lr.status = 'Pending'
        ORDER BY lr.date_requested ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPendingSalaryRequests() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM employee WHERE didRequest = 'Request Salary'");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function respondToSalary($emp_id, $status, $adminResponse) {
    global $pdo;
    $newDidRequest = ($status === 'Approved') ? 'Salary Approved' : 'Salary Denied';
    $stmt = $pdo->prepare("UPDATE employee SET didRequest = :didRequest, adminResponse = :adminResponse, salaryNotifSeen = 0 WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id, 'didRequest' => $newDidRequest, 'adminResponse' => $adminResponse]);
}

function respondToLeave($id, $status, $adminResponse) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE leave_requests SET status = :status, admin_response = :admin_response, seen = 0, responded_at = NOW() WHERE id = :id");
    $stmt->execute(['id' => $id, 'status' => $status, 'admin_response' => $adminResponse]);

    if ($status === 'Approved') {
        $stmt2 = $pdo->prepare("SELECT emp_id FROM leave_requests WHERE id = :id");
        $stmt2->execute(['id' => $id]);
        $leave = $stmt2->fetch(PDO::FETCH_ASSOC);

        $stmt3 = $pdo->prepare("UPDATE employee SET status = 'On Leave' WHERE emp_id = :emp_id");
        $stmt3->execute(['emp_id' => $leave['emp_id']]);
    }
}   

function dismissLeaveNotif($id, $emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE leave_requests SET seen = 1 WHERE id = :id AND emp_id = :emp_id");
    $stmt->execute(['id' => $id, 'emp_id' => $emp_id]);
}

function dismissSalaryNotif($emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE employee SET salaryNotifSeen = 1 WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id]);
}
function getPendingRequestCount() {
    global $pdo;
    $stmt1 = $pdo->query("SELECT COUNT(*) AS cnt FROM leave_requests WHERE status = 'Pending'");
    $leaveCount = $stmt1->fetch(PDO::FETCH_ASSOC)['cnt'];

    $stmt2 = $pdo->query("SELECT COUNT(*) AS cnt FROM employee WHERE didRequest = 'Request Salary'");
    $salaryCount = $stmt2->fetch(PDO::FETCH_ASSOC)['cnt'];

    return $leaveCount + $salaryCount;
}

function getEmployeeNotifications($emp_id) {
    global $pdo;
    $notifications = [];

    $stmt = $pdo->prepare("SELECT didRequest, adminResponse, salaryNotifSeen FROM employee WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id]);
    $emp = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($emp['salaryNotifSeen'] == 0 && in_array($emp['didRequest'], ['Salary Approved', 'Salary Denied', 'Payroll Deposited'])) {
        $notifications[] = [
            'type' => 'salary',
            'id' => null,
            'message' => $emp['didRequest'] . ($emp['adminResponse'] ? ': ' . $emp['adminResponse'] : '')
        ];
    }

    $stmt2 = $pdo->prepare("SELECT * FROM leave_requests WHERE emp_id = :emp_id AND status != 'Pending' AND seen = 0 ORDER BY date_requested DESC");
    $stmt2->execute(['emp_id' => $emp_id]);
    $leaves = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    foreach ($leaves as $leave) {
        $notifications[] = [
            'type' => 'leave',
            'id' => $leave['id'],
            'message' => "Leave ({$leave['date_from']} to {$leave['date_to']}): {$leave['status']}" . ($leave['admin_response'] ? ' — ' . $leave['admin_response'] : '')
        ];
    }

    $stmt3 = $pdo->prepare("SELECT * FROM ai_insights WHERE emp_id = :emp_id AND seen = 0 ORDER BY generated_at DESC");
    $stmt3->execute(['emp_id' => $emp_id]);
    $insights = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    foreach ($insights as $ins) {
        $notifications[] = [
            'type' => 'ai_' . $ins['insight_type'],
            'id' => $ins['id'],
            'message' => $ins['message']
        ];
    }
    return $notifications;


}

require_once "../config/apiconfig.php";

function getAttendanceStats($emp_id, $yearMonth) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT position FROM employee WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt2 = $pdo->prepare("SELECT shift_start, shift_end FROM job_positions WHERE job = :job");
    $stmt2->execute(['job' => $employee['position']]);
    $job = $stmt2->fetch(PDO::FETCH_ASSOC);
    if (!$job) {
        return null; // no matching position/shift data (e.g. Admin accounts)
    }

    $shiftStart = $job['shift_start'];
    $shiftEnd = $job['shift_end'];
    $shiftHours = (strtotime($shiftEnd) - strtotime($shiftStart)) / 3600;

    $stmt3 = $pdo->prepare("
        SELECT log_date, time_in, time_out 
        FROM attendance 
        WHERE emp_id = :emp_id 
        AND DATE_FORMAT(log_date, '%Y-%m') = :yearMonth 
        AND time_in IS NOT NULL
    ");
    $stmt3->execute(['emp_id' => $emp_id, 'yearMonth' => $yearMonth]);
    $records = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    $lateCount = 0;
    $presentDays = 0;
    $totalRegularHours = 0;
    $totalOvertimeHours = 0;

    foreach ($records as $rec) {
        $presentDays++;
        $shiftStartTs = strtotime($rec['log_date'] . ' ' . $shiftStart);
        $shiftEndTs = strtotime($rec['log_date'] . ' ' . $shiftEnd);
        $timeInTs = strtotime($rec['time_in']);

        if ($timeInTs > $shiftStartTs) {
            $lateCount++;
        }

        if ($rec['time_out']) {
            $timeOutTs = strtotime($rec['time_out']);
            $regularStart = max($timeInTs, $shiftStartTs);
            $regularEnd = min($timeOutTs, $shiftEndTs);
            if ($regularEnd > $regularStart) {
                $totalRegularHours += ($regularEnd - $regularStart) / 3600;
            }
            if ($timeOutTs > $shiftEndTs) {
                $overtimeStart = max($timeInTs, $shiftEndTs);
                $totalOvertimeHours += ($timeOutTs - $overtimeStart) / 3600;
            }
        }
    }

    $expectedHours = $presentDays * $shiftHours;
    $undertimeHours = max($expectedHours - $totalRegularHours, 0);

    return [
        'lateCount' => $lateCount,
        'presentDays' => $presentDays,
        'shiftHours' => $shiftHours,
        'totalRegularHours' => $totalRegularHours,
        'totalOvertimeHours' => $totalOvertimeHours,
        'expectedHours' => $expectedHours,
        'undertimeHours' => $undertimeHours,
    ];
}

function checkAndGenerateInsights($emp_id) {
    global $pdo;
    $yearMonth = date('Y-m');
    $stats = getAttendanceStats($emp_id, $yearMonth);

    if (!$stats) {
        return;
    }

    $empStmt = $pdo->prepare("SELECT name FROM employee WHERE emp_id = :emp_id");
    $empStmt->execute(['emp_id' => $emp_id]);
    $name = $empStmt->fetch(PDO::FETCH_ASSOC)['name'];

    if ($stats['lateCount'] >= 3) {
        generateInsightIfNeeded($emp_id, $yearMonth, 'late', $stats, $name);
    }

    if ($stats['presentDays'] >= 5 && $stats['undertimeHours'] >= ($stats['expectedHours'] * 0.2)) {
        generateInsightIfNeeded($emp_id, $yearMonth, 'undertime', $stats, $name);
    }

    if ($stats['totalOvertimeHours'] >= 10) {
        generateInsightIfNeeded($emp_id, $yearMonth, 'overtime', $stats, $name);
    }
}

function generateInsightIfNeeded($emp_id, $yearMonth, $type, $stats, $name) {
    global $pdo;

    $check = $pdo->prepare("SELECT id FROM ai_insights WHERE emp_id = :emp_id AND insight_month = :m AND insight_type = :t");
    $check->execute(['emp_id' => $emp_id, 'm' => $yearMonth, 't' => $type]);
    if ($check->fetch()) {
        return; // already generated this month, don't call the API again
    }

    $message = callGroqForInsight($type, $stats, $name);
    if (!$message) {
        return; // API failed, don't save a broken row
    }

    $ins = $pdo->prepare("INSERT INTO ai_insights (emp_id, insight_month, insight_type, message) VALUES (:emp_id, :m, :t, :msg)");
    $ins->execute(['emp_id' => $emp_id, 'm' => $yearMonth, 't' => $type, 'msg' => $message]);
}

function callGroqForInsight($type, $stats, $name) {
    $prompts = [
        'late' => "The employee {$name} has been late {$stats['lateCount']} times this month out of {$stats['presentDays']} days present. Write a short, warm but direct message (3-4 sentences) speaking to them by name. Mention that repeated lateness could lead to disciplinary action if it continues, and give 2 practical suggestions to help them arrive on time. Be encouraging, not scolding.",
        'undertime' => "The employee {$name} has worked {$stats['totalRegularHours']} hours out of an expected {$stats['expectedHours']} hours this month, based on {$stats['presentDays']} days present. Write a short, friendly message (3-4 sentences) noting this gap, gently asking if there's a reason (schedule conflict, workload issue) and suggesting they talk to their supervisor if needed.",
        'overtime' => "The employee {$name} has worked {$stats['totalOvertimeHours']} hours of overtime this month. Write a short, caring message (3-4 sentences) checking in on their wellbeing, acknowledging their effort, and gently suggesting they discuss workload balance with their supervisor to avoid burnout."
    ];

    $payload = [
        'model' => GROQ_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => 'You are a supportive HR assistant writing short, personal messages to employees about their attendance. Keep responses to 3-4 sentences, no headers or bullet points, just plain warm text.'],
            ['role' => 'user', 'content' => $prompts[$type]]
        ]
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROQ_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return null;
    }

    $data = json_decode($response, true);
    return $data['choices'][0]['message']['content'] ?? null;
}

function dismissInsight($id, $emp_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE ai_insights SET seen = 1 WHERE id = :id AND emp_id = :emp_id");
    $stmt->execute(['id' => $id, 'emp_id' => $emp_id]);
}

function getRecentActivities($limit = 8) {
    global $pdo;

    $stmt = $pdo->prepare("
        (SELECT a.emp_id, e.name, 'Clocked In' AS activity, a.time_in AS activity_time
         FROM attendance a
         JOIN employee e ON a.emp_id = e.emp_id
         WHERE a.time_in IS NOT NULL
         ORDER BY a.time_in DESC LIMIT 10)
        UNION ALL
        (SELECT p.emp_id, e.name, 'Payroll Deposited' AS activity, p.date_computed AS activity_time
         FROM payroll_history p
         JOIN employee e ON p.emp_id = e.emp_id
         ORDER BY p.date_computed DESC LIMIT 10)
        UNION ALL
        (SELECT lr.emp_id, e.name, CONCAT('Leave ', lr.status) AS activity, lr.responded_at AS activity_time
         FROM leave_requests lr
         JOIN employee e ON lr.emp_id = e.emp_id
         WHERE lr.responded_at IS NOT NULL
         ORDER BY lr.responded_at DESC LIMIT 10)
        UNION ALL
        (SELECT emp_id, name, 'Employee Added' AS activity, created_at AS activity_time
         FROM employee
         ORDER BY created_at DESC LIMIT 10)
        ORDER BY activity_time DESC
        LIMIT :lim
    ");
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLatestAnnouncement() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 1");
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function postAnnouncement($message) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO announcements (message) VALUES (:message)");
    $stmt->execute(['message' => $message]);
}

function getAttendanceSummary($emp_id) {
    $yearMonth = date('Y-m');
    $stats = getAttendanceStats($emp_id, $yearMonth);

    if (!$stats) {
        return null; // e.g. Admin accounts with no shift data
    }

    // Count weekdays (Mon-Fri) elapsed so far this month, as the "expected working days" baseline
    $today = new DateTime();
    $cursor = new DateTime(date('Y-m-01'));
    $weekdaysSoFar = 0;

    while ($cursor <= $today) {
        $dayOfWeek = (int)$cursor->format('N'); // 1 = Monday ... 7 = Sunday
        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            $weekdaysSoFar++;
        }
        $cursor->modify('+1 day');
    }

    $absentDays = max($weekdaysSoFar - $stats['presentDays'], 0);

    return [
        'presentDays'   => $stats['presentDays'],
        'lateDays'      => $stats['lateCount'],
        'absentDays'    => $absentDays,
        'overtimeHours' => round($stats['totalOvertimeHours'], 1),
    ];
}

function getTodaySchedule($emp_id) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT position FROM employee WHERE emp_id = :emp_id");
    $stmt->execute(['emp_id' => $emp_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt2 = $pdo->prepare("SELECT shift_start, shift_end FROM job_positions WHERE job = :job");
    $stmt2->execute(['job' => $employee['position']]);
    $job = $stmt2->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        return null; // no shift data (e.g. Admin accounts)
    }

    $today = getTodayAttendance($emp_id);

    if (!$today || !$today['time_in']) {
        $status = 'Not Clocked In';
        $statusClass = 'status-pending';
    } else {
        $shiftStartTs = strtotime(date('Y-m-d') . ' ' . $job['shift_start']);
        $timeInTs = strtotime($today['time_in']);
        if ($timeInTs > $shiftStartTs) {
            $status = 'Late';
            $statusClass = 'status-late';
        } else {
            $status = 'On Time';
            $statusClass = 'status-ontime';
        }
    }

    return [
        'position'    => $employee['position'],
        'shift_start' => $job['shift_start'],
        'shift_end'   => $job['shift_end'],
        'status'      => $status,
        'statusClass' => $statusClass,
    ];
}

function getWeekAttendance($emp_id) {
    global $pdo;

    $monday = new DateTime('monday this week');
    $today = new DateTime(date('Y-m-d'));
    $days = [];

    for ($i = 0; $i < 7; $i++) {
        $date = clone $monday;
        $date->modify("+$i days");
        $dateStr = $date->format('Y-m-d');
        $dayOfWeek = (int)$date->format('N'); // 1=Mon ... 7=Sun

        if ($dayOfWeek >= 6) {
            $days[] = ['label' => $date->format('D'), 'status' => 'Off'];
            continue;
        }

        if ($date > $today) {
            $days[] = ['label' => $date->format('D'), 'status' => 'Upcoming'];
            continue;
        }

        $stmt = $pdo->prepare("SELECT time_in FROM attendance WHERE emp_id = :emp_id AND log_date = :log_date");
        $stmt->execute(['emp_id' => $emp_id, 'log_date' => $dateStr]);
        $rec = $stmt->fetch(PDO::FETCH_ASSOC);

        $days[] = [
            'label'  => $date->format('D'),
            'status' => ($rec && $rec['time_in']) ? 'Present' : 'Absent'
        ];
    }

    return $days;
}

?>

