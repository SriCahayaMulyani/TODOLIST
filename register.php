<?php
// Menghubungkan ke file config (biasanya berisi koneksi database & session)
require_once 'config.php';

// Cek apakah user sudah login
if (isset($_SESSION['role'])) {
    // Jika role admin, arahkan ke dashboard admin
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        // Jika bukan admin (user biasa), arahkan ke dashboard user
        header('Location: user/dashboard.php');
    }
    exit; // Hentikan eksekusi setelah redirect
}

// Variabel untuk menyimpan pesan error & sukses
$error = '';
$success = '';

// Cek apakah tombol register ditekan
if (isset($_POST['register'])) {

    // Ambil input username dan bersihkan dari karakter berbahaya
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));

    // Ambil password & konfirmasi password
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // Tentukan role (jika bukan admin, otomatis jadi user)
    $role = $_POST['role'] === 'admin' ? 'admin' : 'user';

    // Validasi username minimal 3 karakter
    if (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter.';

    // Validasi password minimal 8 karakter
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';

    // Validasi apakah password dan konfirmasi sama
    } elseif ($password !== $password_confirm) {
        $error = 'Pastikan kata sandi dan konfirmasi cocok.';

    } else {
        // Cek apakah username sudah ada di database
        $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");

        if (mysqli_num_rows($check) > 0) {
            // Jika username sudah digunakan
            $error = 'Username sudah terdaftar.';

        } else {
            // Enkripsi password menggunakan hash
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Query untuk menyimpan user baru ke database
            $insert = "INSERT INTO users (username, password, role) VALUES ('$username', '$password_hash', '$role')";

            // Eksekusi query insert
            if (mysqli_query($conn, $insert)) {
                // Jika berhasil
                $success = 'Registrasi berhasil. Silakan masuk.';
            } else {
                // Jika gagal
                $error = 'Registrasi gagal. Silakan coba lagi.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun | TaskFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-card" style="width: 410px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <!-- Judul halaman -->
            <h2 style="font-size: 26px; font-weight: 800; color: #0f172a; letter-spacing: -1px; text-transform: uppercase;">Daftar Baru</h2>
            <p style="color: #64748b; margin-top: 8px;">Buat akun baru untuk mengelola tugas Anda.</p>
        </div>

        <!-- Menampilkan pesan error jika ada -->
        <?php if ($error): ?>
            <div style="background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; border: 1px solid #fee2e2; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Menampilkan pesan sukses jika ada -->
        <?php if ($success): ?>
            <div style="background: #ecfdf5; color: #065f46; padding: 12px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; border: 1px solid #d1fae5; text-align: center;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Form registrasi -->
        <form method="POST" autocomplete="off">

            <!-- Input username -->
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-input" required autofocus>
            </div>

            <!-- Input password -->
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" class="form-input" required>
            </div>

            <!-- Input konfirmasi password -->
            <div class="form-group">
                <label>Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirm" class="form-input" required>
            </div>

            <!-- Pilihan role user/admin -->
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-input" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <!-- Tombol submit -->
            <button type="submit" name="register" class="btn btn-primary" style="width: 100%; margin-top: 8px;">
                Daftar Sekarang
            </button>
        </form>

        <!-- Link ke halaman login -->
        <div style="margin-top: 16px; text-align: center;">
            <p style="color: #64748b; font-size: 13px;">
                Sudah punya akun? 
                <a href="index.php" style="color: #3b82f6; font-weight: 700;">Masuk</a>
            </p>
        </div>
    </div>
</body>
</html>