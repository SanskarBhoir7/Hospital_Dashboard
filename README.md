# MedCare - Real-Time Hospital Appointment Scheduling System

MedCare is a robust, web-based Hospital Management System designed to streamline the process of scheduling patient appointments with doctors. It features a modern, responsive UI and a performant backend powered by PHP and MySQL, incorporating advanced database features like Triggers, Stored Procedures, and Views.

## 🚀 Features

- **User Authentication**: Secure login system for Admins and Receptionists.
- **Patient Management**: Register and maintain patient records.
- **Doctor Scheduling**: Manage doctor specialties, fees, and weekly availability slots.
- **Smart Appointment Booking**: 
    - Real-time slot selection based on doctor availability.
    - **Double-booking prevention** via database-level triggers.
    - Validations to prevent past bookings.
- **Interactive Dashboard**:
    - Real-time analytics and statistics.
    - Appointment load tracking per doctor.
    - Department-wise performance metrics.
- **Modern UI/UX**: Clean, professional design with a focus on usability and responsiveness.

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3 (Vanilla), JavaScript (ES6+), FontAwesome Icons.
- **Backend**: PHP (MySQLi).
- **Database**: MySQL (optimized with Indexes, Views, Triggers, and Stored Procedures).

## 📋 Database Architecture

The system utilizes a structured relational database with the following key components:
- **Tables**: `users`, `patients`, `departments`, `doctors`, `doctor_schedule`, `appointments`.
- **Views**: 
  - `vw_doctor_appointment_load`: Tracks patient load per doctor.
  - `vw_doctor_schedule`: Aggregates doctor timing information.
  - `vw_department_completed_stats`: Monitors completed appointments by department.
- **Automation**:
  - `trg_prevent_double_booking`: A trigger that ensures no two appointments conflict at the same time for the same doctor.
  - `book_appointment`: A stored procedure handles the complex logic of validating and inserting appointments.

## ⚙️ Installation & Setup

1. **Clone the Repository**:
   ```bash
   git clone <repository-url>
   ```

2. **Database Setup**:
   - Open your MySQL management tool (e.g., phpMyAdmin, MySQL Workbench).
   - Create a database named `hospital_appointment_db`.
   - Import the `Hospital_Management.sql` file provided in the root directory.

3. **Configure Connection**:
   - Open `db.php`.
   - Update the `$host`, `$user`, `$password`, and `$database` variables to match your local MySQL configuration.
   ```php
   $host = "localhost";
   $user = "root";
   $password = "your_password";
   $database = "hospital_appointment_db";
   ```

4. **Run the Application**:
   - Move the project folder to your local server directory (e.g., `htdocs` for XAMPP).
   - Access the application via `http://localhost/Internship_evaluation/login.php`.

## 🔐 Default Credentials

| Role | Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin` | `admin@123_hash_demo` |
| **Receptionist** | `reception1` | `rec1@123_hash_demo` |

## 📁 Project Structure

- `login.php`: Authentication entry point.
- `dashboard.php`: Main administrative interface.
- `actions.php`: Core backend logic for CRUD operations.
- `db.php`: Database connection configuration.
- `Hospital_Management.sql`: Database schema and initial seed data.
- `Queries.sql`: Useful SQL queries for reporting.
- `script.js`: Interactive frontend behavior.
- `style.css`: Comprehensive styling for the entire application.

---
*Developed as part of the Internship Evaluation project.*
