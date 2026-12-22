<?php
/**
 * BLOK PHP ATAS: admin/returns.php
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada admin/returns.php
 * dengan blok ini. Bagian HTML di bawahnya (termasuk blok denda inline) TIDAK berubah.
 * ----------------------------------------------------------------------------
 * Penerapan:
 *  - POLA FACTORY  : guard requireRole('admin').
 *  - POLA OBSERVER : konfirmasi pengembalian diumumkan via LoanSubject ->
 *    StockManager menambah stok (kecuali Hilang/Rusak Berat), UINotifier mencatat.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Kecil) GUARD STATUS di confirm_return. Dulu handler POST tidak mengecek
 *    status pinjaman: mengirim ulang form konfirmasi (atau POST palsu) untuk
 *    pinjaman yang SUDAH returned menambah stok lagi dua kali. Kini hanya
 *    pinjaman berstatus 'borrowed' yang bisa dikonfirmasi pengembaliannya.
 */

session_start();
require '../db.php';

// === POLA FACTORY (guard) ===
requireRole('admin');

// === POLA OBSERVER ===
$loanSubject = buildLoanSubject();

$searchResult = null;
$message = "";

$pendingLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();

// 1. Proses Pencarian ID (tidak berubah)
if (isset($_POST['search_id'])) {
    $id = $_POST['search_id'];
    $stmt = $pdo->prepare("SELECT loans.*, items.name as item_name, users.name as user_name 
                       FROM loans 
                       JOIN items ON loans.item_id = items.id 
                       JOIN users ON loans.user_id = users.id 
                       WHERE loans.id = ? AND loans.status IN ('borrowed')");
    $stmt->execute([$id]);
    $searchResult = $stmt->fetch();
}

// 2. Proses Konfirmasi Pengembalian -> via Observer
if (isset($_POST['confirm_return'])) {
    $loanId    = (int) $_POST['loan_id'];
    $condition = $_POST['condition'];
    $totalFine = $_POST['total_fine'];
    $extraCost = $_POST['extra_cost'] ?? 0;

    // === BUGFIX: GUARD STATUS — hanya pinjaman 'borrowed' yang bisa dikonfirmasi ===
    $stmtStatus = $pdo->prepare("SELECT item_id, status FROM loans WHERE id = ?");
    $stmtStatus->execute([$loanId]);
    $loanRow = $stmtStatus->fetch();

    if (!$loanRow) {
        echo "<script>alert('Peminjaman #{$loanId} tidak ditemukan.'); window.location.href='returns.php';</script>";
        exit;
    }
    if ($loanRow['status'] !== 'borrowed') {
        $cur = $loanRow['status'];
        echo "<script>alert('GAGAL! Peminjaman #{$loanId} tidak sedang dipinjam (status saat ini: {$cur}). Tidak bisa dikonfirmasi kembali.'); window.location.href='returns.php';</script>";
        exit;
    }

    $itemId = (int) $loanRow['item_id'];

    // Persist status + field pengembalian, lalu umumkan via Subject.
    // StockManager: available + 1 KECUALI kondisi Hilang / Rusak Berat.
    $pdo->beginTransaction();
    try {
        $sql = "UPDATE loans SET status='returned', return_date=CURDATE(), condition_return=?, fine=?, extra_cost=? WHERE id=?";
        $pdo->prepare($sql)->execute([$condition, $totalFine, $extraCost, $loanId]);

        $loanSubject->setStatus($loanId, 'returned', [
            'item_id'   => $itemId,
            'condition' => $condition,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if ($condition === 'Hilang' || $condition === 'Rusak Berat') {
        $message = "Barang Rusak/Hilang. Stok tidak dikembalikan.";
    }

    echo "<script>alert('Pengembalian Berhasil! " . $message . "'); window.location.href='returns.php';</script>";
}

// 3. Ambil Daftar Peminjaman Aktif (tidak berubah)
$activeLoans = $pdo->query("SELECT loans.id, items.name as item_name, users.name as user_name, loans.status 
                            FROM loans 
                            JOIN items ON loans.item_id = items.id 
                            JOIN users ON loans.user_id = users.id 
                            WHERE loans.status IN ('borrowed')
                            ORDER BY loans.id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Barang</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <div class="admin-layout">

        <!-- =========================
         SIDEBAR
    ========================== -->
        <aside class="sidebar">

            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-cubes"></i>
                </div>

                <span class="logo-text">Admin Panel</span>
            </div>

            <ul class="sidebar-menu">

                <li>
                    <button onclick="window.location.href='index.php'">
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
                    <button class="active">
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


        <!-- =========================
         MAIN CONTENT
    ========================== -->
        <main class="main-content">

            <!-- PAGE HEADER -->
            <div class="page-header">

                <div>
                    <h2>Pengembalian Barang</h2>
                    <p>Kelola pengembalian barang dan proses denda peminjaman.</p>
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


            <!-- =========================
             ACTIVE LOANS
        ========================== -->
            <div class="content-card-returns">

                <div class="card-header">

                    <div class="card-title">

                        <div class="card-title-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>

                        <div>
                            <h3>Daftar Peminjaman Aktif</h3>
                            <p>Pilih peminjaman untuk memproses pengembalian.</p>
                        </div>

                    </div>

                </div>


                <div class="card-body">

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Barang</th>
                                    <th>Peminjam</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($activeLoans)): ?>

                                    <?php foreach ($activeLoans as $al): ?>

                                        <tr>

                                            <td>
                                                <span class="loan-id">
                                                    #<?= $al['id'] ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="item-name">

                                                    <div class="item-icon">
                                                        <i class="fas fa-box"></i>
                                                    </div>

                                                    <span>
                                                        <?= htmlspecialchars($al['item_name']) ?>
                                                    </span>

                                                </div>

                                            </td>

                                            <td>

                                                <div class="borrower">

                                                    <div class="borrower-avatar">
                                                        <i class="fas fa-user"></i>
                                                    </div>

                                                    <span>
                                                        <?= htmlspecialchars($al['user_name']) ?>
                                                    </span>

                                                </div>

                                            </td>

                                            <td>

                                                <span class="status-badge status-<?= htmlspecialchars($al['status']) ?>">
                                                    <?= ucfirst(htmlspecialchars($al['status'])) ?>
                                                </span>

                                            </td>

                                            <td>

                                                <button
                                                    onclick="autoProcess(<?= $al['id'] ?>)"
                                                    class="btn btn-primary">
                                                    <i class="fas fa-check"></i>
                                                    Proses
                                                </button>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5">

                                            <div class="empty-state">

                                                <div class="empty-state-icon">
                                                    <i class="fas fa-check"></i>
                                                </div>

                                                <h4>Tidak Ada Peminjaman Aktif</h4>

                                                <p>
                                                    Semua barang telah dikembalikan atau belum ada peminjaman aktif.
                                                </p>

                                            </div>

                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- =========================
             SEARCH FORM
        ========================== -->
            <form method="POST" id="searchForm" style="display:none;">

                <input
                    type="number"
                    name="search_id"
                    id="searchInput">

                <button type="submit" name="search_btn">
                    Search
                </button>

            </form>


            <!-- =========================
             PROCESS RETURN
        ========================== -->

            <?php if ($searchResult):

                // --- LOGIKA PERHITUNGAN DENDA (AMAN) ---
                $today = new DateTime();
                $due = new DateTime($searchResult['end_date']);
                $diff = $today->diff($due);
                $daysLate = $diff->invert ? $diff->days : 0;

                $lateFine = $daysLate * 5000;

                // Pastikan extraCost terdefinisi
                $extraCost = isset($_POST['extra_cost'])
                    ? $_POST['extra_cost']
                    : 0;

                // Hitung Total
                $totalFine = $lateFine + $extraCost;

            ?>

                <div class="process-card">

                    <!-- PROCESS HEADER -->
                    <div class="process-header">

                        <div class="process-header-content">

                            <div class="process-icon">
                                <i class="fas fa-clipboard-check"></i>
                            </div>

                            <div>

                                <h3>
                                    Proses Pengembalian
                                </h3>

                                <p>
                                    Periksa kondisi barang dan biaya sebelum menyelesaikan pengembalian.
                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- PROCESS BODY -->
                    <div class="process-body">

                        <!-- INFO PEMINJAMAN -->
                        <div class="loan-info">

                            <div class="info-box">

                                <span class="info-label">
                                    Barang
                                </span>

                                <span class="info-value">
                                    <?= htmlspecialchars($searchResult['item_name']) ?>
                                </span>

                            </div>


                            <div class="info-box">

                                <span class="info-label">
                                    Peminjam
                                </span>

                                <span class="info-value">
                                    <?= htmlspecialchars($searchResult['user_name']) ?>
                                </span>

                            </div>


                            <div class="info-box">

                                <span class="info-label">
                                    Jatuh Tempo
                                </span>

                                <span class="info-value">
                                    <?= htmlspecialchars($searchResult['end_date']) ?>
                                </span>

                            </div>


                            <div class="info-box">

                                <span class="info-label">
                                    Keterlambatan
                                </span>

                                <span class="info-value">

                                    <?= $daysLate ?> hari

                                    <?php if ($daysLate > 0): ?>
                                        <span class="late-badge">
                                            Terlambat
                                        </span>
                                    <?php endif; ?>

                                </span>

                            </div>

                        </div>


                        <!-- RINCIAN PEMBAYARAN -->
                        <div class="payment-box">

                            <div class="payment-title">
                                <i class="fas fa-money-bill-wave"></i>
                                Rincian Pembayaran
                            </div>

                            <div class="payment-content">

                                <div class="payment-row">

                                    <span>
                                        Denda Keterlambatan
                                        (<?= $daysLate ?> hari)
                                    </span>

                                    <strong>
                                        Rp <?= number_format($lateFine) ?>
                                    </strong>

                                </div>


                                <div class="payment-row">

                                    <span>
                                        Biaya Tambahan
                                        <span class="admin-note">
                                            (Kerusakan/Hilang)
                                        </span>
                                    </span>

                                    <strong>
                                        Rp <?= number_format($extraCost) ?>
                                    </strong>

                                </div>


                                <div class="payment-row total">

                                    <span>
                                        TOTAL BAYAR
                                    </span>

                                    <strong>
                                        Rp <?= number_format($totalFine) ?>
                                    </strong>

                                </div>

                            </div>

                        </div>


                        <!-- FORM PENGEMBALIAN -->
                        <div class="form-section">

                            <div class="form-section-title">
                                <i class="fas fa-edit"></i>
                                Detail Pengembalian
                            </div>


                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="loan_id"
                                    value="<?= $searchResult['id'] ?>">

                                <!-- Simpan Total Fine -->
                                <input
                                    type="hidden"
                                    name="total_fine"
                                    value="<?= $totalFine ?>">


                                <div class="form-group">

                                    <label for="condition">
                                        Kondisi Barang
                                    </label>

                                    <select
                                        name="condition"
                                        id="condition"
                                        class="form-control">

                                        <option value="Baik">
                                            Baik
                                        </option>

                                        <option value="Rusak Ringan">
                                            Rusak Ringan
                                        </option>

                                        <option value="Rusak Berat">
                                            Rusak Berat
                                        </option>

                                        <option value="Hilang">
                                            Hilang
                                        </option>

                                    </select>

                                </div>


                                <div class="form-group">

                                    <label for="extra_cost">
                                        Biaya Tambahan (Rp)
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="number"
                                        name="extra_cost"
                                        id="extra_cost"
                                        class="form-control"
                                        placeholder="Contoh: 50000"
                                        value="<?= htmlspecialchars($extraCost) ?>"
                                        min="0">

                                    <small class="form-help">
                                        Isi nominal denda ganti rugi atau perbaikan.
                                        Jika tidak ada biaya tambahan, isi 0.
                                    </small>

                                </div>


                                <button
                                    type="submit"
                                    name="confirm_return"
                                    class="submit-btn">
                                    <i class="fas fa-check-circle"></i>
                                    Simpan & Selesaikan Pengembalian
                                </button>

                            </form>

                        </div>

                    </div>

                </div>


            <?php elseif (isset($_POST['search_id'])): ?>

                <div class="error-message">

                    <i class="fas fa-exclamation-circle"></i>

                    <span>
                        ID tidak ditemukan atau barang sudah dikembalikan.
                    </span>

                </div>

            <?php endif; ?>


        </main>

    </div>


    <script>
        function autoProcess(id) {

            document.getElementById('searchInput').value = id;

            document.getElementById('searchForm').submit();

        }
    </script>

</body>

</html>
