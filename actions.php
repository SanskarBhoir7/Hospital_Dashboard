<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

// 1. Security Check: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $current_user_id = $_SESSION['user_id'];

    if ($action === 'book_appointment') {
        $patient_id = $_POST['patient_id'];
        $doctor_id = $_POST['doctor_id'];
        $date = $_POST['date'];
        $time = $_POST['time'];

        if (empty($patient_id) || empty($doctor_id) || empty($date) || empty($time)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }

        // Secure Call using Prepared Statement logic is tricky with CALL 
        // But parameters inside the CALL can be strings.
        // Ideally we should use binding.
        // CALL book_appointment(?, ?, ?, ?, ?)
        
        $sql = "CALL book_appointment(?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iisss", $patient_id, $doctor_id, $date, $time, $current_user_id); // Note: time is string 'HH:MM'
            
            if (mysqli_stmt_execute($stmt)) {
                 echo json_encode(['success' => true, 'message' => 'Appointment booked successfully!']);
            } else {
                 echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_stmt_error($stmt)]);
            }
            mysqli_stmt_close($stmt);
        } else {
             echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        }

    } elseif ($action === 'cancel_appointment') {
        $appointment_id = $_POST['appointment_id'];

        if (empty($appointment_id)) {
            echo json_encode(['success' => false, 'message' => 'Appointment ID is missing.']);
            exit;
        }

        $sql = "CALL cancel_appointment(?)";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $appointment_id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_stmt_error($stmt)]);
            }
            mysqli_stmt_close($stmt);
        } else {
             echo json_encode(['success' => false, 'message' => 'Database error.']);
        }

    } elseif ($action === 'add_doctor') {
        // Handle adding new doctor
        $name = $_POST['full_name'];
        $dept_id = $_POST['department_id'];
        $spec = $_POST['specialization'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $fee = $_POST['fee'];

        $stmt = mysqli_prepare($conn, "INSERT INTO doctors (department_id, full_name, specialization, phone, email, fee) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issssd", $dept_id, $name, $spec, $phone, $email, $fee);

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Doctor added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding doctor: ' . mysqli_stmt_error($stmt)]);
        }
        mysqli_stmt_close($stmt);

    } elseif ($action === 'add_patient') {
        // Handle adding new patient
        $name = $_POST['full_name'];
        $gender = $_POST['gender'];
        $dob = $_POST['dob'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];

        $stmt = mysqli_prepare($conn, "INSERT INTO patients (full_name, gender, dob, phone, email) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $name, $gender, $dob, $phone, $email);

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Patient added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . mysqli_stmt_error($stmt)]);
        }
        mysqli_stmt_close($stmt);

    } elseif ($action === 'change_password') {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $user_id = $_SESSION['user_id'];

        // 1. Verify Current Password
        $stmt = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user || $user['password_hash'] !== $current_pass) {
            echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
            exit;
        }

        // 2. Update to New Password
        // Note: In production, hash this new password!
        $stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_pass, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating password: ' . mysqli_stmt_error($stmt)]);
        }
        mysqli_stmt_close($stmt);

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
