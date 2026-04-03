<?php
session_start();
include 'db.php';

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- DATA FETCHING FOR DASHBOARD ---
// 1. KPI Cards
$today = date('Y-m-d');
$total_app = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments"))['c'];
$todays_app = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE appointment_date = '$today'"))['c'];
$cancelled = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status='CANCELLED'"))['c'];
$pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status='BOOKED' AND appointment_date >= '$today'"))['c'];

// 2. Charts Data Preparation
// Doctor Load
$docLoadQuery = mysqli_query($conn, "SELECT * FROM vw_doctor_appointment_load ORDER BY total_appointments DESC LIMIT 5");
$docLabels = [];
$docData = [];
while($row = mysqli_fetch_assoc($docLoadQuery)) {
    $docLabels[] = $row['doctor_name'];
    $docData[] = $row['total_appointments'];
}

// Dept Stats
$deptQuery = mysqli_query($conn, "SELECT * FROM vw_department_completed_stats ORDER BY completed_count DESC LIMIT 5");
$deptLabels = [];
$deptData = [];
while($row = mysqli_fetch_assoc($deptQuery)) {
    $deptLabels[] = $row['department_name'];
    $deptData[] = $row['completed_count'];
}

// 3. Complete Lists for Forms
$doctors = mysqli_query($conn, "SELECT * FROM doctors WHERE is_active=1");
$patients = mysqli_query($conn, "SELECT * FROM patients");

