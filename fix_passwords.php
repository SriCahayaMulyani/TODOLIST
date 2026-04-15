//<?php
// Menghubungkan ke file config (koneksi database)
// require_once 'config.php';

// Membuat hash password baru dari teks "123456789"
// Fungsi password_hash digunakan agar password lebih aman (tidak disimpan dalam bentuk asli)
// $password = password_hash('123456789', PASSWORD_DEFAULT);

// Query untuk mengupdate SEMUA password user di tabel users
// Tanpa WHERE → artinya semua user akan di-reset passwordnya
// $query = "UPDATE users SET password = '$password'";

// Menjalankan query
// if (mysqli_query($conn, $query)) {

//     Jika berhasil
//     echo "Password berhasil di-reset untuk semua user ke: 123456789 <br>";

//     Link kembali ke halaman login
//     echo "<a href='index.php'>Kembali ke Login</a>";

// } else {

//     Jika gagal, tampilkan error dari MySQL
//     echo "Gagal mengupdate password: " . mysqli_error($conn);
// }
//?>