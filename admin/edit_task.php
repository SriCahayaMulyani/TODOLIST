<?php
require_once '../config.php';

// =====================
// CEK AKSES ADMIN
// =====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// =====================
// AMBIL ID TUGAS (AMAN)
// =====================
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// =====================
// AMBIL DATA TUGAS
// =====================
$query = "SELECT * FROM tasks WHERE id = $id LIMIT 1";
$result = mysqli_query($conn, $query);
$task = mysqli_fetch_assoc($result);

// Kalau data tidak ditemukan
if (!$task) {
    die("Tugas tidak ditemukan!");
}

// Format tanggal aman untuk input date
$due = '';
if (!empty($task['due_date'])) {
    $due = date('Y-m-d', strtotime($task['due_date']));
}

// =====================
// PROSES EDIT TUGAS
// =====================
if (isset($_POST['edit_task'])) {

    if ($task['status'] == 'Done') {

        echo "<script>alert('Tugas sudah selesai dan tidak bisa diedit!');</script>";

    } else {

        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $due_date = $_POST['due_date'];

        // VALIDASI: tidak boleh tanggal lewat
        if ($due_date < date('Y-m-d')) {
            echo "<script>alert('Deadline tidak boleh tanggal yang sudah lewat!');</script>";
        } else {

            $update_query = "UPDATE tasks 
                             SET description = '$description', due_date = '$due_date' 
                             WHERE id = $id";

            if (mysqli_query($conn, $update_query)) {
                header("Location: dashboard.php");
                exit;
            }
        }
    }
}

// =====================
// SIDEBAR
// =====================
$sidebar_query = "SELECT id, title, status FROM tasks ORDER BY due_date ASC";
$sidebar_result = mysqli_query($conn, $sidebar_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Detail Tugas | TaskFlow</title>

    <link rel="stylesheet" href="../style.css">
</head>

<body>
<div class="app-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">TodoList</div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="add_task.php" class="nav-link">Tambah Tugas</a></li>
        </ul>

        <div class="sidebar-tasks">
            <h4>Semua Tugas</h4>

            <?php while ($side_task = mysqli_fetch_assoc($sidebar_result)): ?>
                <a href="edit_task.php?id=<?php echo $side_task['id']; ?>" 
                   class="sidebar-task-item <?php echo $id == $side_task['id'] ? 'active' : ''; ?>">

                    <span class="status-dot <?php echo strtolower($side_task['status']); ?>"></span>

                    <span class="task-label">
                        <?php echo htmlspecialchars($side_task['title']); ?>
                    </span>
                </a>
            <?php endwhile; ?>
        </div>

        <a href="../logout.php" class="nav-link logout-link">Logout</a>
    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <header class="top-bar">
            <div class="welcome-text">
                <h1>Perbarui Tugas</h1>
                <p>Sesuaikan instruksi dan batas waktu pengerjaan.</p>
            </div>

            <a href="dashboard.php" class="btn btn-outline">Batal Perubahan</a>
        </header>

        <div class="card" style="max-width: 600px;">

            <div style="margin-bottom: 25px;">
                <span class="badge badge-do">JUDUL TUGAS</span>

                <h3 style="margin-top: 8px;">
                    <?php echo htmlspecialchars($task['title']); ?>
                </h3>
            </div>

            <form method="POST">

                <div class="form-group">
                    <label>Revisi Deskripsi</label>

                    <textarea name="description" class="form-input" rows="5" required
                    <?php echo ($task['status'] == 'Done') ? 'disabled' : ''; ?>>
<?php echo htmlspecialchars($task['description']); ?>
                    </textarea>
                </div>

                <div class="form-group">
                    <label>Ubah Tanggal Deadline</label>

                    <input type="date" name="due_date" class="form-input"
                    value="<?php echo $due; ?>"
                    min="<?php echo date('Y-m-d'); ?>"
                    required
                    <?php echo ($task['status'] == 'Done') ? 'disabled' : ''; ?>>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" name="edit_task" class="btn btn-primary"
                    style="width: 100%;"
                    <?php echo ($task['status'] == 'Done') ? 'disabled' : ''; ?>>
                        SIMPAN PERUBAHAN
                    </button>
                </div>

                <?php if ($task['status'] == 'Done'): ?>
                    <p style="margin-top: 15px; color: red; font-size: 13px;">
                        ⚠️ Tugas sudah selesai dan tidak dapat diedit.
                    </p>
                <?php endif; ?>

            </form>

        </div>

    </main>
</div>
</body>
</html>