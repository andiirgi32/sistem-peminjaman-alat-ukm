<?php
session_start();
require '../db.php';
checkAuth();

requireRole('member');
// --- LOGIKA STATISTIK ---

// 1. Hitung Total Riwayat Peminjaman User
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE user_id = ?");
$stmtTotal->execute([$_SESSION['user_id']]);
$totalLoans = $stmtTotal->fetchColumn();

// 2. Hitung Barang yang Sedang Dipinjam
$stmtActive = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status IN ('approved', 'borrowed')");
$stmtActive->execute([$_SESSION['user_id']]);
$activeLoans = $stmtActive->fetchColumn();

// 3. Hitung Total Denda (Ambil kolom fine yang sudah total)
$stmtFine = $pdo->prepare("SELECT SUM(fine) FROM loans WHERE user_id = ? AND fine > 0");
$stmtFine->execute([$_SESSION['user_id']]);
$totalFines = $stmtFine->fetchColumn();
$totalFines = $totalFines ? $totalFines : 0; // Handle jika null

$stmtAllFine = $pdo->prepare("SELECT SUM(extra_cost) FROM loans WHERE user_id = ? AND extra_cost > 0");
$stmtAllFine->execute([$_SESSION['user_id']]);
$totalAllFines = $stmtAllFine->fetchColumn();
$totalAllFines = $totalAllFines ? $totalAllFines : 0; // Handle jika null

