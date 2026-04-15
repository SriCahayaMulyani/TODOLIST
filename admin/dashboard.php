<?php
require_once '../config.php';

// Cek admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// =====================
// STATISTIK DASHBOARD
// =====================

$total_tasks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tasks"))['total'];
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"))['total'];
$total_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"))['total'];

// =====================
// STATUS
// =====================

$open = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total FROM tasks 
    WHERE LOWER(TRIM(status)) = 'do'
"))['total'];

$in_progress = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total FROM tasks 
    WHERE LOWER(TRIM(status)) = 'doing'
"))['total'];

$done = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total FROM tasks 
    WHERE LOWER(TRIM(status)) = 'done'
"))['total'];

// =====================
// DATA TABEL
// =====================

$query = "SELECT t.*, u.username as assigned_to 
          FROM tasks t 
          LEFT JOIN users u ON t.user_id = u.id 
          ORDER BY t.due_date ASC";

$result = mysqli_query($conn, $query);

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
    <title>Admin Panel | TaskFlow</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>
<div class="app-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">TodoList.</div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
            </li>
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

        <!-- Logout -->
        <a href="#" onclick="confirmLogout()" class="nav-link logout-link">Logout</a>
    </aside>


    <!-- MAIN -->
    <main class="main-content">

        <header class="top-bar">
            <div class="welcome-text">
                <h1>ADMIN</h1>
                <p>Pantau dan kelola semua tugas yang sedang berjalan.</p>
            </div>

            <a href="add_task.php" class="btn btn-primary">+ Buat Tugas Baru</a>
        </header>

        <!-- STATISTIK -->
        <div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px;">

            <div class="card" style="padding:14px;">
                <p style="font-size:12px;color:#94a3b8;margin:0;">Total Tugas</p>
                <h3><?php echo $total_tasks; ?></h3>
            </div>

            <div class="card" style="padding:14px;">
                <p style="font-size:12px;color:#94a3b8;margin:0;">Total Pengguna</p>
                <h3><?php echo $total_users; ?></h3>
            </div>

            <div class="card" style="padding:14px;">
                <p style="font-size:12px;color:#94a3b8;margin:0;">Total Admin</p>
                <h3><?php echo $total_admins; ?></h3>
            </div>

            <div class="card" style="padding:14px;">
                <p style="font-size:12px;color:#94a3b8;margin:0;">Tugas Berdasarkan Status</p>

                <p style="margin:5px 0 0;font-weight:700;">
                    Open: <?php echo $open; ?> |
                    In Progress: <?php echo $in_progress; ?> |
                    Done: <?php echo $done; ?>
                </p>
            </div>
        </div>

        <!-- TABEL -->
        <div class="card">
            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>Judul & Deskripsi</th>
                            <th>Deadline</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th>Lampiran</th>
                            <th>Pelaporan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php $status = strtolower(trim($row['status'])); ?>

                            <tr>
                                <td>
                                    <div><?php echo htmlspecialchars($row['title']); ?></div>
                                    <div><?php echo htmlspecialchars($row['description']); ?></div>
                                </td>

                                <td><?php echo date('d M Y', strtotime($row['due_date'])); ?></td>

                                <td><?php echo $row['assigned_to'] ?: 'Belum Ditugaskan'; ?></td>

                                <td>
                                    <span class="badge badge-<?php echo $status; ?>">
                                        <?php 
                                            if($status == 'do') echo 'Open';
                                            elseif($status == 'doing') echo 'In Progress';
                                            elseif($status == 'done') echo 'Done';
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($row['attachment'])): ?>
                                        <a href="#" onclick="openModal('../uploads/<?php echo htmlspecialchars($row['attachment']); ?>')">Lihat</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($row['report_image'])): ?>
                                        <a href="#" onclick="openModal('../uploads/<?php echo htmlspecialchars($row['report_image']); ?>')">Lihat</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="edit_task.php?id=<?php echo $row['id']; ?>">Edit</a>

                                    <!-- ✅ HAPUS (FIX TANPA UBAH TAMPILAN) -->
                                    <a href="#" onclick="confirmDelete(<?php echo $row['id']; ?>)" style="color:red;">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($result) == 0): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Belum ada tugas</td>
                            </tr>
                        <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

    </main>
</div>

<!-- MODAL -->
<div id="fileModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:9999; justify-content:center; align-items:center;">
    <div style="background:#fff; width:80%; height:80%; border-radius:10px; overflow:hidden; position:relative;">
        <span onclick="closeModal()" style="position:absolute; top:10px; right:15px; font-size:20px; cursor:pointer;">✖</span>
        <iframe id="fileFrame" src="" style="width:100%; height:100%; border:none;"></iframe>
    </div>
</div>

<script>
function openModal(fileUrl) {
    document.getElementById("fileModal").style.display = "flex";
    document.getElementById("fileFrame").src = fileUrl;
}

function closeModal() {
    document.getElementById("fileModal").style.display = "none";
    document.getElementById("fileFrame").src = "";
}

// Logout
function confirmLogout() {
    if (confirm("Apakah kamu yakin ingin logout?")) {
        window.location.href = "../logout.php";
    }
}

// ✅ KONFIRMASI HAPUS
function confirmDelete(id) {
    if (confirm("Hapus tugas ini secara permanen?")) {
        window.location.href = "delete_task.php?id=" + id;
    }
}
</script>

</body>
</html>