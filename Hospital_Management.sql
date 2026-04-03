-- ==============================
-- Real-Time Hospital Appointment Scheduling System
-- MySQL Schema Script
-- ==============================

CREATE DATABASE IF NOT EXISTS hospital_appointment_db;
USE hospital_appointment_db;

-- ==============================
-- SAFE RE-RUN CLEANUP (optional but recommended)
-- ==============================

DROP TRIGGER IF EXISTS trg_prevent_double_booking;

DROP PROCEDURE IF EXISTS book_appointment;
DROP PROCEDURE IF EXISTS cancel_appointment;

DROP VIEW IF EXISTS vw_doctor_appointment_load;
DROP VIEW IF EXISTS vw_doctor_schedule;
DROP VIEW IF EXISTS vw_department_completed_stats;
DROP VIEW IF EXISTS vw_appointment_status_summary;

-- Optional: drop tables for full reset (recommended for evaluation)
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctor_schedule;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS users;

-- ------------------------------
-- 1) LOGIN / USERS TABLE
-- ------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','RECEPTIONIST') NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------
-- 2) PATIENTS TABLE
-- ------------------------------
CREATE TABLE patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('MALE','FEMALE','OTHER') NOT NULL,
    dob DATE NOT NULL,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------
-- 3) DEPARTMENTS TABLE
-- ------------------------------
CREATE TABLE departments (
    department_id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(100) NOT NULL UNIQUE
);

-- ------------------------------
-- 4) DOCTORS TABLE
-- ------------------------------
CREATE TABLE doctors (
    doctor_id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) UNIQUE,
    fee DECIMAL(10,2) NOT NULL CHECK (fee >= 0),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT fk_doctor_department
        FOREIGN KEY (department_id)
        REFERENCES departments(department_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- ------------------------------
-- 5) DOCTOR SCHEDULE TABLE
-- ------------------------------
CREATE TABLE doctor_schedule (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week ENUM('MON','TUE','WED','THU','FRI','SAT','SUN') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_minutes INT NOT NULL CHECK (slot_minutes IN (10, 15, 20, 30, 45, 60)),

    CONSTRAINT fk_schedule_doctor
        FOREIGN KEY (doctor_id)
        REFERENCES doctors(doctor_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT chk_schedule_time CHECK (start_time < end_time)
);

-- ------------------------------
-- 6) APPOINTMENTS TABLE
-- ------------------------------
CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('BOOKED','CANCELLED','COMPLETED','NO_SHOW') NOT NULL DEFAULT 'BOOKED',
    created_by_user INT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_app_patient
        FOREIGN KEY (patient_id)
        REFERENCES patients(patient_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_app_doctor
        FOREIGN KEY (doctor_id)
        REFERENCES doctors(doctor_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_app_createdby
        FOREIGN KEY (created_by_user)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

-- ------------------------------
-- Indexes for performance
-- ------------------------------
CREATE INDEX idx_app_doctor_date ON appointments(doctor_id, appointment_date);
CREATE INDEX idx_app_patient_date ON appointments(patient_id, appointment_date);

USE hospital_appointment_db;

-- ------------------------------
-- 1) Insert Users
-- ------------------------------
INSERT INTO users (full_name, username, password_hash, role)
VALUES
('Admin User', 'admin', 'admin@123_hash_demo', 'ADMIN'),
('Reception Desk 1', 'reception1', 'rec1@123_hash_demo', 'RECEPTIONIST'),
('Reception Desk 2', 'reception2', 'rec2@123_hash_demo', 'RECEPTIONIST');

-- ------------------------------
-- 2) Insert Departments
-- ------------------------------
INSERT INTO departments (department_name)
VALUES
('General Medicine'),
('Cardiology'),
('Orthopedics'),
('Pediatrics'),
('Dermatology'),
('ENT'),
('Neurology');

