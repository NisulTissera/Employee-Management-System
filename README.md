# Employee Management System (EMS)

A web-based Employee Management System developed as an academic software engineering project. The application provides separate interfaces for administrators, HR personnel, and employees to manage employee information and common workplace operations.

## Features

### Administrator
- Secure administrator login.
- Create HR and employee user accounts.
- Manage user accounts.
- Delete user accounts with validation.

### HR Management
- HR dashboard with employee, leave, and payroll summaries.
- Add, update, and delete employee records.
- View employee attendance records.
- Review and approve or reject leave requests.
- Generate employee payroll records.

### Employee
- View personal profile information.
- Record attendance by starting and ending shifts.
- Submit leave requests.
- View leave request history and status.
- View personal payroll records and payslips.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side application development |
| MySQL / MariaDB | Database management |
| HTML5 | Web page structure |
| CSS3 | Styling |
| JavaScript | Client-side interactions |
| Bootstrap | Responsive interface components |
| Git | Version control |
| GitHub | Source code hosting |

## Project Structure

```text
Employee-Management-System/
│
├── admin/
│   └── manage_users.php
│
├── assets/
│   ├── script.js
│   └── style.css
│
├── config/
│   ├── auth.php
│   └── db.php
│
├── employee/
│   ├── attendance.php
│   ├── leave_request.php
│   ├── payslips.php
│   └── profile.php
│
├── hr/
│   ├── approve_leaves.php
│   ├── attendance.php
│   ├── dashboard.php
│   ├── generate_payroll.php
│   └── manage_employees.php
│
├── sql/
│   └── ems_clean.sql
│
├── .gitignore
├── dashboard.php
├── index.php
└── logout.php
```

## Database Structure

The application uses six main database tables:

| Table | Description |
|---|---|
| `users` | Stores login credentials and user roles |
| `employees` | Stores employee information |
| `attendance` | Stores employee attendance records |
| `leave_requests` | Stores leave applications and their statuses |
| `payroll` | Stores employee payroll records |
| `login_logs` | Records login activity |

Foreign-key relationships connect attendance, leave requests, and payroll records to their respective employee records.

## Installation and Setup

### Prerequisites

- XAMPP
- PHP 8.2 or compatible version
- MySQL or MariaDB
- Web browser

### 1. Clone the Repository

```bash
git clone https://github.com/NisulTissera/Employee-Management-System.git
```

### 2. Move the Project

Place the project folder inside the XAMPP `htdocs` directory.

### 3. Start XAMPP

Start:
- Apache
- MySQL

### 4. Create the Database

1. Open phpMyAdmin.
2. Import the `sql/ems_clean.sql` file.
3. The script creates the `ems_lanka` database and its six tables.

### 5. Configure the Database Connection

Open:

```text
config/db.php
```

Update the database connection settings according to your local MySQL configuration.

### 6. Create the Initial Administrator Account

The clean database script does not include default user accounts. You must create the first administrator account manually.

1. Open PowerShell.
2. Generate a secure password hash using PHP. Replace `YourStrongPassword` with a strong password of your choice:

```powershell
& "C:\xampp\php\php.exe" -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT), PHP_EOL;"
```

3. Copy the generated password hash.
4. Open phpMyAdmin and select the `ems_lanka` database.
5. Open the SQL tab and execute the following query. Replace the placeholder with your generated password hash:

```sql
INSERT INTO users (username, password, role)
VALUES ('admin', 'PASTE_GENERATED_PASSWORD_HASH_HERE', 'admin');
```

6. Log in using the username `admin` and the original password you selected.

Never publish your actual password or generated password hash.

### 7. Run the Application

Open:

```text
http://localhost/ems-lanka/
```

## Security Features

The project includes several security measures:

- Password hashing using PHP password hashing functions.
- Prepared SQL statements for database operations.
- Session-based authentication.
- Role-based access control.
- Session inactivity timeout.
- CSRF protection for important form submissions.
- Server-side input validation.
- Output escaping to reduce cross-site scripting risks.
- Session ID regeneration after successful login.
- Protected database configuration and sensitive database exports excluded from Git.

## Academic Project

This project was developed as part of undergraduate software engineering studies at ICBT.

**Developer:** Nisul Tissera

## Repository

[Employee Management System – GitHub](https://github.com/NisulTissera/Employee-Management-System)