# Nexora — Employee Leave Management System

A fully functional PHP + MySQL web app matching the Nexora UI screens
(Admin Dashboard, Manage Employees, Manage Departments, Change Password,
Employee Dashboard, Employee Login, Admin Login).

Built with plain PHP (PDO + MySQLi-compatible), MySQL, HTML/CSS/JS — no
framework required. Runs on XAMPP.

## 1. Install into XAMPP

1. Copy the whole `nexora` folder into your XAMPP `htdocs` directory, e.g.:
   - Windows: `C:\xampp\htdocs\nexora`
   - macOS: `/Applications/XAMPP/htdocs/nexora`
   - Linux: `/opt/lampp/htdocs/nexora`
2. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

## 2. Create the database

1. Open `http://localhost/phpmyadmin` in your browser.
2. Click **Import**, choose the file `nexora/sql/nexora.sql`, and click **Go**.
   - This creates the `nexora` database, all tables, and seed/demo data.
   - Alternatively, from a terminal: `mysql -u root < sql/nexora.sql`

## 3. Configure the DB connection (only if needed)

Open `nexora/config/db.php`. The defaults already match a stock XAMPP
install (`host=localhost`, `user=root`, `password=""`). If your MySQL root
user has a password, update `$DB_PASS` there.

## 4. Run it

Visit: **http://localhost/nexora/**

You'll land on the welcome screen with **Employee Login** / **Admin Login**.

### Demo accounts (seeded by nexora.sql)

**Admin**
- Username: `admin`
- Password: `admin123`

**Employees** (all seeded with the same password for convenience)
| Employee ID | Name | Password |
|---|---|---|
| NEX101 | Rahul Kumar | employee123 |
| NEX102 | Priya Sharma | employee123 |
| NEX103 | Amit Verma (Inactive account) | employee123 |
| NEX104 | Neha Wakhare | employee123 |
| NEX105 | Vikram Patel | employee123 |

## What's included

**Admin side** (`/admin`)
- Dashboard — live stats, leave status donut chart, recent applications
- Manage Departments — add / edit / delete, search
- Manage Employees — add / edit / delete, search, filter by department
- Leave Types — add / edit / delete
- Leave Management — approve / reject pending leave requests (auto-updates
  the employee's leave balance)
- Reports — employees by department, applications by leave type
- Change Password / Settings

**Employee side** (`/employee`)
- Dashboard — leave balance bars, stat cards, recent applications
- My Profile — view & edit
- Apply Leave — submit new requests, balance-checked before submission
- Leave History — view/cancel pending requests
- Change Password

**Security**
- Passwords hashed with PHP's `password_hash()` (bcrypt)
- Session-based auth, separate guards for admin vs employee areas
- All DB queries use PDO prepared statements

## Notes / things you can extend

- "Forgot Password" links on the login screens are placeholders — wire up
  a mailer (e.g. PHPMailer) if you need real password-reset emails.
- Only Casual/Sick/Earned leave balances are seeded per employee; adding a
  new Leave Type from the admin panel won't automatically grant existing
  employees a balance for it — that seeding only happens automatically for
  new employees created afterward.
- The database name, user, and password all live in one place:
  `config/db.php`.
