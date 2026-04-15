<?php
// Menghubungkan ke file config (koneksi database + session)
require_once '../config.php';

// Login ke halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Proses ketika tombol "Simpan Tugas" ditekan
if (isset($_POST['add_task'])) {

    // Mengambil input dari form dan mengamankan dari SQL 
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $due_date = $_POST['due_date'];
    $user_id = $_POST['user_id'];
    $attachment_name = null; // default tidak ada file

    // 🔥 VALIDASI: tidak boleh tanggal yang sudah lewat
    if ($due_date < date('Y-m-d')) {
        die("Deadline tidak boleh tanggal yang sudah lewat!");
    }

    // Cek apakah ada file yang diupload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {

        // Daftar tipe file 
        $allowedTypes = [
            'image/jpeg', 'image/png',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        if (in_array($_FILES['attachment']['type'], $allowedTypes)) {

            $target_dir = '../uploads/';

            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $attachment_name = time() . '_' . basename($_FILES['attachment']['name']);

            move_uploaded_file($_FILES['attachment']['tmp_name'], $target_dir . $attachment_name);
        }
    }

    // Query untuk menyimpan data tugas ke database
    $query = "INSERT INTO tasks (title, description, due_date, user_id, attachment) 
              VALUES ('$title', '$description', '$due_date', '$user_id', '" . ($attachment_name ? mysqli_real_escape_string($conn, $attachment_name) : '') . "')";

    if (mysqli_query($conn, $query)) {
        header("Location: dashboard.php");
        exit;
    }
}

// Mengambil data user dengan role "user"
$user_query = "SELECT id, username FROM users WHERE role = 'user'";
$users = mysqli_query($conn, $user_query);

// Mengambil semua tugas untuk sidebar
$sidebar_query = "SELECT id, title, status FROM tasks ORDER BY due_date ASC";
$sidebar_result = mysqli_query($conn, $sidebar_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Tugas Baru | TaskFlow</title>

    <link rel="stylesheet" href="../style.css">

    <style>
        .form-container-focused {
            max-width: 700px;
            margin: 0 auto;
        }

        .input-group-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-section-title {
            font-size: 11px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section-title::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .helper-text {
            font-size: 12px;
            color: #94a3b8;
            margin-top: 6px;
            font-weight: 500;
        }
    </style>
</head>

<body>
<div class="app-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">TodoList</div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="add_task.php" class="nav-link active">Tambah Tugas</a></li>
        </ul>

        <div class="sidebar-tasks">
            <h4>Semua Tugas</h4>

            <?php while ($side_task = mysqli_fetch_assoc($sidebar_result)): ?>
                <a href="edit_task.php?id=<?php echo $side_task['id']; ?>" class="sidebar-task-item">
                    <span class="status-dot <?php echo strtolower($side_task['status']); ?>"></span>
                    <span class="task-label"><?php echo htmlspecialchars($side_task['title']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>

        <a href="../logout.php" class="nav-link logout-link">Logout</a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="form-container-focused">

            <header class="top-bar">
                <div class="welcome-text">
                    <h1>Buat Tugas Baru</h1>
                    <p>Berikan tugas anda kepada user.</p>
                </div>
            </header>

            <div class="card">
                <form method="POST" enctype="multipart/form-data">

                    <div class="form-section-title">Informasi Utama</div>

                    <div class="form-group">
                        <label>Judul</label>
                        <input type="text" name="title" class="form-input" required autofocus>
                    </div>

                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-input" rows="5" required></textarea>
                    </div>

                    <div class="form-section-title">Pengaturan & Penugasan</div>

                    <div class="input-group-grid">

                        <!-- 🔥 DEADLINE SUDAH DIBATASI -->
                        <div class="form-group">
                            <label>Deadline</label>
                            <input type="date"
                                   name="due_date"
                                   class="form-input"
                                   required
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <div class="form-group">
                            <label>Pilih User</label>
                            <select name="user_id" class="form-input" required>
                                <option value="">-- Pilih Pelaksana --</option>

                                <?php while($user = mysqli_fetch_assoc($users)): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <div style="margin-top: 24px; display:flex; gap:12px;">
                        <a href="dashboard.php" class="btn btn-outline" style="flex:1;">Batal</a>
                        <button type="submit" name="add_task" class="btn btn-primary" style="flex:2;">Simpan Tugas</button>
                    </div>

                </form>
            </div>

        </div>
    </main>
</div>
</body>
</html>