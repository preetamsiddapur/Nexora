-- Nexora Gender Feature Migration
USE nexora;

-- Add gender field to employees
ALTER TABLE employees
    ADD COLUMN gender ENUM('Male', 'Female') NOT NULL DEFAULT 'Male' AFTER designation;

-- Update genders for Priya Sharma and Neha Wakhare
UPDATE employees SET gender = 'Female' WHERE employee_code IN ('NEX102', 'NEX104');
