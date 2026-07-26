<?php
checkAndGenerateInsights($_SESSION['emp_id']);
$empNotifications = getEmployeeNotifications($_SESSION['emp_id']);
$empNotifCount = count($empNotifications);
?>

<a href="#empNotifModal" class="notif-bubble">
    <i class="fas fa-bell"></i>
    <?php if ($empNotifCount > 0): ?>
        <span class="notif-badge"><?= $empNotifCount ?></span>
    <?php endif; ?>
</a>

<div class="modal-overlay" id="empNotifModal">
    <div class="modal-box notif-modal-box">
        <a href="#" class="modal-close">&times;</a>
        <h3><i class="fas fa-bell"></i> Your Updates</h3>

        <?php if (empty($empNotifications)): ?>
            <p>No updates yet.</p>
        <?php else: ?>
            <?php foreach ($empNotifications as $notif): 
                $icon = 'fa-info-circle';
                if ($notif['type'] === 'salary') $icon = 'fa-hand-holding-usd';
                if ($notif['type'] === 'leave') $icon = 'fa-calendar-check';
                if ($notif['type'] === 'ai_late') $icon = 'fa-clock';
                if ($notif['type'] === 'ai_undertime') $icon = 'fa-hourglass-half';
                if ($notif['type'] === 'ai_overtime') $icon = 'fa-battery-full';
            ?>
                <div class="notif-item">
                    <i class="fas <?= $icon ?>"></i>
                    <span class="notif-item-text"><?= htmlspecialchars($notif['message']) ?></span>
                    <form method="POST" action="../controller/crudcontroller.php" class="notif-dismiss-form">
                        <?php if ($notif['type'] === 'salary'): ?>
                            <input type="hidden" name="action" value="dismissSalaryNotif">
                        <?php elseif ($notif['type'] === 'leave'): ?>
                            <input type="hidden" name="action" value="dismissLeaveNotif">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($notif['id']) ?>">
                        <?php else: ?>
                            <input type="hidden" name="action" value="dismissInsight">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($notif['id']) ?>">
                        <?php endif; ?>
                        <button type="submit" class="notif-dismiss-btn" title="Dismiss">&times;</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>