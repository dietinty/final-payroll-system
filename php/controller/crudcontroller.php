<?php
session_start();
require_once '../model/model.php';

if (!isset($_POST['action'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'Admin') {
        header('Location: ../view/employerDashboard.php');
    } else {
        header('Location: ../view/employee.php');
    }
    exit();
}

switch ($_POST['action']) {
    case 'add':
        addEmployee(
            $_POST['emp_id'],
            $_POST['password'],
            $_POST['name'],
            $_POST['position'],
            $_POST['role'],
            $_POST['status'],
            $_FILES['photo'] ?? null
        );
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'update':
        updateEmployee(
            $_POST['emp_id'],
            $_POST['password'],
            $_POST['name'],
            $_POST['position'],
            $_POST['role'],
            $_POST['status'],
            $_FILES['photo'] ?? null
        );
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'delete':
        deleteEmployee($_POST['emp_id']);
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'compute':
        computeSalary(
            $_POST['emp_id'],
            $_POST['month'],
            $_POST['award']
        );
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'requestSalary':
        requestSalary(
            $_POST['emp_id'], 
            $_POST['reason']
        );
        header('Location: ../view/employee.php');
        exit();

    case 'requestLeave':
        requestLeave(
            $_POST['emp_id'], 
            $_POST['date_from'], 
            $_POST['date_to'], 
            $_POST['reason']
        );
        header('Location: ../view/employee.php');
        exit();

    case 'updateRate':
        updatePositionRate($_POST['job'], $_POST['rate']);
        header('Location: ../view/employerDashboard.php');
        exit();
    
    case 'updateShift':
        updatePositionShift($_POST['job'], $_POST['shift_start'], $_POST['shift_end']);
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'addPosition':
        addPosition($_POST['job'], $_POST['rate'], $_POST['shift_start'], $_POST['shift_end']);
        header('Location: ../view/employerDashboard.php');
        exit();

    case 'approveLeave':
        respondToLeave($_POST['id'], 'Approved', $_POST['admin_response']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'denyLeave':
        respondToLeave($_POST['id'], 'Denied', $_POST['admin_response']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'approveSalary':
        respondToSalary($_POST['emp_id'], 'Approved', $_POST['admin_response']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'denySalary':
        respondToSalary($_POST['emp_id'], 'Denied', $_POST['admin_response']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'dismissSalaryNotif':
        dismissSalaryNotif($_SESSION['emp_id']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'dismissLeaveNotif':
        dismissLeaveNotif($_POST['id'], $_SESSION['emp_id']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'dismissInsight':
        dismissInsight($_POST['id'], $_SESSION['emp_id']);
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();

    case 'timein':
        $result = timeIn($_POST['emp_id']);
        if ($result === 'already_timed_in') {
            header('Location: ../index.php?clock_error=You have already timed in today');
        } else {
            header('Location: ../index.php?clock_success=Timed in successfully');
        }
        exit();

    case 'timeout':
        $result = timeOut($_POST['emp_id']);
        if ($result === 'not_timed_in') {
            header('Location: ../index.php?clock_error=You need to time in first before timing out');
        } elseif ($result === 'already_timed_out') {
            header('Location: ../index.php?clock_error=You have already timed out today');
        } else {
            header('Location: ../index.php?clock_success=Timed out successfully');
        }
        exit();

    case 'postAnnouncement':
        postAnnouncement($_POST['message']);
        header('Location: ../view/employerDashboard.php');
        exit();    
}



?>