<?php
// Memulai session (untuk menyimpan data login user)
session_start();

// Menghubungkan ke file config (database)
require_once '../config.php';

// Cek apakah yang login adalah user (bukan admin)
// Jika tidak, redirect ke halaman login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: ../index.php');
    exit;
}

// Mengambil ID user dari session
$user_id = $_SESSION['user_id'];

// Variabel untuk menampung pesan error
$error = '';

// Jika tombol "Simpan Tugas" ditekan
if (isset($_POST['add_task'])) {

    // Mengambil data dari form dan mengamankan dari SQL Injection
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $due_date = $_POST['due_date'];

    // Default tidak ada file
    $attachment_name = null;

    // =====================
    // PROSES UPLOAD FILE
    // =====================

    // Cek apakah ada file yang diupload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {

        // Daftar ekstensi file yang diperbolehkan
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];

        // Mengambil ekstensi file
        $fileExtension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));

        // Cek apakah ekstensi file diperbolehkan
        if (in_array($fileExtension, $allowedExtensions)) {

            // Folder tujuan upload
            $target_dir = '../uploads/';

            // Jika folder belum ada, buat folder
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            // Membuat nama file unik agar tidak tertimpa
            $attachment_name = time() . '_' . basename($_FILES['attachment']['name']);

            // Memindahkan file ke folder uploads
            if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $target_dir . $attachment_name)) {
                $error = 'Gagal upload file.'; // jika gagal upload
            }

        } else {
            // Jika format file tidak sesuai
            $error = 'Tipe file tidak diperbolehkan.';
        }
    }

    // =====================
    // INSERT KE DATABASE
    // =====================

    // Jika tidak ada error
    if (!$error) {

        // Mengamankan nama file sebelum disimpan
        $attachment_safe = $attachment_name ? mysqli_real_escape_string($conn, $attachment_name) : '';

        // Query untuk menyimpan data tugas
        $insert = "INSERT INTO tasks (title, description, due_date, user_id, attachment) 
                   VALUES ('$title', '$description', '$due_date', $user_id, '$attachment_safe')";

        // Menjalankan query
        if (mysqli_query($conn, $insert)) {

            // Jika berhasil, redirect ke dashboard
            header('Location: dashboard.php');
            exit;

        } else {
            // Jika gagal insert
            $error = 'Gagal menambahkan tugas.';
        }
    }
}

// =====================
// SIDEBAR
// =====================

// Mengambil semua tugas milik user untuk ditampilkan di sidebar
$sidebar_query = "SELECT id, title, status FROM tasks WHERE user_id = $user_id ORDER BY due_date ASC";
$sidebar_result = mysqli_query($conn, $sidebar_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <!-- Agar responsive -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Tugas Saya | TaskFlow</title>

    <!-- CSS utama -->
    <link rel="stylesheet" href="../style.css">
</head>

<body>
<div class="app-container">

    <!-- =====================
         SIDEBAR
    ====================== -->
    <aside class="sidebar">

        <!-- Logo -->
        <div class="sidebar-logo">TaskFlow.</div>

        <!-- Menu navigasi -->
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">Tugas Saya</a>
            </li>
            <li class="nav-item">
                <a href="add_task.php" class="nav-link active">Tambah Tugas</a>
            </li>
        </ul>

        <!-- Daftar tugas user -->
        <div class="sidebar-tasks">
            <h4>Daftar Tugas</h4>

            <?php while ($side_task = mysqli_fetch_assoc($sidebar_result)): ?>
                <a href="update_status.php?id=<?php echo $side_task['id']; ?>" class="sidebar-task-item">

                    <!-- Indikator status -->
                    <span class="status-dot <?php echo strtolower($side_task['status']); ?>"></span>

                    <!-- Judul tugas -->
                    <span class="task-label"><?php echo htmlspecialchars($side_task['title']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>

        <!-- Logout -->
        <a href="../logout.php" class="nav-link logout-link">Keluar Akun</a>
    </aside>


    <!-- =====================
         MAIN CONTENT
    ====================== -->
    <main class="main-content">

        <!-- Header -->
        <header class="top-bar">
            <div class="welcome-text">
                <h1>Tambah Tugas</h1>
                <p>Buat tugas baru untuk diri sendiri.</p>
            </div>

            <!-- Tombol kembali -->
            <a href="dashboard.php" class="btn btn-outline">Kembali</a>
        </header>

        <!-- Menampilkan error jika ada -->
        <?php if ($error): ?>
            <div style="color:red;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Form tambah tugas -->
        <div class="card">
            <form method="POST" enctype="multipart/form-data">

                <!-- Input judul -->
                <input type="text" name="title" placeholder="Judul" required>

                <!-- Input deskripsi -->
                <textarea name="description" required></textarea>

                <!-- Input deadline -->
                <input type="date" name="due_date" required>

                <!-- Upload file -->
                <input type="file" name="attachment">

                <!-- Tombol submit -->
                <button type="submit" name="add_task">Simpan</button>

            </form>
        </div>

    </main>
</div>
</body>
</html>