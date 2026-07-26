<?php
session_start();

require_once '../dbcon/dbcon.php';
require_once '../model/model.php';
include 'employerNotifWidget.php';
$xml = new DOMDocument();

if (!@$xml->load('http://localhost/php/view/employerXML.php')) {
    die("Failed to load employee data. Check your employer.php path.");
}

$allEmployeeNodes = $xml->getElementsByTagName('employee');

$allEmployees = [];

foreach ($allEmployeeNodes as $emp) {
    $emp_id = $emp->getElementsByTagName('emp_id')->item(0)->nodeValue;
    $role   = $emp->getElementsByTagName('role')->item(0)->nodeValue;

    if ($role === 'Admin') {
        continue; 
    }

    $allEmployees[] = [
        'emp_id'      => $emp_id,
        'name'        => $emp->getElementsByTagName('name')->item(0)->nodeValue,
        'position'    => $emp->getElementsByTagName('position')->item(0)->nodeValue,
        'role'        => $role,
        'salary'      => $emp->getElementsByTagName('salary')->item(0)->nodeValue,
        'didRequest'  => $emp->getElementsByTagName('didRequest')->item(0)->nodeValue,
        'status'      => $emp->getElementsByTagName('status')->item(0)->nodeValue,
        'photo'       => $emp->getElementsByTagName('photo')->item(0)->nodeValue ?? '',
    ];
}

$perPage = 5;
$totalEmployees = count($allEmployees);
$totalPages = max(1, ceil($totalEmployees / $perPage));

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$start = ($page - 1) * $perPage;
$end = min($start + $perPage, $totalEmployees);

$positions = getAllPositions();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Employer Dashboard</title>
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
    <h2>Employee List</h2>
    <div class="header-actions">
        <a href="#announcementModal" class="btn btn-primary"><i class="fas fa-bullhorn"></i> Post Announcement</a>
        <a href="#addModal" class="btn btn-success">Add Employee</a>
        <a href="#updateModal" class="btn btn-warning">Update Employee</a>
        <a href="#ratesModal" class="btn btn-primary">Manage Rates</a>
    </div>
</div>

<?php if (isset($_GET['error'])): ?>
    <div class="alert-banner">
        <?= htmlspecialchars($_GET['error']) ?>
        <a href="employerDashboard.php" class="alert-close">&times;</a>
    </div>
<?php endif; ?>

<table class="employee-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Position</th>
            <th>Role</th>
            <th>Status</th>
            <th>Payout</th>
            <th>Delete</th>
            <th>Current Salary</th>
            <th>Salary Status</th>
        </tr>
    </thead>
    <tbody>
    <?php for ($i = $start; $i < $end; $i++): 
        $emp = $allEmployees[$i];
    ?>  
    <tr>
        <td>
    <div class="emp-id-photo">
        <?php if (!empty($emp['photo'])): ?>
            <img src="../<?= htmlspecialchars($emp['photo']) ?>" alt="" class="emp-photo-thumb">
        <?php else: ?>
            <div class="emp-photo-placeholder"><i class="fas fa-user"></i></div>
        <?php endif; ?>
        <span><?= htmlspecialchars($emp['emp_id']) ?></span>
    </div>
        </td>
        <td><?= htmlspecialchars($emp['name']) ?></td>
        <td><?= htmlspecialchars($emp['position']) ?></td>
        <td><?= htmlspecialchars($emp['role']) ?></td>
        <td><?= htmlspecialchars($emp['status']) ?></td>
        <td>
            <form method="POST" action="sahodpage.php">
                <input type="hidden" name="emp_id" value="<?= htmlspecialchars($emp['emp_id']) ?>">
                <button type="submit" class="btn btn-primary">Deposit Salary</button>
            </form>
        </td>
        <td>
            <form method="POST" action="../controller/crudcontroller.php">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="emp_id" value="<?= htmlspecialchars($emp['emp_id']) ?>">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </td>
        <td>₱<?= htmlspecialchars($emp['salary']) ?></td>
        <td><?= htmlspecialchars($emp['didRequest']) ?></td>
    </tr>   
    <?php endfor; ?>
</tbody>
</table>

<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>" class="btn btn-secondary">&laquo; Prev</a>
    <?php endif; ?>

    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?page=<?= $p ?>" class="btn <?= $p == $page ? 'btn-primary' : 'btn-secondary' ?>"><?= $p ?></a>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?>" class="btn btn-secondary">Next &raquo;</a>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="announcementModal">
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3><i class="fas fa-bullhorn"></i> Post Announcement</h3>
        <form action="../controller/crudcontroller.php" method="POST">
            <input type="hidden" name="action" value="postAnnouncement">

            <label for="message">Message:</label>
            <textarea id="message" name="message" rows="4" required></textarea>

            <button type="submit" class="btn btn-success">Post</button>
        </form>
    </div>
