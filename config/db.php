<?php
    $host = 'localhost';
    $dbname = 'katalogmusik';
    $user = 'postgres';
    $password = 'TOQ1chiban';

    $conn = pg_connect("host=$host dbname=$dbname user=$user password=$password");
    if (!$conn) {
        die("Koneksi gagal: " . pg_last_error());
    }

    pg_query($conn, "SET search_path TO public");
?>