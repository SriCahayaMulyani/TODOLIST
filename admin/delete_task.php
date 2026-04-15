<?php
// Menghubungkan ke file config (database + session)
require_once '../config.php';

// Cek apakah yang login adalah admin
// Jika bukan admin, langsung diarahkan ke halaman login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Cek apakah ada parameter 'id' di URL (GET)
// Contoh: delete_task.php?id=5
if (isset($_GET['id'])) {

    // Mengambil nilai id dari URL
    $id = $_GET['id'];

    // Query untuk menghapus data tugas berdasarkan id
    $query = "DELETE FROM tasks WHERE id = $id";

    // Menjalankan query delete ke database
    mysqli_query($conn, $query);
}

// Setelah proses hapus selesai, redirect kembali ke dashboard
header("Location: dashboard.php");
exit;
?>