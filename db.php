<?php
$host = "localhost";
$user = "root";
$password = "Sb#031106";        // change if you set one
$database = "hospital_appointment_db";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>
