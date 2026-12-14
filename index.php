<?php
/* ============================================================
   EMPLOYEE ATTENDANCE MANAGEMENT SYSTEM
   Beginner-friendly single-page PHP project.
   All website pages, HTML, CSS and PHP logic are in this file.
   MySQL database structure is provided in database.sql.
   ============================================================ */

// Start session so the admin login can be remembered.
// This beginner demo uses a simple session for login status.
session_start();

// -------------------- DATABASE CONNECTION --------------------
// Change username/password here if your MySQL settings are different.
$host = "localhost";
$dbname = "attendance_system";
$dbuser = "root";
$dbpass = "";

try {
    // PDO connects PHP to the MySQL database.
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $error) {
    die("Database connection failed. Please check database.sql and db settings.");
}

// -------------------- HELPER FUNCTIONS --------------------

// Safely display text in HTML to help prevent XSS attacks.
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Run a prepared SQL statement.
function runQuery($sql, $values = []) {
    global $pdo;
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return $statement;
}

// Redirect to another section of this same page.
function goToPage($page) {
    header("Location: index.php?page=" . urlencode($page));
    exit;
}

// Check that the admin is logged in.
function requireLogin() {
    if (empty($_SESSION["admin"])) {
        header("Location: index.php?page=login");
        exit;
    }
}

// -------------------- PAGE SELECTION --------------------
// All page links use index.php?page=page_name.
$page = $_GET["page"] ?? "login";
$message = "";
$error = "";

// -------------------- LOGIN PROCESS --------------------
if ($page === "login" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Find the admin account by username.
    $admin = runQuery("SELECT * FROM users WHERE username = ?", [$username])->fetch(PDO::FETCH_ASSOC);

    // Compare the entered password with the simple demo password in the database.
    if ($admin && $password === $admin["password"]) {
        $_SESSION["admin"] = $admin["username"];
        goToPage("dashboard");
    } else {
        $error = "Incorrect username or password.";
    }
}

// -------------------- LOGOUT PROCESS --------------------
if ($page === "logout") {
    // Remove login session and return to login page.
    $_SESSION = [];
    session_destroy();
    header("Location: index.php?page=login");
    exit;
}

// All pages except login require an admin account.
if ($page !== "login") {
    requireLogin();
}

// -------------------- EMPLOYEE ADD / EDIT / DELETE --------------------
if ($page === "employees" && $_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        // Delete selected employee. Attendance history is deleted by database rule.
        if (isset($_POST["delete_employee"])) {
            runQuery("DELETE FROM employees WHERE id = ?", [(int)$_POST["delete_employee"]]);
            goToPage("employees");
        }

        // Read employee form values.
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $departmentId = (int)($_POST["department_id"] ?? 0);
        $employeeId = (int)($_POST["employee_id"] ?? 0);

        if ($name === "" || $departmentId <= 0) {
            throw new Exception("Please enter the employee name and select a department.");
        }

        // Update an existing employee.
        if ($employeeId > 0) {
            runQuery(
                "UPDATE employees SET name=?, email=?, phone=?, department_id=? WHERE id=?",
                [$name, $email, $phone, $departmentId, $employeeId]
            );
        } else {
            // Insert a new employee.
            runQuery(
                "INSERT INTO employees(name,email,phone,department_id) VALUES(?,?,?,?)",
                [$name, $email, $phone, $departmentId]
            );
        }
        goToPage("employees");
    } catch (Exception $exception) {
        $error = "Unable to save employee. Please check the details.";
    }
}

// -------------------- DEPARTMENT ADD / EDIT / DELETE --------------------
if ($page === "departments" && $_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        // Delete a department.
        if (isset($_POST["delete_department"])) {
            runQuery("DELETE FROM departments WHERE id = ?", [(int)$_POST["delete_department"]]);
            goToPage("departments");
        }

        $departmentName = trim($_POST["department_name"] ?? "");
        $departmentId = (int)($_POST["department_id"] ?? 0);

        if ($departmentName === "") {
            throw new Exception("Department name is required.");
        }

        // Update or insert depending on whether an ID exists.
        if ($departmentId > 0) {
            runQuery("UPDATE departments SET name=? WHERE id=?", [$departmentName, $departmentId]);
        } else {
            runQuery("INSERT INTO departments(name) VALUES(?)", [$departmentName]);
        }
        goToPage("departments");
    } catch (Exception $exception) {
        $error = "Unable to save department. The name may already exist or the department may contain employees.";
    }
}