-- ------------------------------
-- 3) Insert Doctors
-- ------------------------------
INSERT INTO doctors (department_id, full_name, specialization, phone, email, fee)
VALUES
(1, 'Dr. Amit Kulkarni', 'Physician', '9000000001', 'amit.kulkarni@hospital.com', 500),
(2, 'Dr. Neha Sharma', 'Cardiologist', '9000000002', 'neha.sharma@hospital.com', 800),
(3, 'Dr. Rajesh Patil', 'Orthopedic Surgeon', '9000000003', 'rajesh.patil@hospital.com', 700),
(4, 'Dr. Pooja Iyer', 'Pediatrician', '9000000004', 'pooja.iyer@hospital.com', 600),
(5, 'Dr. Sameer Khan', 'Dermatologist', '9000000005', 'sameer.khan@hospital.com', 650),
(6, 'Dr. Anjali Deshmukh', 'ENT Specialist', '9000000006', 'anjali.deshmukh@hospital.com', 550),
(7, 'Dr. Vivek Nair', 'Neurologist', '9000000007', 'vivek.nair@hospital.com', 1000);

-- ------------------------------
-- 4) Insert Doctor Weekly Schedule
-- (Mon-Sat schedules, Sunday off)
-- ------------------------------
INSERT INTO doctor_schedule (doctor_id, day_of_week, start_time, end_time, slot_minutes)
VALUES
-- Dr 1 (Medicine)
(1,'MON','10:00:00','14:00:00',20),
(1,'WED','10:00:00','14:00:00',20),
(1,'FRI','10:00:00','14:00:00',20),

-- Dr 2 (Cardiology)
(2,'TUE','11:00:00','15:00:00',30),
(2,'THU','11:00:00','15:00:00',30),
(2,'SAT','11:00:00','15:00:00',30),

-- Dr 3 (Orthopedics)
(3,'MON','16:00:00','19:00:00',15),
(3,'THU','16:00:00','19:00:00',15),
(3,'SAT','16:00:00','19:00:00',15),

-- Dr 4 (Pediatrics)
(4,'MON','09:00:00','12:00:00',20),
(4,'TUE','09:00:00','12:00:00',20),
(4,'WED','09:00:00','12:00:00',20),
(4,'THU','09:00:00','12:00:00',20),
(4,'FRI','09:00:00','12:00:00',20),

-- Dr 5 (Dermatology)
(5,'WED','15:00:00','18:00:00',30),
(5,'FRI','15:00:00','18:00:00',30),

-- Dr 6 (ENT)
(6,'TUE','13:00:00','17:00:00',20),
(6,'THU','13:00:00','17:00:00',20),

-- Dr 7 (Neurology)
(7,'MON','12:00:00','15:00:00',30),
(7,'WED','12:00:00','15:00:00',30),
(7,'FRI','12:00:00','15:00:00',30);

-- ------------------------------
-- 5) Insert Patients
-- ------------------------------
INSERT INTO patients (full_name, gender, dob, phone, email)
VALUES
('Rohan Mehta','MALE','2004-03-12','9100000001','rohan.mehta@gmail.com'),
('Aisha Khan','FEMALE','2003-11-20','9100000002','aisha.khan@gmail.com'),
('Sahil Desai','MALE','2002-07-05','9100000003','sahil.desai@gmail.com'),
('Sneha Joshi','FEMALE','2005-02-14','9100000004','sneha.joshi@gmail.com'),
('Arjun Singh','MALE','2001-10-30','9100000005','arjun.singh@gmail.com'),
('Meera Nair','FEMALE','2004-06-22','9100000006','meera.nair@gmail.com'),
('Aditya Kulkarni','MALE','2003-08-09','9100000007','aditya.kulkarni@gmail.com'),
('Priya Sharma','FEMALE','2002-12-17','9100000008','priya.sharma@gmail.com'),
('Kunal Verma','MALE','2004-04-01','9100000009','kunal.verma@gmail.com'),
('Isha Patil','FEMALE','2003-09-28','9100000010','isha.patil@gmail.com');

