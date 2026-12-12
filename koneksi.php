<?php
$servername = "localhost";
$username = "root";
$password ="";
$database = "holtikultura_1";

$conn = mysqli_connect($servername, $username, $password, $database);
if($conn){
    // die("Koneksi ke database gagal: " . mysqli_connect_error());
    // echo "Berhasil Terkoneksi";
}
?>