</div>
<div class="modal-overlay" id="addModal">
    
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h2>Add Employee</h2>
        <form action="../controller/crudcontroller.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="add">

    <label for="emp_id">Employee ID:</label>
    <input type="text" id="emp_id" name="emp_id" required>

    <label for="password">Password:</label>
    <input type="text" id="password" name="password" required>

    <label for="name">Name:</label>
    <input type="text" id="name" name="name" required>

    <label for="photo">Photo (optional):</label>
    <input type="file" id="photo" name="photo" accept="image/*">

    <label for="position">Position:</label>
    <select id="position" name="position" required>
        <option value="">-- Select Position --</option>
        <?php foreach ($positions as $pos): ?>
            <option value="<?= htmlspecialchars($pos['job']) ?>"><?= htmlspecialchars($pos['job']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="role">Role:</label>
    <select id="role" name="role" required>
        <option value="">-- Select Role --</option>
        <option value="Employee">Employee</option>
        <option value="Admin">Admin</option>
    </select>
    <label for="status">Status:</label>
    <select id="status" name="status" required>
        <option value="">-- Select Status --</option>
        <option value="Active">Active</option>
        <option value="On Leave">On Leave</option>
    </select>

    <button type="submit" class="btn btn-success">Add Employee</button>
</form>
    </div>
</div>

<div class="modal-overlay" id="updateModal">
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3>Update Employee</h3>
        <form action="../controller/crudcontroller.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update">

            <label for="update_emp_id">Employee ID:</label>
            <input type="text" id="update_emp_id" name="emp_id" required>

            <label for="update_password">Password:</label>
            <input type="text" id="update_password" name="password" placeholder="Leave blank if you wish to keep the old one">

            <label for="update_name">Name:</label>
            <input type="text" id="update_name" name="name" required>

            <label for="update_photo">Photo (optional):</label>
            <input type="file" id="update_photo" name="photo" accept="image/*">
            <small style="display:block; margin-bottom:12px; color:#6c757d;">Leave blank to keep the current photo</small>

            <label for="update_position">Position:</label>
            <select id="update_position" name="position" required>
                <option value="">-- Select Position --</option>
                <?php foreach ($positions as $pos): ?>
                    <option value="<?= htmlspecialchars($pos['job']) ?>"><?= htmlspecialchars($pos['job']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="update_role">Role:</label>
            <select id="update_role" name="role" required>
                <option value="">-- Select Role --</option>
                <option value="Employee">Employee</option>
                <option value="Admin">Admin</option>
            </select>

            <label for="update_status">Status:</label>
            <select id="update_status" name="status" required>
                <option value="">-- Select Status --</option>
                <option value="Active">Active</option>
                <option value="On Leave">On Leave</option>
            </select>

            <button type="submit" class="btn btn-warning">Update Employee</button>
        </form>
    </div>
</div>

<div class="modal-overlay" id="ratesModal">
    <div class="modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3>Manage Job Rates</h3>

        <table class="employee-table">
    <thead>
        <tr>
            <th>Position</th>
            <th>Rate</th>
            <th>Shift</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($positions as $pos): ?>
        <tr>
            <td><?= htmlspecialchars($pos['job']) ?></td>
            <td>
                <form method="POST" action="../controller/crudcontroller.php" class="rate-form">
                    <input type="hidden" name="action" value="updateRate">
                    <input type="hidden" name="job" value="<?= htmlspecialchars($pos['job']) ?>">
                    <input type="number" step="0.01" name="rate" value="<?= htmlspecialchars($pos['rate']) ?>" required>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                </form>
            </td>
            <td>
                <form method="POST" action="../controller/crudcontroller.php" class="rate-form">
                    <input type="hidden" name="action" value="updateShift">
                    <input type="hidden" name="job" value="<?= htmlspecialchars($pos['job']) ?>">
             <div class="shift-range">
                <input type="time" name="shift_start" value="<?= htmlspecialchars($pos['shift_start']) ?>" required>
                <span class="shift-to">to</span>
                <input type="time" name="shift_end" value="<?= htmlspecialchars($pos['shift_end']) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Update</button>
    </form>
</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

        <h3>Add New Position</h3>
<form method="POST" action="../controller/crudcontroller.php">
    <input type="hidden" name="action" value="addPosition">

    <label for="newJob">Position Name:</label>
    <input type="text" id="newJob" name="job" required>

    <label for="newRate">Hourly Rate:</label>
    <input type="number" step="0.01" id="newRate" name="rate" required>

    <label for="newShiftStart">Shift Start:</label>
    <input type="time" id="newShiftStart" name="shift_start" required>

    <label for="newShiftEnd">Shift End:</label>
    <input type="time" id="newShiftEnd" name="shift_end" required>

    <button type="submit" class="btn btn-success">Add Position</button>
</form>
    </div>
</div>

<?php include 'chatWidget.php';?>

</body>
</html>