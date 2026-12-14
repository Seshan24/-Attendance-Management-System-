EMPLOYEE ATTENDANCE MANAGEMENT SYSTEM - SINGLE PAGE VERSION

PROJECT STRUCTURE
-----------------
attendance_system_single_page/
    index.php       - All PHP logic, HTML pages and internal CSS.
    database.sql    - MySQL database and tables.
    README.txt      - Installation guide.

TECHNOLOGIES
------------
- HTML
- Internal CSS
- PHP
- MySQL
- XAMPP / phpMyAdmin

INSTALLATION (XAMPP)
--------------------
1. Install XAMPP.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Copy the attendance_system_single_page folder into:
   C:\xampp\htdocs\
4. Open http://localhost/phpmyadmin in your browser.
5. Select Import.
6. Choose database.sql from this project folder and click Import.
7. Open this address:
   http://localhost/attendance_system_single_page/

DEFAULT LOGIN
-------------
Username: admin
Password: admin123

HOW PAGE NAVIGATION WORKS
-------------------------
Every page uses the same index.php file.
Examples:
- index.php?page=login
- index.php?page=dashboard
- index.php?page=employees
- index.php?page=departments
- index.php?page=attendance
- index.php?page=reports

FEATURES
--------
1. Admin login and logout.
2. Dashboard summary.
3. Add, edit, view and delete employees.
4. Add, edit, view and delete departments.
5. Mark Present, Absent or Late attendance.
6. Update attendance for an employee on the same date.
7. Filter reports by employee and department.

IMPORTANT
---------
- The website code is all in one PHP file.
- CSS is internal inside the <style> tag in index.php.
- database.sql is kept separate because MySQL database setup is imported through phpMyAdmin.
- This beginner version does not use password encryption/hashing or CSRF tokens.
- The demo password is stored as plain text so the login code is easy to understand.
- Use only for local classroom practice. Plain-text passwords are not safe for a real website.
