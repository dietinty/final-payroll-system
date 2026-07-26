<?php
session_start();
require_once '../dbcon/dbcon.php';
require_once '../model/model.php';
$xml = new DOMDocument();
$recentActivities = getRecentActivities(8);
$pendingLeaves = getPendingLeaveRequests();

if (!$xml->load('http://localhost/php/view/employerXML.php')) {
    die("Failed to load employee data.");
}

$employees = $xml->getElementsByTagName('employee');

$total = 0;
$active = 0;
$onLeave = 0;

foreach ($employees as $emp) {
    $total++;
    $status = $emp->getElementsByTagName('status')->item(0)->nodeValue;
    if ($status === 'Active') {
        $active++;
    } elseif ($status === 'On Leave') {
        $onLeave++;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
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
    <a href="home.php" class="active"><i class="fas fa-home"></i> Home</a>
    <a href="employerDashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="attendanceDashboard.php"><i class="fas fa-calendar-check"></i> Attendance</a>
    <form action="../controller/logout.php" method="POST" class="sidebar-logout" onsubmit="return confirmLogout()">
        <button type="submit" name="logout_btn" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Log Out</button>
    </form>
</nav>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1><i class="fas fa-home"></i> Home</h1>
        <span class="header-subtitle">Welcome back, Admin</span>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-users stat-icon"></i>
            <h3><?= $total ?></h3>
            <p>Total Employees</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-check stat-icon"></i>
            <h3><?= $active ?></h3>
            <p>Active</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-clock stat-icon"></i>
            <h3><?= $onLeave ?></h3>
            <p>On Leave</p>
        </div>
    </div>
    <div class="home-columns">
    <div class="card">
        <h3><i class="fas fa-clock-rotate-left"></i> Recent Activities</h3>
        <?php if (empty($recentActivities)): ?>
            <p>No recent activity.</p>
        <?php else: ?>
            <ul class="activity-feed">
                <?php foreach ($recentActivities as $act): ?>
                <li>
                    <span class="activity-emp"><?= htmlspecialchars($act['name']) ?></span>
                    <span class="activity-desc"><?= htmlspecialchars($act['activity']) ?></span>
                    <span class="activity-time"><?= date('M j, g:i A', strtotime($act['activity_time'])) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3><i class="fas fa-calendar-times"></i> Pending Leave Requests</h3>
        <?php if (empty($pendingLeaves)): ?>
            <p>No pending leave requests.</p>
        <?php else: ?>
            <?php foreach ($pendingLeaves as $lr): ?>
            <div class="pending-leave-item">
                <div class="pending-leave-info">
                    <strong><?= htmlspecialchars($lr['name']) ?></strong>
                    <span><?= htmlspecialchars($lr['date_from']) ?> to <?= htmlspecialchars($lr['date_to']) ?></span>
                    <span class="pending-leave-reason"><?= htmlspecialchars($lr['reason']) ?></span>
                </div>
                <form method="POST" action="../controller/crudcontroller.php" class="pending-leave-actions">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($lr['id']) ?>">
                    <input type="text" name="admin_response" placeholder="Reason (optional)">
                    <button type="submit" name="action" value="approveLeave" class="btn btn-success btn-sm">Approve</button>
                    <button type="submit" name="action" value="denyLeave" class="btn btn-danger btn-sm">Deny</button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</div>

<?php include 'chatWidget.php';
include 'employerNotifWidget.php';
?>

</body>
</html>