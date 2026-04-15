<?php
// Memulai session (agar bisa mengakses data session yang sedang aktif)
session_start();

// Menghapus semua variabel session (seperti user_id, username, role, dll)
session_unset();

// Menghancurkan session sepenuhnya (logout total)
session_destroy();

// Mengarahkan user kembali ke halaman login (index.php)
header("Location: index.php");

// Menghentikan eksekusi script setelah redirect
exit;
?>