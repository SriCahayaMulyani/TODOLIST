<?php
require_once '../config.php';

// Cek login user
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil semua tugas user
$query = "SELECT * FROM tasks WHERE user_id = $user_id ORDER BY due_date ASC";
$result = mysqli_query($conn, $query);

// =====================
// FIX STATUS (ANTI ERROR)
// =====================

$status_counts = ['do' => 0, 'doing' => 0, 'done' => 0];

$status_res = mysqli_query($conn, "
    SELECT LOWER(TRIM(status)) as status, COUNT(*) AS total 
    FROM tasks 
    WHERE user_id = $user_id 
    GROUP BY LOWER(TRIM(status))
");

while ($r = mysqli_fetch_assoc($status_res)) {
    $status_counts[$r['status']] = $r['total'];
}

// SIDEBAR
$sidebar_query = "SELECT id, title, status FROM tasks WHERE user_id = $user_id ORDER BY due_date ASC";
$sidebar_result = mysqli_query($conn, $sidebar_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya | TaskFlow</title>
    <link rel="stylesheet" href="../style.css">

    <style>
        .task-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .task-title {
            font-size: 16px;
            font-weight: 700;
            color: #7e6704;
        }

        .task-desc {
            font-size: 14px;
            color: #000;
            margin-bottom: 20px;
            height: 45px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .task-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #f1f5f9;
        }

        .task-date {
            font-size: 12px;
            color: #94a3b8;
        }

        .task-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
<div class="app-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">TodoList</div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">Tugas Saya</a>
            </li>
        </ul>

        <div class="sidebar-tasks">
            <h4>Daftar Tugas Anda</h4>

            <?php while ($side_task = mysqli_fetch_assoc($sidebar_result)): ?>
                <?php $side_status = strtolower(trim($side_task['status'])); ?>
                <a href="update_status.php?id=<?php echo $side_task['id']; ?>" class="sidebar-task-item">
                    <span class="status-dot <?php echo $side_status; ?>"></span>
                    <span class="task-label"><?php echo htmlspecialchars($side_task['title']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>

        <!-- LOGOUT -->
        <a href="../logout.php" class="nav-link logout-link" onclick="return confirmLogout()">Logout</a>

    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <header class="top-bar">
            <div class="welcome-text">
                <h1>Halo, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋</h1>
                <p>Cek dan selesaikan tugas harian Anda.</p>
            </div>
        </header>

        <!-- STATISTIK -->
        <div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:18px;">

            <div class="card">
                <small>Open</small>
                <h2><?php echo $status_counts['do']; ?></h2>
            </div>

            <div class="card">
                <small>In Progress</small>
                <h2><?php echo $status_counts['doing']; ?></h2>
            </div>

            <div class="card">
                <small>Done</small>
                <h2><?php echo $status_counts['done']; ?></h2>
            </div>
        </div>

        <!-- LIST TUGAS -->
        <div class="task-grid">

            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $status = strtolower(trim($row['status'])); ?>

                <div class="card">

                    <div class="task-header">

                        <h3 class="task-title"><?php echo htmlspecialchars($row['title']); ?></h3>

                        <!-- ✅ STATUS FIX -->
                        <span class="badge badge-<?php echo $status; ?>">
                            <?php 
                                if($status == 'do') echo 'Open';
                                elseif($status == 'doing') echo 'In Progress';
                                elseif($status == 'done') echo 'Done';
                                else echo $row['status'];
                            ?>
                        </span>
                    </div>
                    
                    <p class="task-desc"><?php echo htmlspecialchars($row['description']); ?></p>
                    
                    <?php $img = !empty($row['report_image']) ? $row['report_image'] : $row['image']; ?>

                    <?php if ($img): ?>
                        <img src="../uploads/<?php echo htmlspecialchars($img); ?>" class="task-img">
                    <?php endif; ?>

                    <div class="task-meta">

                        <div class="task-date">
                            📅 <?php echo date('d M Y', strtotime($row['due_date'])); ?>
                        </div>

                        <div>
                            <?php if ($status != 'done'): ?>
                                <a href="update_status.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">
                                    Update Progres
                                </a>
                            <?php else: ?>
                                <a href="update_status.php?id=<?php echo $row['id']; ?>" class="btn btn-outline btn-sm">
                                    Lihat Detail
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($result) == 0): ?>
                <div class="card" style="text-align:center;">
                    <p>Belum ada tugas</p>
                </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<!-- SCRIPT LOGOUT -->
<script>
function confirmLogout() {
    return confirm('Apakah kamu yakin ingin logout?');
}
</script>

</body>
</html>