// --- AMBIL DATA RIWAYAT ---
$stmt = $pdo->prepare("SELECT loans.*, items.name as item_name, items.image 
                       FROM loans 
                       JOIN items ON loans.item_id = items.id 
                       WHERE loans.user_id = ? 
                       ORDER BY loans.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$loans = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Saya | UKM Inventaris</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

    <!-- =========================
         NAVBAR
    ========================== -->
    <nav class="navbar">
        <div class="nav-content">

            <!-- LOGO SAMA DENGAN HALAMAN KATALOG & DETAIL -->
            <a href="index.php" class="logo">
                <i class="fas fa-box-open"></i>
                <span>UKM Inventaris</span>
            </a>

            <div class="nav-actions">

                <button class="btn btn-primary"
                    onclick="window.location.href='index.php'">
                    <i class="fas fa-plus"></i>
                    <span>Pinjam Lagi</span>
                </button>

                <form action="../logout.php" method="POST">
                    <button class="btn btn-outline" type="submit" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </button>
                </form>

            </div>
        </div>
    </nav>


    <!-- =========================
         MAIN CONTENT
    ========================== -->

    <main class="main-content">

        <!-- WELCOME -->
        <div class="welcome">
            <h2>
                Halo, <?= htmlspecialchars($_SESSION['name']) ?>! 👋
            </h2>

            <p>
                Berikut adalah ringkasan aktivitas peminjamanmu.
            </p>
        </div>


        <!-- =========================
             STATISTIK
        ========================== -->

        <div class="stats-grid">

            <!-- TOTAL PEMINJAMAN -->
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-history"></i>
                </div>

                <div class="stat-value">
                    <?= $totalLoans ?>
                </div>

                <div class="stat-label">
                    Total Peminjaman
                </div>

            </div>


            <!-- BARANG DIPINJAM -->
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>

                <div class="stat-value">
                    <?= $activeLoans ?>
                </div>

                <div class="stat-label">
                    Barang Dipinjam
                </div>

            </div>


            <!-- TOTAL DENDA -->
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>

                <div class="stat-value danger">
                    Rp <?= number_format($totalFines + $totalAllFines) ?>
                </div>

                <div class="stat-label">
                    Total Denda
                </div>

            </div>

        </div>


        <!-- =========================
             RIWAYAT PEMINJAMAN
        ========================== -->

        <div class="section-header">

            <h3>
                Riwayat Peminjaman
            </h3>

            <span>
                <?= count($loans) ?> transaksi
            </span>

        </div>


        <div class="loan-grid">

            <?php if (count($loans) == 0): ?>

                <!-- EMPTY STATE -->

                <div class="empty-state">

                    <div class="empty-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>

                    <h4>
                        Belum Ada Riwayat
                    </h4>

                    <p>
                        Kamu belum memiliki riwayat peminjaman barang.
                    </p>

                    <button class="btn btn-primary"
                        onclick="window.location.href='index.php'">

                        <i class="fas fa-search"></i>
                        Cari Barang

                    </button>

                </div>

            <?php else: ?>

                <?php foreach ($loans as $loan):

                    /* =========================
                       STATUS
                    ========================== */

                    $badgeClass = 'status-returned';
                    $statusText = 'Selesai';
                    $icon = 'fa-check-circle';

                    if ($loan['status'] == 'pending') {

                        $badgeClass = 'status-pending';
                        $statusText = 'Menunggu';
                        $icon = 'fa-clock';
                    } elseif ($loan['status'] == 'approved') {

                        $badgeClass = 'status-approved';
                        $statusText = 'Siap Diambil';
                        $icon = 'fa-thumbs-up';
                    } elseif ($loan['status'] == 'borrowed') {

                        $badgeClass = 'status-borrowed';
                        $statusText = 'Sedang Dipinjam';
                        $icon = 'fa-box-open';
                    } elseif ($loan['status'] == 'rejected') {

                        $badgeClass = 'status-overdue';
                        $statusText = 'Ditolak';
                        $icon = 'fa-times-circle';
                    }


                    /* =========================
                       DENDA
                    ========================== */

                    $extraCost = isset($loan['extra_cost'])
                        ? (int)$loan['extra_cost']
                        : 0;

                    $fineTotal = (int)$loan['fine'];

                    /*
                     * Mempertahankan logic asli
                     * dari kode kamu.
                     */
                    $lateFineOnly = $fineTotal + $extraCost;

                    if ($lateFineOnly < 0) {
                        $lateFineOnly = 0;
                    }

                ?>

                    <!-- =========================
                         LOAN CARD
                    ========================== -->

                    <div class="loan-card">

                        <div class="loan-top">

                            <!-- ITEM -->
                            <div class="item-info">

                                <img
                                    src="../<?= htmlspecialchars($loan['image']) ?>"
                                    alt="<?= htmlspecialchars($loan['item_name']) ?>"
                                    class="item-image">

                                <div>

                                    <div class="item-name">
                                        <?= htmlspecialchars($loan['item_name']) ?>
                                    </div>

                                    <span class="item-id">
                                        ID Peminjaman #<?= $loan['id'] ?>
                                    </span>

                                </div>

                            </div>


                            <!-- STATUS -->
                            <span class="status-badge <?= $badgeClass ?>">

                                <i class="fas <?= $icon ?>"></i>

                                <?= $statusText ?>

                            </span>

                        </div>


                        <!-- INFO PEMINJAMAN -->

                        <div class="loan-info">

                            <div class="date-info">

                                <i class="far fa-calendar-alt"></i>

                                <span>
                                    <?= htmlspecialchars($loan['start_date']) ?>
                                    <strong>s/d</strong>
                                    <?= htmlspecialchars($loan['end_date']) ?>
                                </span>

                            </div>


                            <?php if (!empty($loan['purpose'])): ?>

                                <div class="purpose">

                                    <i class="fas fa-quote-left"></i>

                                    <?= htmlspecialchars($loan['purpose']) ?>

                                </div>

                            <?php endif; ?>


                            <!-- =========================
                                 INFORMASI PENGEMBALIAN
                            ========================== -->

                            <?php if ($loan['status'] == 'returned'): ?>

                                <div class="return-box">

                                    <div class="return-meta">

                                        <strong>Kondisi:</strong>
                                        <?= htmlspecialchars($loan['condition_return']) ?>

                                        &nbsp; • &nbsp;

                                        <strong>Tanggal:</strong>
                                        <?= htmlspecialchars($loan['return_date']) ?>

                                    </div>


                                    <?php if ($fineTotal > 0): ?>

                                        <!-- RINCIAN DENDA -->

                                        <div class="fine-grid">

                                            <div>

                                                <div class="fine-label">
                                                    Denda Telat
                                                </div>

                                                <div class="fine-value">
                                                    Rp <?= number_format($fineTotal) ?>
                                                </div>

                                            </div>


                                            <div>

                                                <div class="fine-label">
                                                    Biaya Tambahan
                                                </div>

                                                <div class="fine-value fine-extra">
                                                    + Rp <?= number_format($extraCost) ?>
                                                </div>

                                            </div>

                                        </div>


                                        <div class="total-fine">

                                            <span>
                                                TOTAL TAGIHAN
                                            </span>

                                            <span>
                                                Rp <?= number_format($lateFineOnly) ?>
                                            </span>

                                        </div>


                                    <?php elseif ($loan['condition_return'] != "Baik"): ?>

                                        <!-- TEPAT WAKTU + BIAYA TAMBAHAN -->

                                        <div class="on-time-extra">

                                            <span>
                                                <i class="fas fa-check"></i>
                                                Tepat Waktu, namun ada biaya tambahan
                                            </span>

                                            <strong>
                                                + Rp <?= number_format($extraCost) ?>
                                            </strong>

                                        </div>


                                        <div class="total-fine">

                                            <span>
                                                TOTAL TAGIHAN
                                            </span>

                                            <span>
                                                Rp <?= number_format($fineTotal + $extraCost) ?>
                                            </span>

                                        </div>


                                    <?php else: ?>

                                        <!-- TIDAK ADA DENDA -->

                                        <div class="on-time">

                                            <i class="fas fa-check-circle"></i>

                                            Tepat Waktu — Tidak Ada Denda

                                        </div>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </main>

</body>

</html>