// 4. Recent Appointments Table
$recentApps = mysqli_query($conn, "
    SELECT a.*, p.full_name as patient_name, d.full_name as doctor_name 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    ORDER BY a.appointment_date DESC, a.appointment_time ASC
    LIMIT 10
");

// 5. Doctor Schedule
$schedule = mysqli_query($conn, "SELECT * FROM vw_doctor_schedule ORDER BY doctor_name");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Dashboard | Admin</title>
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
    
    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-heart-pulse"></i> Med<span>Care</span>
        </div>
        <ul class="nav-links">
            <li><a href="#" data-section="section-dashboard" class="active nav-item"><i class="fa-solid fa-grid-2"></i> Dashboard</a></li>
            <li><a href="#appointments" onclick="document.querySelector('[data-section=\'section-dashboard\']').click()"><i class="fa-regular fa-calendar-check"></i> Appointments</a></li>
            <li><a href="#schedule" onclick="document.querySelector('[data-section=\'section-dashboard\']').click()"><i class="fa-regular fa-clock"></i> Schedule</a></li>
            <li><a href="#" data-section="section-doctors" class="nav-item"><i class="fa-solid fa-user-doctor"></i> Doctors</a></li>
            <li><a href="#" data-section="section-patients" class="nav-item"><i class="fa-solid fa-bed-pulse"></i> Patients</a></li>
            <li><a href="#" data-section="section-settings" class="nav-item"><i class="fa-solid fa-gear"></i> Settings</a></li>
             <li style="margin-top: auto;"><a href="logout.php" style="color: var(--danger);"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        
        <!-- DASHBOARD SECTION -->
        <div id="section-dashboard">
            
            <!-- TOP BAR -->
            <div class="top-bar">
                <div class="page-title">
                    <h2>Dashboard Overview</h2>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                </div>
                
                <div class="user-profile">
                    <div class="avatar"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>

            <!-- KPI GRID -->
            <div class="kpi-grid">
                <div class="card">
                    <div class="card-info">
                        <h3>Total Appointments</h3>
                        <h1><?php echo $total_app; ?></h1>
                    </div>
                    <div class="card-icon icon-blue">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Today's Appts</h3>
                        <h1><?php echo $todays_app; ?></h1>
                    </div>
                    <div class="card-icon icon-purple">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Upcoming</h3>
                        <h1><?php echo $pending; ?></h1>
                    </div>
                    <div class="card-icon icon-green">
                        <i class="fa-solid fa-check-circle"></i>
                    </div>
                </div>

                <div class="card">
                    <div class="card-info">
                        <h3>Cancelled</h3>
                        <h1><?php echo $cancelled; ?></h1>
                    </div>
                    <div class="card-icon icon-red">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                </div>
            </div>

            <!-- CHARTS SECTION -->
            <div class="charts-container">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Top Doctors by Load</h3>
                    </div>
                    <canvas id="doctorLoadChart"></canvas>
                </div>
                
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Dept Performance</h3>
                    </div>
                    <canvas id="deptStatsChart"></canvas>
                </div>
            </div>

            <!-- RECENT APPOINTMENTS -->
            <div class="table-container" id="appointments">
                <div class="section-header">
                    <h3>Recent Appointments</h3>
                    <button class="btn-primary" id="btnBookAppointment">
                        <i class="fa-solid fa-plus"></i> New Appointment
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($recentApps)) { 
                            $statusClass = '';
                            switch($row['status']) {
                                case 'BOOKED': $statusClass = 'status-booked'; break;
                                case 'COMPLETED': $statusClass = 'status-completed'; break;
                                case 'CANCELLED': $statusClass = 'status-cancelled'; break;
                                default: $statusClass = 'status-noshow';
                            }
                        ?>
                        <tr>
                            <td>
                                <b><?php echo date('d M Y', strtotime($row['appointment_date'])); ?></b><br>
                                <small><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></small>
                            </td>
                            <td><?php echo $row['patient_name']; ?></td>
                            <td><?php echo $row['doctor_name']; ?></td>
                            <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $row['status']; ?></span></td>
                            <td>
                                <?php if($row['status'] == 'BOOKED') { ?>
                                    <button class="btn-cancel" data-id="<?php echo $row['appointment_id']; ?>">Cancel</button>
                                <?php } else { ?>
                                    -
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <br>

            <!-- DOCTOR SCHEDULE TABLE -->
            <div class="table-container" id="schedule">
                <div class="section-header">
                    <h3>Doctor Schedule</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Day</th>
                            <th>Timing</th>
                            <th>Slot Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($schedule)) { ?>
                        <tr>
                            <td><?php echo $row['doctor_name']; ?></td>
                            <td><span style="font-weight: 600; color: var(--primary-color)"><?php echo $row['day_of_week']; ?></span></td>
                            <td><?php echo date('h:i A', strtotime($row['start_time'])) . ' - ' . date('h:i A', strtotime($row['end_time'])); ?></td>
                            <td><?php echo $row['slot_minutes']; ?> mins</td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        
        </div> <!-- END DASHBOARD SECTION -->

        <!-- DOCTORS SECTION -->
        <div id="section-doctors" style="display: none;">
            <div class="top-bar">
                <div class="page-title">
                    <h2>Doctors Directory</h2>
                    <p>Manage hospital doctors</p>
                </div>
                <button class="btn-primary" id="btnAddDoctor">
                    <i class="fa-solid fa-plus"></i> New Doctor
                </button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Specialization</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Consultation Fee</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($doctors, 0); // Reset pointer
                        while($row = mysqli_fetch_assoc($doctors)) { ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="avatar" style="width:30px; height:30px; font-size:0.8rem; background: var(--secondary-color);">D</div>
                                    <?php echo $row['full_name']; ?>
                                </div>
                            </td>
                            <td><?php echo $row['specialization']; ?></td>
                            <td><?php echo $row['phone']; ?></td>
                            <td><?php echo $row['email']; ?></td>
                            <td>$<?php echo $row['fee']; ?></td>
                            <td>
                                <?php if($row['is_active']) { ?>
                                    <span class="status-badge status-completed">Active</span>
                                <?php } else { ?>
                                    <span class="status-badge status-cancelled">Inactive</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PATIENTS SECTION -->
        <div id="section-patients" style="display: none;">
             <div class="top-bar">
                <div class="page-title">
                    <h2>Patient Records</h2>
                    <p>View registered patients</p>
                </div>
                <button class="btn-primary" id="btnAddPatient">
                    <i class="fa-solid fa-plus"></i> New Patient
                </button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Gender</th>
                            <th>Age</th>
                            <th>Phone</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($patients, 0); // Reset pointer
                        while($row = mysqli_fetch_assoc($patients)) { 
                            // Calculate Age
                            $dob = new DateTime($row['dob']);
                            $now = new DateTime();
                            $age = $now->diff($dob)->y;
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="avatar" style="width:30px; height:30px; font-size:0.8rem; background: var(--accent-color);">P</div>
                                    <?php echo $row['full_name']; ?>
                                </div>
                            </td>
                            <td><?php echo $row['gender']; ?></td>
                            <td><?php echo $age; ?> Years</td>
                            <td><?php echo $row['phone']; ?></td>
                            <td><?php echo $row['email']; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SETTINGS SECTION -->
        <div id="section-settings" style="display: none;">
             <div class="top-bar">
                <div class="page-title">
                    <h2>Settings</h2>
                    <p>System configuration</p>
                </div>
            </div>
            <div class="card" style="max-width: 500px;">
                <h3>Change Password</h3>
                <form id="changePasswordForm" style="margin-top: 20px;">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                    <div style="text-align: right;">
                        <button type="submit" class="btn-primary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- BOOKING MODAL -->
    <div class="modal" id="bookingModal">
        <div class="modal-content">
            <div class="section-header">
                <h3>Book New Appointment</h3>
            </div>
            <form id="bookingForm">
                <div class="form-group">
                    <label>Select Patient</label>
                    <select name="patient_id" class="form-control" required>
                        <option value="">-- Choose Patient --</option>
                        <?php 
                        mysqli_data_seek($patients, 0);
                        while($p = mysqli_fetch_assoc($patients)) { ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo $p['full_name']; ?> (<?php echo $p['phone']; ?>)</option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Select Doctor</label>
                    <select name="doctor_id" class="form-control" required>
                        <option value="">-- Choose Doctor --</option>
                        <?php 
                        mysqli_data_seek($doctors, 0);
                        while($d = mysqli_fetch_assoc($doctors)) { ?>
                            <option value="<?php echo $d['doctor_id']; ?>"><?php echo $d['full_name']; ?> - <?php echo $d['specialization']; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label>Time</label>
                    <input type="time" name="time" class="form-control" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="btnCancelModal">Close</button>
                    <button type="submit" class="btn-primary">Book Now</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD DOCTOR MODAL -->
    <div class="modal" id="doctorModal">
        <div class="modal-content">
            <div class="section-header">
                <h3>Add New Doctor</h3>
            </div>
            <form id="doctorForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id" class="form-control" required>
                        <?php 
                        $depts = mysqli_query($conn, "SELECT * FROM departments");
                        while($d = mysqli_fetch_assoc($depts)) {
                            echo "<option value='".$d['department_id']."'>".$d['department_name']."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Specialization</label>
                    <input type="text" name="specialization" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label>Consultation Fee</label>
                    <input type="number" name="fee" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="document.getElementById('doctorModal').classList.remove('active')">Close</button>
                    <button type="submit" class="btn-primary">Save Doctor</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD PATIENT MODAL -->
    <div class="modal" id="patientModal">
        <div class="modal-content">
            <div class="section-header">
                <h3>Register New Patient</h3>
            </div>
            <form id="patientForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control" required>
                        <option value="MALE">Male</option>
                        <option value="FEMALE">Female</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="document.getElementById('patientModal').classList.remove('active')">Close</button>
                    <button type="submit" class="btn-primary">Register Patient</button>
                </div>
            </form>
        </div>
    </div>

    <!-- PASS DATA TO JS -->
    <script>
        window.chartDataDoctors = {
            labels: <?php echo json_encode($docLabels); ?>,
            data: <?php echo json_encode($docData); ?>
        };
        window.chartDataDepts = {
            labels: <?php echo json_encode($deptLabels); ?>,
            data: <?php echo json_encode($deptData); ?>
        };
    </script>
    <script src="script.js"></script>
</body>
</html>