-- ------------------------------
-- 6) Insert Sample Appointments
-- (use some future + past dates to help analytics)
-- ------------------------------
INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, created_by_user)
VALUES
(1, 1, '2026-01-18', '10:20:00', 'BOOKED', 2),
(2, 1, '2026-01-18', '10:40:00', 'BOOKED', 2),
(3, 2, '2026-01-18', '11:00:00', 'BOOKED', 3),
(4, 4, '2026-01-17', '09:40:00', 'COMPLETED', 2),
(5, 3, '2026-01-17', '16:30:00', 'CANCELLED', 3),
(6, 5, '2026-01-16', '15:30:00', 'COMPLETED', 2),
(7, 6, '2026-01-16', '14:20:00', 'NO_SHOW', 3),
(8, 7, '2026-01-19', '12:30:00', 'BOOKED', 2),
(9, 2, '2026-01-20', '11:30:00', 'BOOKED', 3),
(10,4, '2026-01-20', '10:00:00', 'BOOKED', 2);


CREATE OR REPLACE VIEW vw_doctor_appointment_load AS
SELECT d.doctor_id,
       d.full_name AS doctor_name,
       COUNT(a.appointment_id) AS total_appointments
FROM doctors d
LEFT JOIN appointments a ON a.doctor_id = d.doctor_id
GROUP BY d.doctor_id, d.full_name;

CREATE OR REPLACE VIEW vw_doctor_schedule AS
SELECT d.doctor_id,
       d.full_name AS doctor_name,
       ds.day_of_week,
       ds.start_time,
       ds.end_time,
       ds.slot_minutes
FROM doctor_schedule ds
JOIN doctors d ON ds.doctor_id = d.doctor_id;

CREATE OR REPLACE VIEW vw_department_completed_stats AS
SELECT dep.department_id,
       dep.department_name,
       SUM(CASE WHEN a.status='COMPLETED' THEN 1 ELSE 0 END) AS completed_count
FROM departments dep
LEFT JOIN doctors d ON dep.department_id = d.department_id
LEFT JOIN appointments a ON a.doctor_id = d.doctor_id
GROUP BY dep.department_id, dep.department_name;
	
CREATE OR REPLACE VIEW vw_appointment_status_summary AS
SELECT status, COUNT(*) AS total
FROM appointments
GROUP BY status;

SELECT * FROM vw_doctor_appointment_load ORDER BY total_appointments DESC;
SELECT * FROM vw_doctor_schedule;
SELECT * FROM vw_department_completed_stats ORDER BY completed_count DESC;
SELECT * FROM vw_appointment_status_summary;

DELIMITER $$

CREATE TRIGGER trg_prevent_double_booking
BEFORE INSERT ON appointments
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM appointments
        WHERE doctor_id = NEW.doctor_id
          AND appointment_date = NEW.appointment_date
          AND appointment_time = NEW.appointment_time
          AND status = 'BOOKED'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Slot already booked for this doctor!';
    END IF;
END$$

DELIMITER ;

INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, created_by_user)
VALUES (1, 1, '2026-01-18', '10:20:00', 'BOOKED', 2);

DELIMITER $$

CREATE PROCEDURE book_appointment (
    IN p_patient_id INT,
    IN p_doctor_id INT,
    IN p_date DATE,
    IN p_time TIME,
    IN p_created_by INT
)
BEGIN
    -- Check Patient
    IF NOT EXISTS (SELECT 1 FROM patients WHERE patient_id = p_patient_id) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid Patient ID';
    END IF;

    -- Check Doctor
    IF NOT EXISTS (SELECT 1 FROM doctors WHERE doctor_id = p_doctor_id AND is_active = TRUE) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid / Inactive Doctor ID';
    END IF;

    -- Prevent Past Booking
    IF p_date < CURDATE() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cannot book appointment in the past';
    END IF;

    -- Insert Appointment (Trigger will block double booking)
    INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, created_by_user)
    VALUES (p_patient_id, p_doctor_id, p_date, p_time, 'BOOKED', p_created_by);
END$$

DELIMITER ;

DELIMITER $$

CREATE PROCEDURE cancel_appointment (
    IN p_appointment_id INT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM appointments WHERE appointment_id = p_appointment_id) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Appointment ID does not exist';
    END IF;

    UPDATE appointments
    SET status = 'CANCELLED'
    WHERE appointment_id = p_appointment_id;
END$$

DELIMITER ;



