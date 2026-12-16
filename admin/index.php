<?php
session_start();
require '../db.php';
checkAuth();

// Cek Role Admin
requireRole('admin');

// Hitung Statistik
$totalItems = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$activeLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='borrowed'")->fetchColumn();
$pendingLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();

// Peminjaman Terbaru
$recent = $pdo->query("SELECT loans.*, items.name as item_name, users.name as user_name 
                       FROM loans JOIN items ON loans.item_id = items.id 
                       JOIN users ON loans.user_id = users.id 
                       ORDER BY loans.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        rel="stylesheet">

    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"> -->

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-cubes"></i>
                </div>

                <span class="logo-text">Admin Panel</span>
            </div>

            <ul class="sidebar-menu">

                <li>
                    <button class="active" onclick="window.location.href='index.php'">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </button>
                </li>

                <li>
                    <button onclick="window.location.href='inventory.php'">
                        <i class="fas fa-box"></i>
                        <span>Inventaris</span>
                    </button>
                </li>
                <li><button class="" onclick="window.location.href='categories.php'"><i class="fas fa-tags"></i><span>Kategori</span></button></li>

                <li>
                    <button onclick="window.location.href='approvals.php'">
                        <i class="fas fa-check-circle"></i>
                        Persetujuan <?php if ($pendingLoans > 0) { ?><span class="nontifikasi"><?= $pendingLoans ?></span><?php } ?>
                    </button>
                </li>

                <li>
                    <button onclick="window.location.href='returns.php'">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Pengembalian</span>
                    </button>
                </li>

                <li>
                    <form action="../logout.php" method="POST">
                        <button type="submit" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </li>

            </ul>

        </aside>


        <!-- MAIN -->
        <main class="main-content">

            <!-- HEADER -->
            <div class="page-header">

                <div>
                    <h2>Dashboard Utama</h2>
                    <p>Ringkasan aktivitas peminjaman dan inventaris.</p>
                </div>

                <div class="admin-profile">
                    <div class="admin-avatar">
                        <i class="fas fa-user"></i>
                    </div>

                    <div>
                        <strong><?= $_SESSION['name'] ?></strong>
                        <small><?= $_SESSION['role'] ?></small>
                    </div>
                </div>

            </div>


            <!-- STATISTICS -->
            <div class="stats-grid">

                <!-- TOTAL BARANG -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div>
                            <div class="stat-label">TOTAL BARANG</div>
                            <div class="stat-value">
                                <?= $totalItems ?>
                            </div>
                        </div>

                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>

                </div>


                <!-- SEDANG DIPINJAM -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div>
                            <div class="stat-label">SEDANG DIPINJAM</div>
                            <div class="stat-value">
                                <?= $activeLoans ?>
                            </div>
                        </div>

                        <div class="stat-icon">
                            <i class="fas fa-hand-holding"></i>
                        </div>
                    </div>

                </div>


                <!-- MENUNGGU -->
                <div class="stat-card warning">

                    <div class="stat-top">
                        <div>
                            <div class="stat-label">MENUNGGU PERSETUJUAN</div>
                            <div class="stat-value">
                                <?= $pendingLoans ?>
                            </div>
                        </div>

                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>

                </div>

            </div>


            <!-- RECENT LOANS -->
            <div class="content-card">

                <div class="section-header">

                    <div class="section-title">

                        <div class="section-title-icon">
                            <i class="fas fa-history"></i>
                        </div>

                        <div>
                            <h3>Peminjaman Terbaru</h3>
                            <p>Aktivitas peminjaman terakhir</p>
                        </div>

                    </div>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Barang</th>
                                <th>Peminjam</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recent) > 0): ?>

                                <?php foreach ($recent as $r): ?>

                                    <tr>

                                        <td>
                                            <span class="id-badge">
                                                #<?= $r['id'] ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="item-name">
                                                <?= htmlspecialchars($r['item_name']) ?>
                                            </span>
                                        </td>

                                        <td>

                                            <div class="user-name-dash">

                                                <div class="user-mini">
                                                    <i class="fas fa-user"></i>
                                                </div>

                                                <?= htmlspecialchars($r['user_name']) ?>

                                            </div>

                                        </td>

                                        <td>

                                            <span class="status-badge status-<?= htmlspecialchars($r['status']) ?>">
                                                <?= htmlspecialchars($r['status']) ?>
                                            </span>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="4" class="text-center py-5">

                                        <div style="color:#9b8f8f;">

                                            <i class="fas fa-inbox fa-2x mb-3"></i>

                                            <div>
                                                Belum ada data peminjaman.
                                            </div>

                                        </div>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>

    </div>

</body>

</html>