// -------------------- MARK ATTENDANCE --------------------
if ($page === "attendance" && $_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $employeeId = (int)($_POST["employee_id"] ?? 0);
        $date = $_POST["attendance_date"] ?? "";
        $status = $_POST["status"] ?? "";

        // Only allow these three attendance statuses.
        if (!in_array($status, ["Present", "Absent", "Late"], true)) {
            throw new Exception("Invalid status.");
        }

        // If an employee already has attendance for this date, update it.
        runQuery(
            "INSERT INTO attendance(employee_id, date, status) VALUES(?,?,?)
             ON DUPLICATE KEY UPDATE status=VALUES(status)",
            [$employeeId, $date, $status]
        );
        $message = "Attendance saved successfully.";
    } catch (Exception $exception) {
        $error = "Unable to save attendance. Please check the selected details.";
    }
}

// -------------------- GET DATA FOR THE SELECTED PAGE --------------------

// Edit employee details when an edit link is selected.
$editEmployee = null;
if ($page === "employees" && isset($_GET["edit"])) {
    $editEmployee = runQuery("SELECT * FROM employees WHERE id=?", [(int)$_GET["edit"]])->fetch(PDO::FETCH_ASSOC);
}

// Edit department details when an edit link is selected.
$editDepartment = null;
if ($page === "departments" && isset($_GET["edit"])) {
    $editDepartment = runQuery("SELECT * FROM departments WHERE id=?", [(int)$_GET["edit"]])->fetch(PDO::FETCH_ASSOC);
}

// Read report filter values.
$filterEmployee = (int)($_GET["employee"] ?? 0);
$filterDepartment = (int)($_GET["department"] ?? 0);

// Get report rows based on selected filters.
$reportRows = [];
if ($page === "reports") {
    $reportRows = runQuery(
        "SELECT a.date, a.status, e.name AS employee_name, d.name AS department_name
         FROM attendance a
         JOIN employees e ON a.employee_id=e.id
         JOIN departments d ON e.department_id=d.id
         WHERE (?=0 OR e.id=?) AND (?=0 OR d.id=?)
         ORDER BY a.date DESC, e.name ASC",
        [$filterEmployee, $filterEmployee, $filterDepartment, $filterDepartment]
    )->fetchAll(PDO::FETCH_ASSOC);
}

