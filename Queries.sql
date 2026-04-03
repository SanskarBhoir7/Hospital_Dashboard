SELECT d.doctor_id, d.full_name AS doctor_name, dep.department_name, d.specialization, d.fee
FROM doctors d
JOIN departments dep ON d.department_id = dep.department_id
ORDER BY dep.department_name, d.full_name;

SELECT patient_id, full_name, gender, dob, phone, email
FROM patients
ORDER BY full_name;

SELECT a.appointment_id, a.appointment_date, a.appointment_time,
       p.full_name AS patient_name,
       d.full_name AS doctor_name,
       a.status
FROM appointments a
JOIN patients p ON a.patient_id = p.patient_id
JOIN doctors d ON a.doctor_id = d.doctor_id
WHERE a.appointment_date = '2026-01-18'
ORDER BY a.appointment_time;

SELECT a.appointment_date, a.appointment_time,
       d.full_name AS doctor_name,
       a.status
FROM appointments a
JOIN doctors d ON a.doctor_id = d.doctor_id
WHERE a.patient_id = 1
ORDER BY a.appointment_date DESC, a.appointment_time DESC;

SELECT a.appointment_date, a.appointment_time,
       p.full_name AS patient_name,
       a.status
FROM appointments a
JOIN patients p ON a.patient_id = p.patient_id
WHERE a.doctor_id = 1
ORDER BY a.appointment_date, a.appointment_time;

SELECT status, COUNT(*) AS total
FROM appointments
GROUP BY status
ORDER BY total DESC;

SELECT dep.department_name, COUNT(*) AS total_appointments
FROM appointments a
JOIN doctors d ON a.doctor_id = d.doctor_id
JOIN departments dep ON d.department_id = dep.department_id
GROUP BY dep.department_name
ORDER BY total_appointments DESC;

SELECT d.full_name AS doctor_name, COUNT(*) AS total_appointments
FROM appointments a
JOIN doctors d ON a.doctor_id = d.doctor_id
GROUP BY d.full_name
ORDER BY total_appointments DESC;

SELECT appointment_date, COUNT(*) AS total
FROM appointments
GROUP BY appointment_date
ORDER BY total DESC, appointment_date;

SELECT HOUR(appointment_time) AS hour_slot, COUNT(*) AS total
FROM appointments
GROUP BY hour_slot
ORDER BY total DESC;

SELECT doctor_id, appointment_date, appointment_time, COUNT(*) AS cnt
FROM appointments
WHERE status = 'BOOKED'
GROUP BY doctor_id, appointment_date, appointment_time
HAVING COUNT(*) > 1;

SELECT d.full_name AS doctor_name,
       ds.day_of_week, ds.start_time, ds.end_time, ds.slot_minutes
FROM doctor_schedule ds
JOIN doctors d ON ds.doctor_id = d.doctor_id
ORDER BY d.full_name, FIELD(ds.day_of_week,'MON','TUE','WED','THU','FRI','SAT','SUN');

SELECT d.full_name AS doctor_name,
       COUNT(*) AS total,
       SUM(CASE WHEN a.status='CANCELLED' THEN 1 ELSE 0 END) AS cancelled,
       ROUND(100 * SUM(CASE WHEN a.status='CANCELLED' THEN 1 ELSE 0 END) / COUNT(*), 2) AS cancel_rate_percent
FROM appointments a
JOIN doctors d ON a.doctor_id = d.doctor_id
GROUP BY d.full_name
ORDER BY cancel_rate_percent DESC;

SELECT p.full_name, COUNT(*) AS total_appointments
FROM appointments a
JOIN patients p ON a.patient_id = p.patient_id
GROUP BY p.patient_id, p.full_name
HAVING COUNT(*) >= 2
ORDER BY total_appointments DESC;

SELECT dep.department_name,
       SUM(CASE WHEN a.status='COMPLETED' THEN 1 ELSE 0 END) AS completed_count
FROM appointments a
JOIN doctors d ON a.doctor_id = d.doctor_id
JOIN departments dep ON d.department_id = dep.department_id
GROUP BY dep.department_name
ORDER BY completed_count DESC;


SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status,
       p.full_name AS patient_name,
       d.full_name AS doctor_name,
       dep.department_name
FROM appointments a
JOIN patients p ON a.patient_id = p.patient_id
JOIN doctors d ON a.doctor_id = d.doctor_id
JOIN departments dep ON d.department_id = dep.department_id;

SELECT * FROM vw_doctor_appointment_load;

SELECT * FROM vw_appointment_status_summary;

SELECT * FROM vw_department_completed_stats;

SELECT HOUR(appointment_time) AS hour_slot, COUNT(*) AS total
FROM appointments
GROUP BY hour_slot
ORDER BY total DESC;


CALL book_appointment(2, 1, '2026-01-18', '11:20:00', 2);
CALL book_appointment(3, 2, '2026-01-20', '18:19:00', 2);

CALL cancel_appointment(1);
