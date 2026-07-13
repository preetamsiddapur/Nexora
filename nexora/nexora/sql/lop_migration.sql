-- Nexora LOP Feature Migration
-- Run this AFTER the base nexora.sql has been imported.

USE nexora;

-- Add salary fields to employees
ALTER TABLE employees
    ADD COLUMN monthly_salary DECIMAL(10,2) NOT NULL DEFAULT 30000.00 AFTER status,
    ADD COLUMN working_days INT NOT NULL DEFAULT 22 AFTER monthly_salary;

-- Add LOP fields to leaves
ALTER TABLE leaves
    ADD COLUMN is_lop TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN lop_days INT NOT NULL DEFAULT 0 AFTER is_lop,
    ADD COLUMN salary_deduction DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER lop_days;