// -------------------- HTML STARTS HERE --------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Attendance System</title>

    <!-- INTERNAL CSS: All website styling is written inside this style tag. -->
    <style>
        /* Basic page layout and font */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f6fa;
            color: #263445;
        }

        /* Top header */
        .top-header {
            background: #203b59;
            color: white;
            padding: 22px 5%;
            font-size: 23px;
            font-weight: bold;
        }
        .top-header small {
            display: block;
            margin-top: 5px;
            font-size: 13px;
            font-weight: normal;
            color: #d8e5f2;
        }

        /* Main content area */
        .container {
            width: 92%;
            max-width: 1100px;
            margin: 25px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 14px rgba(0,0,0,.06);
            min-height: 400px;
        }

        /* Navigation links */
        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            align-items: center;
            border-bottom: 1px solid #e4e9ef;
            padding-bottom: 18px;
            margin-bottom: 25px;
        }
        .navigation a {
            text-decoration: none;
            color: #244d73;
            background: #edf3f8;
            padding: 10px 13px;
            border-radius: 6px;
            font-size: 14px;
        }
        .navigation a:hover, .navigation a.active {
            background: #244d73;
            color: white;
        }
        .navigation .logout { margin-left: auto; background: #fff0f0; color: #b83232; }

        /* Headings and text */
        h2 { margin-top: 0; color: #203b59; }
        p { line-height: 1.5; }

        /* Forms and input controls */
        .form-box {
            background: #f8fafc;
            border: 1px solid #e4eaf0;
            border-radius: 8px;
            padding: 18px;
            margin: 15px 0 25px;
        }
        label { display: block; margin: 12px 0; font-size: 14px; font-weight: bold; }
        input, select {
            display: block;
            width: 100%;
            max-width: 450px;
            padding: 11px;
            margin-top: 6px;
            border: 1px solid #bdc9d5;
            border-radius: 5px;
            font-size: 14px;
            background: white;
        }
        button, .button-link {
            display: inline-block;
            border: 0;
            background: #24649a;
            color: white;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        button:hover, .button-link:hover { background: #174a75; }
        .danger-button { background: #c34242; }
        .danger-button:hover { background: #9d2f2f; }
        .cancel-link { margin-left: 10px; color: #24649a; }

        /* Tables */
        .table-wrap { width: 100%; overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #e0e6ec; padding: 11px; text-align: left; font-size: 14px; }
        th { background: #eaf0f6; color: #203b59; }
        tr:nth-child(even) { background: #fafbfd; }
        td form { display: inline; }

        /* Dashboard summary cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .summary-card {
            background: #f0f5fa;
            border-left: 4px solid #24649a;
            padding: 18px;
            border-radius: 7px;
        }
        .summary-card span { display: block; color: #627487; font-size: 14px; }
        .summary-card strong { display: block; font-size: 28px; margin-top: 8px; color: #203b59; }

        /* Status and message styles */
        .message { padding: 12px; border-radius: 5px; background: #e8f7ed; color: #21653a; }
        .error { padding: 12px; border-radius: 5px; background: #fff0f0; color: #a32d2d; }
        .muted { color: #6d7c8b; font-size: 13px; }

        /* Login page layout */
        .login-box { max-width: 430px; margin: 30px auto; }
        .footer { text-align: center; color: #778695; font-size: 12px; padding: 20px; }

        /* Make the layout comfortable on mobile phones */
        @media (max-width: 600px) {
            .container { width: 96%; padding: 15px; margin: 12px auto; }
            .top-header { padding: 18px 4%; font-size: 20px; }
            .navigation a { padding: 9px; }
            .navigation .logout { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- Website header shown on every page -->
<div class="top-header">
    Employee Attendance System
    <small>Simple employee and attendance management</small>
</div>

<div class="container">

<?php if (!empty($_SESSION["admin"])): ?>
    <!-- Navigation links load different sections of this same PHP page. -->
    <nav class="navigation">
        <a href="index.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="index.php?page=employees" class="<?= $page === 'employees' ? 'active' : '' ?>">Employees</a>
        <a href="index.php?page=departments" class="<?= $page === 'departments' ? 'active' : '' ?>">Departments</a>
        <a href="index.php?page=attendance" class="<?= $page === 'attendance' ? 'active' : '' ?>">Attendance</a>
        <a href="index.php?page=reports" class="<?= $page === 'reports' ? 'active' : '' ?>">Reports</a>
        <a class="logout" href="index.php?page=logout">Logout</a>
    </nav>
<?php endif; ?>

<?php if ($message !== ""): ?>
    <!-- Success message -->
    <p class="message"><?= clean($message) ?></p>
<?php endif; ?>
<?php if ($error !== ""): ?>
    <!-- Error message -->
    <p class="error"><?= clean($error) ?></p>
<?php endif; ?>

<?php
// ==================== LOGIN PAGE ====================
if ($page === "login" && empty($_SESSION["admin"])):
?>
    <div class="login-box">
        <h2>Admin Login</h2>
        <p class="muted">Please log in to manage employees and attendance.</p>
        <div class="form-box">
            <form method="post" action="index.php?page=login">
                <label>Username
                    <input type="text" name="username" required placeholder="Enter username">
                </label>
                <label>Password
                    <input type="password" name="password" required placeholder="Enter password">
                </label>
                <button type="submit">Login</button>
            </form>
        </div>
        <p class="muted">Demo login: admin / admin123</p>
    </div>

<?php
// ==================== DASHBOARD PAGE ====================
elseif ($page === "dashboard"):
    // Count employees and today's attendance records.
    $employeeCount = runQuery("SELECT COUNT(*) FROM employees")->fetchColumn();
    $departmentCount = runQuery("SELECT COUNT(*) FROM departments")->fetchColumn();
    $presentCount = runQuery("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='Present'")->fetchColumn();
    $absentCount = runQuery("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='Absent'")->fetchColumn();
    $lateCount = runQuery("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='Late'")->fetchColumn();
?>
    <h2>Dashboard</h2>
    <p>Welcome, <strong><?= clean($_SESSION["admin"]) ?></strong>! Here is today's attendance summary.</p>

    <div class="cards">
        <div class="summary-card"><span>Total Employees</span><strong><?= (int)$employeeCount ?></strong></div>
        <div class="summary-card"><span>Departments</span><strong><?= (int)$departmentCount ?></strong></div>
        <div class="summary-card"><span>Present Today</span><strong><?= (int)$presentCount ?></strong></div>
        <div class="summary-card"><span>Absent Today</span><strong><?= (int)$absentCount ?></strong></div>
        <div class="summary-card"><span>Late Today</span><strong><?= (int)$lateCount ?></strong></div>
    </div>

<?php
// ==================== EMPLOYEE MANAGEMENT PAGE ====================
elseif ($page === "employees"):
    $departments = runQuery("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $employees = runQuery(
        "SELECT e.*, d.name AS department_name FROM employees e
         JOIN departments d ON e.department_id=d.id ORDER BY e.name"
    )->fetchAll(PDO::FETCH_ASSOC);
?>
    <h2>Employee Management</h2>
    <p class="muted">Add new employees, update their details or remove employees.</p>

    <!-- Employee add/edit form -->
    <div class="form-box">
        <h3><?= $editEmployee ? "Edit Employee" : "Add New Employee" ?></h3>
        <?php if (count($departments) === 0): ?>
            <p class="error">Please add a department before adding an employee.</p>
        <?php else: ?>
        <form method="post" action="index.php?page=employees">
            <input type="hidden" name="employee_id" value="<?= clean($editEmployee["id"] ?? "") ?>">
            <label>Employee Name
                <input type="text" name="name" maxlength="100" required value="<?= clean($editEmployee["name"] ?? "") ?>" placeholder="Enter full name">
            </label>
            <label>Email
                <input type="email" name="email" maxlength="100" value="<?= clean($editEmployee["email"] ?? "") ?>" placeholder="Enter email address">
            </label>
            <label>Phone
                <input type="text" name="phone" maxlength="20" value="<?= clean($editEmployee["phone"] ?? "") ?>" placeholder="Enter phone number">
            </label>
            <label>Department
                <select name="department_id" required>
                    <option value="">Select department</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int)$department["id"] ?>" <?= (($editEmployee["department_id"] ?? 0) == $department["id"]) ? "selected" : "" ?>>
                            <?= clean($department["name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Save Employee</button>
            <?php if ($editEmployee): ?><a class="cancel-link" href="index.php?page=employees">Cancel edit</a><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>

    <!-- Employee list table -->
    <h3>Employee List</h3>
    <div class="table-wrap">
        <table>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Actions</th></tr>
            <?php foreach ($employees as $employee): ?>
            <tr>
                <td><?= clean($employee["name"]) ?></td>
                <td><?= clean($employee["email"]) ?></td>
                <td><?= clean($employee["phone"]) ?></td>
                <td><?= clean($employee["department_name"]) ?></td>
                <td>
                    <a href="index.php?page=employees&edit=<?= (int)$employee["id"] ?>">Edit</a>
                    <form method="post" action="index.php?page=employees" onsubmit="return confirm('Delete this employee and their attendance records?');">
                                <button class="danger-button" type="submit" name="delete_employee" value="<?= (int)$employee["id"] ?>">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($employees) === 0): ?><tr><td colspan="5">No employees added yet.</td></tr><?php endif; ?>
        </table>
    </div>

<?php
// ==================== DEPARTMENT MANAGEMENT PAGE ====================
elseif ($page === "departments"):
    $departments = runQuery("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
    <h2>Department Management</h2>
    <p class="muted">Create and update the departments in your organization.</p>

    <!-- Department add/edit form -->
    <div class="form-box">
        <h3><?= $editDepartment ? "Edit Department" : "Add Department" ?></h3>
        <form method="post" action="index.php?page=departments">
            <input type="hidden" name="department_id" value="<?= clean($editDepartment["id"] ?? "") ?>">
            <label>Department Name
                <input type="text" name="department_name" maxlength="80" required value="<?= clean($editDepartment["name"] ?? "") ?>" placeholder="Example: IT">
            </label>
            <button type="submit">Save Department</button>
            <?php if ($editDepartment): ?><a class="cancel-link" href="index.php?page=departments">Cancel edit</a><?php endif; ?>
        </form>
    </div>

    <!-- Department list -->
    <h3>Department List</h3>
    <div class="table-wrap">
        <table>
            <tr><th>Department Name</th><th>Actions</th></tr>
            <?php foreach ($departments as $department): ?>
            <tr>
                <td><?= clean($department["name"]) ?></td>
                <td>
                    <a href="index.php?page=departments&edit=<?= (int)$department["id"] ?>">Edit</a>
                    <form method="post" action="index.php?page=departments" onsubmit="return confirm('Delete this department?');">
                                <button class="danger-button" type="submit" name="delete_department" value="<?= (int)$department["id"] ?>">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($departments) === 0): ?><tr><td colspan="2">No departments added yet.</td></tr><?php endif; ?>
        </table>
    </div>

<?php
// ==================== ATTENDANCE PAGE ====================
elseif ($page === "attendance"):
    $employees = runQuery("SELECT * FROM employees ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
    <h2>Mark Attendance</h2>
    <p class="muted">Choose an employee, date and attendance status.</p>

    <?php if (count($employees) === 0): ?>
        <p class="error">Please add an employee before marking attendance.</p>
    <?php else: ?>
    <div class="form-box">
        <form method="post" action="index.php?page=attendance">
            <label>Employee
                <select name="employee_id" required>
                    <option value="">Select employee</option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?= (int)$employee["id"] ?>"><?= clean($employee["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date
                <input type="date" name="attendance_date" required value="<?= date("Y-m-d") ?>">
            </label>
            <label>Status
                <select name="status" required>
                    <option value="Present">Present</option>
                    <option value="Absent">Absent</option>
                    <option value="Late">Late</option>
                </select>
            </label>
            <button type="submit">Save Attendance</button>
        </form>
    </div>
    <p class="muted">If attendance is marked again for the same employee and date, the existing status will be updated.</p>
    <?php endif; ?>

<?php
// ==================== REPORTS PAGE ====================
elseif ($page === "reports"):
    $employees = runQuery("SELECT * FROM employees ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $departments = runQuery("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals from the filtered report rows.
    $presentTotal = count(array_filter($reportRows, function($row) { return $row["status"] === "Present"; }));
    $absentTotal = count(array_filter($reportRows, function($row) { return $row["status"] === "Absent"; }));
    $lateTotal = count(array_filter($reportRows, function($row) { return $row["status"] === "Late"; }));
?>
    <h2>Attendance Reports</h2>
    <p class="muted">View attendance records and filter by employee or department.</p>

    <!-- Report filters use GET links on the same page. -->
    <div class="form-box">
        <form method="get" action="index.php">
            <input type="hidden" name="page" value="reports">
            <label>Employee
                <select name="employee">
                    <option value="0">All Employees</option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?= (int)$employee["id"] ?>" <?= $filterEmployee == $employee["id"] ? "selected" : "" ?>>
                            <?= clean($employee["name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Department
                <select name="department">
                    <option value="0">All Departments</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int)$department["id"] ?>" <?= $filterDepartment == $department["id"] ? "selected" : "" ?>>
                            <?= clean($department["name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Filter Reports</button>
            <a class="cancel-link" href="index.php?page=reports">Clear filters</a>
        </form>
    </div>

    <!-- Attendance totals -->
    <div class="cards">
        <div class="summary-card"><span>Present Records</span><strong><?= $presentTotal ?></strong></div>
        <div class="summary-card"><span>Absent Records</span><strong><?= $absentTotal ?></strong></div>
        <div class="summary-card"><span>Late Records</span><strong><?= $lateTotal ?></strong></div>
    </div>

    <!-- Attendance report table -->
    <div class="table-wrap">
        <table>
            <tr><th>Date</th><th>Employee</th><th>Department</th><th>Status</th></tr>
            <?php foreach ($reportRows as $row): ?>
            <tr>
                <td><?= clean($row["date"]) ?></td>
                <td><?= clean($row["employee_name"]) ?></td>
                <td><?= clean($row["department_name"]) ?></td>
                <td><?= clean($row["status"]) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($reportRows) === 0): ?><tr><td colspan="4">No attendance records found.</td></tr><?php endif; ?>
        </table>
    </div>

<?php
// ==================== UNKNOWN PAGE ====================
else:
?>
    <h2>Page Not Found</h2>
    <p>The selected page does not exist.</p>
    <a class="button-link" href="index.php?page=dashboard">Go to Dashboard</a>
<?php endif; ?>

</div>

<!-- Footer displayed at the bottom of the page -->
<div class="footer">Employee Attendance Management System | Simple PHP and MySQL Project</div>

</body>
</html>
