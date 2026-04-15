<?php
// Menghubungkan ke file config (koneksi database + session)
require_once 'config.php';

// Jika sudah login (punya session role)
if (isset($_SESSION['role'])) {

    // Jika admin → arahkan ke dashboard admin
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        // Jika user biasa → ke dashboard user
        header('Location: user/dashboard.php');
    }
}

// Variabel untuk menyimpan pesan error
$error = '';

// Cek apakah tombol login ditekan
if (isset($_POST['login'])) {

    // Ambil username dan amankan dari SQL Injection
    $username = mysqli_real_escape_string($conn, $_POST['username']);

    // Ambil password dari input
    $password = $_POST['password'];

    // Query untuk mencari user berdasarkan username
    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);

    // Jika ditemukan tepat 1 user
    if (mysqli_num_rows($result) === 1) {

        // Ambil data user
        $user = mysqli_fetch_assoc($result);

        // Ambil password dari database
        $storedPassword = $user['password'];

        // Flag validasi password
        $isPasswordValid = false;

        // Cek password dengan hash (aman)
        if (password_verify($password, $storedPassword)) {
            $isPasswordValid = true;

        // Jika password lama masih plaintext (belum di-hash)
        } elseif ($password === $storedPassword) {

            // Izinkan login
            $isPasswordValid = true;

            // Upgrade password ke hash otomatis
            $newHash = password_hash($password, PASSWORD_DEFAULT);

            // Update password di database
            mysqli_query($conn, "UPDATE users SET password = '$newHash' WHERE id = {$user['id']}");
        }

        // Jika password valid
        if ($isPasswordValid) {

            // Simpan data user ke session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect sesuai role
            if ($user['role'] == 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: user/dashboard.php');
            }

            exit; // hentikan proses

        } else {
            // Jika password salah
            $error = "Akses ditolak. Kata sandi tidak sesuai.";
        }

    } else {
        // Jika username tidak ditemukan
        $error = "Akses ditolak. Pengguna tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <!-- Supaya responsive di HP -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul halaman -->
    <title>Masuk Sistem | TaskFlow</title>

    <!-- Menghubungkan ke file CSS -->
    <link rel="stylesheet" href="style.css">
</head>

<!-- Class untuk styling halaman login -->
<body class="login-body">

    <!-- Card container login -->
    <div class="login-card">

        <!-- Judul aplikasi -->
        <div style="text-align: center; margin-bottom: 40px;">
            <h2 style="font-size: 28px; font-weight: 800; color: #0f172a; letter-spacing: -1.5px; text-transform: uppercase;">
                TodoList
            </h2>

            <!-- Subjudul -->
            <p style="color: #64748b; font-size: 13px; margin-top: 8px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;">
                Manajemen Tugas
            </p>
        </div>
        
        <!-- Menampilkan pesan error jika ada -->
        <?php if ($error): ?>
            <div style="background: #fef2f2; color: #991b1b; padding: 14px; border-radius: 12px; font-size: 13px; margin-bottom: 25px; text-align: center; border: 1px solid #fee2e2; font-weight: 600;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Form login -->
        <form method="POST">

            <!-- Input username -->
            <div class="form-group">
                <label>Nama Pengguna</label>
                <input type="text" name="username" class="form-input" placeholder="Masukkan username" required autofocus>
            </div>

            <!-- Input password -->
            <div class="form-group" style="margin-bottom: 30px;">
                <label>Kata Sandi</label>
                <input type="password" name="password" class="form-input" placeholder="••••••••" required>
            </div>

            <!-- Tombol login -->
            <button type="submit" name="login" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 14px; letter-spacing: 1px; text-transform: uppercase; font-weight: 800;">
                Masuk Sekarang
            </button>
        </form>

        <!-- Link ke halaman register -->
        <div style="margin-top: 20px; text-align: center;">
            <p style="font-size: 13px; color: #64748b;">
                Belum punya akun? 
                <a href="register.php" style="color: #3b82f6; text-decoration: none; font-weight: 700;">
                    Daftar di sini
                </a>
            </p>
        </div>

        <!-- Footer -->
        <div style="margin-top: 20px; text-align: center;">
            <p style="font-size: 11px; color: #94a3b8; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">
                &copy; Sri Cahaya 2026
            </p>
        </div>

    </div>
</body>
</html>