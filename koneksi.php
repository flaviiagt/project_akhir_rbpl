<?php
// Pengaturan sesi global untuk memastikan cookie sesi tetap tersedia saat refresh
ini_set('session.cookie_lifetime', 86400);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

$hostname = "localhost";
$username = "root";
$password = "";
$database = "bengkel_intibaline";

$conn = mysqli_connect($hostname, $username, $password, $database);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}