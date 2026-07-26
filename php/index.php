<!DOCTYPE html>
<html>
<head>
    <title>Payroll System Login Page</title>
    <link rel="stylesheet" type="text/css" href="../design/login.css">
</head>
<body>
    <div class="login-container">
        <h1>Payroll System</h1>

        <?php if (isset($_GET['clock_success'])): ?>
            <p class="clock-msg success"><?= htmlspecialchars($_GET['clock_success']) ?></p>
        <?php endif; ?>
        <?php if (isset($_GET['clock_error'])): ?>
            <p class="clock-msg error"><?= htmlspecialchars($_GET['clock_error']) ?></p>
        <?php endif; ?>

        <form action="../controller/controller.php" method="POST">
            <label for="emp_id">Employee Number</label>
            <input type="text" name="emp_id" id="emp_id" placeholder="Enter your employee number" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Enter your password" required>

            <button type="submit">Login</button>
        </form>

        <hr>

<h2>Quick Time In / Time Out</h2>
<form action="../controller/crudcontroller.php" method="POST">
    <label for="kiosk_emp_id">Employee Number</label>
    <input type="text" name="emp_id" id="kiosk_emp_id" placeholder="Enter your employee number" required>

    <div class="kiosk-buttons">
        <button type="submit" name="action" value="timein" class="btn-timein">Time In</button>
        <button type="submit" name="action" value="timeout" class="btn-timeout">Time Out</button>
    </div>
</form>
    </div>
</body>
</html>