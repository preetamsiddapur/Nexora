-- Nexora Employee Leave Management System
-- Database schema + seed data
-- Import this file via phpMyAdmin (or `mysql -u root nexora < nexora.sql`)

CREATE DATABASE IF NOT EXISTS nexora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexora;

-- ---------------------------------------------------------
-- Admins
-- ---------------------------------------------------------
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin -> username: admin  password: admin123
INSERT INTO admins (name, username, email, password) VALUES
('Admin', 'admin', 'admin@nexora.com', '$2y$10$s8t66JGyV/crYaGeNsGDhuA.erxCZZxi/gUn..NtvpWWAF8QB8BS6');

-- ---------------------------------------------------------
-- Departments
-- ---------------------------------------------------------
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    short_name VARCHAR(20) NOT NULL,
    dept_code VARCHAR(20) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO departments (name, short_name, dept_code) VALUES
('Human Resources', 'HR', 'HR01'),
('Information Technology', 'IT', 'IT01'),
('Accounts', 'ACCOUNTS', 'ACC01'),
('Marketing', 'MKT', 'MKT01'),
('Sales', 'SALES', 'SAL01');

-- ---------------------------------------------------------
-- Employees
-- ---------------------------------------------------------
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    department_id INT,
    designation VARCHAR(100) DEFAULT 'Employee',
    gender ENUM('Male','Female') NOT NULL DEFAULT 'Male',
    status ENUM('Active','Inactive') DEFAULT 'Active',
    monthly_salary DECIMAL(10,2) NOT NULL DEFAULT 26400.00,
    working_days INT NOT NULL DEFAULT 22,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Default employee -> employee id: NEX104  password: employee123
INSERT INTO employees (employee_code, name, email, password, department_id, designation, gender, status, monthly_salary, working_days) VALUES
('NEX101', 'Rahul Kumar', 'rahul.kumar@nexora.com', '$2y$10$Cq3C8XzoGIBezuMayHv01.nMSPLVZBJqF/MAJbu2y0E5l3Gx0n2jG', 2, 'Software Engineer', 'Male', 'Active', 26400.00, 22),
('NEX102', 'Priya Sharma', 'priya.sharma@nexora.com', '$2y$10$Cq3C8XzoGIBezuMayHv01.nMSPLVZBJqF/MAJbu2y0E5l3Gx0n2jG', 1, 'HR Executive', 'Female', 'Active', 26400.00, 22),
('NEX103', 'Amit Verma', 'amit.verma@nexora.com', '$2y$10$Cq3C8XzoGIBezuMayHv01.nMSPLVZBJqF/MAJbu2y0E5l3Gx0n2jG', 3, 'Accountant', 'Male', 'Inactive', 26400.00, 22),
('NEX104', 'Neha Wakhare', 'neha.singh@nexora.com', '$2y$10$Cq3C8XzoGIBezuMayHv01.nMSPLVZBJqF/MAJbu2y0E5l3Gx0n2jG', 4, 'Marketing Executive', 'Female', 'Active', 26400.00, 22),
('NEX105', 'Vikram Patel', 'vikram.patel@nexora.com', '$2y$10$Cq3C8XzoGIBezuMayHv01.nMSPLVZBJqF/MAJbu2y0E5l3Gx0n2jG', 5, 'Sales Executive', 'Male', 'Active', 26400.00, 22);

-- ---------------------------------------------------------
-- Leave types
-- ---------------------------------------------------------
CREATE TABLE leave_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    default_days INT NOT NULL DEFAULT 12
);

INSERT INTO leave_types (name, default_days) VALUES
('Casual Leave', 10),
('Sick Leave', 7),
('Earned Leave', 8),
('Unpaid Leave', 0);

-- ---------------------------------------------------------
-- Employee leave balance (per employee, per leave type)
-- ---------------------------------------------------------
CREATE TABLE employee_leave_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    total_days INT NOT NULL DEFAULT 0,
    used_days INT NOT NULL DEFAULT 0,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_emp_type (employee_id, leave_type_id)
);

-- seed balances for all 5 employees (Casual/Sick/Earned)
INSERT INTO employee_leave_balance (employee_id, leave_type_id, total_days, used_days)
SELECT e.id, lt.id,
    CASE lt.name WHEN 'Casual Leave' THEN 10 WHEN 'Sick Leave' THEN 7 WHEN 'Earned Leave' THEN 8 ELSE 0 END,
    0
FROM employees e
JOIN leave_types lt ON lt.name IN ('Casual Leave','Sick Leave','Earned Leave');

-- ---------------------------------------------------------
-- Leave applications
-- ---------------------------------------------------------
CREATE TABLE leaves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason VARCHAR(255),
    status ENUM('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending',
    is_lop TINYINT(1) NOT NULL DEFAULT 0,
    lop_days INT NOT NULL DEFAULT 0,
    salary_deduction DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE CASCADE
);

-- seed a few leave applications matching the sample screens
INSERT INTO leaves (employee_id, leave_type_id, from_date, to_date, reason, status, applied_at) VALUES
(1, 2, '2024-05-20', '2024-05-21', 'Fever', 'Pending', '2024-05-19 09:00:00'),
(2, 1, '2024-05-22', '2024-05-23', 'Family function', 'Approved', '2024-05-20 09:00:00'),
(1, 3, '2024-05-25', '2024-05-29', 'Vacation', 'Pending', '2024-05-21 09:00:00'),
(4, 2, '2024-05-19', '2024-05-19', 'Not feeling well', 'Approved', '2024-05-18 09:00:00'),
(4, 2, '2024-05-19', '2024-05-19', 'Follow-up checkup', 'Pending', '2024-05-19 08:30:00');

-- update used_days to reflect the approved leave above (2 days casual for Priya, 1 day sick for Neha)
UPDATE employee_leave_balance elb
JOIN leave_types lt ON lt.id = elb.leave_type_id AND lt.name = 'Casual Leave'
SET elb.used_days = 2
WHERE elb.employee_id = 2;

UPDATE employee_leave_balance elb
JOIN leave_types lt ON lt.id = elb.leave_type_id AND lt.name = 'Sick Leave'
SET elb.used_days = 1
WHERE elb.employee_id = 4;
