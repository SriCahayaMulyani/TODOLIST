<?php
// Memulai session untuk menyimpan data login
session_start();

// Menghubungkan ke file config (database)
require_once '../config.php';

// Cek apakah user sudah login dan memiliki role "user"
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php"); // jika tidak, kembali ke login
    exit;
}

// Ambil user_id dari session
$user_id = $_SESSION['user_id'];

// Ambil id tugas dari URL
$id = $_GET['id'];

// =====================
// AMBIL DATA TUGAS
// =====================

// Query untuk mengambil data tugas berdasarkan id dan user
$query = "SELECT * FROM tasks WHERE id = $id AND user_id = $user_id";
$result = mysqli_query($conn, $query);

// Mengubah hasil query menjadi array
$task = mysqli_fetch_assoc($result);

// Jika tugas tidak ditemukan, kembali ke dashboard
if (!$task) {
    header("Location: dashboard.php");
    exit;
}

// =====================
// SIDEBAR
// =====================

// Ambil semua tugas untuk ditampilkan di sidebar
$sidebar_query = "SELECT id, title, status FROM tasks WHERE user_id = $user_id ORDER BY due_date ASC";
$sidebar_result = mysqli_query($conn, $sidebar_query);

// =====================
// PROSES UPDATE STATUS
// =====================

if (isset($_POST['update_status'])) {

    // Ambil status saat ini
    $current_status = $task['status'];

    // Default status berikutnya sama
    $next_status = $current_status;

    // Ambil file laporan lama (jika ada)
    $report_file = $task['report_image'];

    // Jika status masih "Do"
    if ($current_status == 'Do') {

        // Ubah menjadi "Doing"
        $next_status = 'Doing';

    } elseif ($current_status == 'Doing') {

        // Jika sedang dikerjakan → ubah jadi selesai
        $next_status = 'Done';

        // =====================
        // UPLOAD FILE BUKTI
        // =====================

        // Cek apakah file diupload
        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {

            // Format file yang diperbolehkan
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];

            // Ambil ekstensi file
            $fileExtension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

            // Validasi ekstensi
            if (in_array($fileExtension, $allowedExtensions)) {

                // Folder upload
                $target_dir = "../uploads/";

                // Jika folder belum ada, buat
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                // Buat nama file unik
                $report_file = time() . "_" . basename($_FILES["file"]["name"]);

                // Path tujuan file
                $target_file = $target_dir . $report_file;

                // Pindahkan file ke folder uploads
                if (!move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
                    echo "Gagal upload file!";
                }

            } else {
                // Jika format tidak sesuai
                echo "Format file tidak didukung!";
            }

        } else {
            // Jika user tidak upload file
            echo "File wajib diupload!";
        }
    }

    // =====================
    // UPDATE DATABASE
    // =====================

    $update_query = "UPDATE tasks 
                     SET status = '$next_status', report_image = '$report_file' 
                     WHERE id = $id AND user_id = $user_id";

    // Jalankan query update
    if (mysqli_query($conn, $update_query)) {

        // Jika berhasil, kembali ke dashboard
        header("Location: dashboard.php");
        exit;

    } else {
        echo "Gagal update status!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <!-- Agar responsive -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Progres | TaskFlow</title>

    <!-- CSS -->
    <link rel="stylesheet" href="../style.css">
</head>

<body>

<div class="app-container">

    <!-- =====================
         SIDEBAR
    ====================== -->
    <aside class="sidebar">

        <!-- Logo -->
        <div class="sidebar-logo">TodoList.</div>

        <!-- Menu -->
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">Tugas Saya</a>
            </li>
        </ul>

        <!-- Daftar tugas -->
        <div class="sidebar-tasks">
            <h4>Daftar Tugas Anda</h4>

            <?php while ($side_task = mysqli_fetch_assoc($sidebar_result)): ?>
                <a href="update_status.php?id=<?php echo $side_task['id']; ?>" 
                   class="sidebar-task-item <?php echo $id == $side_task['id'] ? 'active' : ''; ?>">

                    <!-- Status -->
                    <span class="status-dot <?php echo strtolower($side_task['status']); ?>"></span>

                    <!-- Judul -->
                    <span class="task-label"><?php echo htmlspecialchars($side_task['title']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>

        <!-- Logout -->
        <a href="../logout.php" class="nav-link logout-link">Logout</a>
    </aside>


    <!-- =====================
         MAIN CONTENT
    ====================== -->
    <main class="main-content">

        <!-- Header -->
        <header class="top-bar">
            <div class="welcome-text">
                <h1>Update Progres Tugas</h1>
                <p>Fokus dan selesaikan tugas satu per satu.</p>
            </div>

            <!-- Tombol kembali -->
            <a href="dashboard.php" class="btn btn-outline">Kembali</a>
        </header>

        <!-- Card utama -->
        <div class="card">

            <!-- Judul & deskripsi tugas -->
            <div style="text-align: center;">
                <h2><?php echo htmlspecialchars($task['title']); ?></h2>
                <p><?php echo htmlspecialchars($task['description']); ?></p>
            </div>

            <!-- FORM -->
            <form method="POST" enctype="multipart/form-data">

                <!-- Jika status masih "Do" -->
                <?php if ($task['status'] == 'Do'): ?>

                    <!-- Tombol mulai -->
                    <button type="submit" name="update_status">
                        MULAI KERJAKAN SEKARANG
                    </button>

                <!-- Jika status "Doing" -->
                <?php elseif ($task['status'] == 'Doing'): ?>

                    <!-- Upload bukti -->
                    <div class="form-group">
                        <label>Upload Bukti (Wajib)</label>
                        <input type="file" name="file" required>
                    </div>

                    <!-- Tombol selesai -->
                    <button type="submit" name="update_status">
                        SELESAIKAN TUGAS
                    </button>

                <!-- Jika sudah selesai -->
                <?php elseif ($task['status'] == 'Done'): ?>

                    <div style="text-align:center;">
                        <h3>✅ Tugas Selesai</h3>

                        <!-- Jika ada file bukti -->
                        <?php if ($task['report_image']): ?>
                            <a href="../uploads/<?php echo $task['report_image']; ?>" target="_blank">
                                Lihat / Download File
                            </a>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>

            </form>

        </div>

    </main>
</div>

</body>
</html>