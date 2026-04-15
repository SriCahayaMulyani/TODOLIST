<?php
// =====================
// KONEKSI DATABASE
// =====================

// Data koneksi database
$host = 'localhost';   // server database
$user = 'root';        // username database
$pass = '';            // password database
$db   = 'todolist_tugas'; // nama database

// Membuat koneksi ke database MySQL
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek apakah koneksi berhasil
if (!$conn) {
    // Jika gagal, tampilkan pesan error
    die("Connection failed: " . mysqli_connect_error());
}


// =====================
// CEK KOLOM ATTACHMENT
// =====================

// Mengecek apakah kolom "attachment" sudah ada di tabel tasks
$check = mysqli_query($conn, "SHOW COLUMNS FROM tasks LIKE 'attachment'");

// Jika query berhasil DAN kolom belum ada
if ($check && mysqli_num_rows($check) === 0) {

    // Tambahkan kolom attachment ke tabel tasks
    mysqli_query($conn, "ALTER TABLE tasks ADD COLUMN attachment VARCHAR(255) NULL");
}


// =====================
// CEK KOLOM REPORT_IMAGE
// =====================

// Mengecek apakah kolom "report_image" sudah ada di tabel tasks
$check2 = mysqli_query($conn, "SHOW COLUMNS FROM tasks LIKE 'report_image'");

// Jika query berhasil DAN kolom belum ada
if ($check2 && mysqli_num_rows($check2) === 0) {

    // Tambahkan kolom report_image ke tabel tasks
    mysqli_query($conn, "ALTER TABLE tasks ADD COLUMN report_image VARCHAR(255) NULL");
}


// =====================
// SESSION
// =====================

// Mengecek apakah session sudah berjalan atau belum
if (session_status() == PHP_SESSION_NONE) {

    // Jika belum, maka jalankan session
    session_start();
}
?>