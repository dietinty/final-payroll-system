<?php
$pendingCount = getPendingRequestCount();
$leaveRequests = getPendingLeaveRequests();
$salaryRequests = getPendingSalaryRequests();
?>

<a href="#notifModal" class="notif-bubble">
    <i class="fas fa-bell"></i>
    <?php if ($pendingCount > 0): ?>
        <span class="notif-badge"><?= $pendingCount ?></span>
    <?php endif; ?>
</a>

<div class="modal-overlay" id="notifModal">
    <div class="modal-box notif-modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3><i class="fas fa-bell"></i> Requests</h3>

        <h4>Leave Requests</h4>
        <?php if (empty($leaveRequests)): ?>
            <p>No pending leave requests.</p>
        <?php else: ?>
        <table class="employee-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Reason</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leaveRequests as $lr): ?>
                <tr>
                    <td><?= htmlspecialchars($lr['name']) ?></td>
                    <td><?= htmlspecialchars($lr['date_from']) ?></td>
                    <td><?= htmlspecialchars($lr['date_to']) ?></td>
                    <td><?= htmlspecialchars($lr['reason']) ?></td>
                    <td>
                        <form method="POST" action="../controller/crudcontroller.php" class="request-response-form">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($lr['id']) ?>">
                            <input type="text" name="admin_response" placeholder="Reason (optional)">
                            <button type="submit" name="action" value="approveLeave" class="btn btn-success btn-sm">Approve</button>
                            <button type="submit" name="action" value="denyLeave" class="btn btn-danger btn-sm">Deny</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <h4>Salary Requests</h4>
        <?php if (empty($salaryRequests)): ?>
            <p>No pending salary requests.</p>
        <?php else: ?>
        <table class="employee-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Reason</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($salaryRequests as $sr): ?>
                <tr>
                    <td><?= htmlspecialchars($sr['name']) ?></td>
                    <td><?= htmlspecialchars($sr['requestReason'] ?? '—') ?></td>
                    <td>
                        <form method="POST" action="../controller/crudcontroller.php" class="request-response-form">
                            <input type="hidden" name="emp_id" value="<?= htmlspecialchars($sr['emp_id']) ?>">
                            <input type="text" name="admin_response" placeholder="Reason (optional)">
                            <button type="submit" name="action" value="approveSalary" class="btn btn-success btn-sm">Approve</button>
                            <button type="submit" name="action" value="denySalary" class="btn btn-danger btn-sm">Deny</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>