<?php
/**
 * BLOK PHP ATAS: admin/approvals.php
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada admin/approvals.php
 * dengan blok ini. Bagian HTML di bawahnya TIDAK berubah.
 * ----------------------------------------------------------------------------
 * Penerapan:
 *  - POLA FACTORY  : guard requireRole('admin') mengganti blok if role manual.
 *  - POLA OBSERVER : setiap perubahan status peminjaman diumumkan via
 *    LoanSubject -> StockManager & UINotifier bereaksi otomatis.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Kecil) GUARD STATUS SEBELUM MEMPROSES. Dulu link approve/handover/reject
 *    bisa dibuka ulang tanpa cek status sebelumnya: link serah terima yang
 *    dibuka dua kali mengurangi stok DUA KALI, dan link approve bisa
 *    "memundurkan" pinjaman yang sudah borrowed kembali ke approved.
 *    Kini: approve & reject hanya boleh untuk status 'pending',
 *    handover hanya boleh untuk status 'approved'.
 */

session_start();
require '../db.php';

// === POLA FACTORY (guard) ===
requireRole('admin');

// === POLA OBSERVER === bangun Subject + Observer default (StockManager + UINotifier)
$loanSubject = buildLoanSubject();

// 1. Proses Setujui (Jadi Approved) + CEK STOK
if (isset($_GET['action']) && isset($_GET['id']) && $_GET['action'] == 'approve') {
    $id = (int) $_GET['id'];

    // === BUGFIX: GUARD STATUS — hanya pengajuan 'pending' yang bisa disetujui ===
    $stmtLoan = $pdo->prepare("SELECT item_id, status FROM loans WHERE id = ?");
    $stmtLoan->execute([$id]);
    $loanRow = $stmtLoan->fetch();

    if (!$loanRow) {
        echo "<script>alert('Peminjaman #{$id} tidak ditemukan.'); window.location.href='approvals.php';</script>";
        exit;
    }
    if ($loanRow['status'] !== 'pending') {
        echo "<script>alert('GAGAL! Peminjaman #{$id} sudah diproses (status saat ini: {$loanRow['status']}). Hanya pengajuan berstatus pending yang bisa disetujui.'); window.location.href='approvals.php';</script>";
        exit;
    }

    $itemId = (int) $loanRow['item_id'];

    // --- CEK STOK: tolak persetujuan bila available 0 ---
    $stmtItem = $pdo->prepare("SELECT available FROM items WHERE id = ?");
    $stmtItem->execute([$itemId]);
    $available = (int) $stmtItem->fetchColumn();

    if ($available <= 0) {
        echo "<script>alert('GAGAL! Stok barang kosong/tidak cukup. Tidak bisa disetujui.'); window.location.href='approvals.php';</script>";
        exit;
    }

    // Persist status baru, lalu umumkan ke Observer dalam satu transaksi.
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE loans SET status='approved' WHERE id=?")->execute([$id]);
        $loanSubject->setStatus($id, 'approved', ['item_id' => $itemId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    header("Location: approvals.php");
    exit;
}

// 2. Proses Barang Diambil (Jadi Borrowed) -> Stok Berkurang via Observer
if (isset($_GET['action']) && isset($_GET['id']) && $_GET['action'] == 'handover') {
    $id = (int) $_GET['id'];

    // === BUGFIX: GUARD STATUS — hanya 'approved' yang bisa diserahterimakan.
    // Membuka ulang link serah terima tidak lagi mengurangi stok dua kali. ===
    $stmtLoan = $pdo->prepare("SELECT item_id, status FROM loans WHERE id = ?");
    $stmtLoan->execute([$id]);
    $loanRow = $stmtLoan->fetch();

    if (!$loanRow) {
        echo "<script>alert('Peminjaman #{$id} tidak ditemukan.'); window.location.href='approvals.php';</script>";
        exit;
    }
    if ($loanRow['status'] !== 'approved') {
        echo "<script>alert('GAGAL! Peminjaman #{$id} tidak berstatus approved (status saat ini: {$loanRow['status']}). Hanya pinjaman yang sudah disetujui yang bisa diserahterimakan.'); window.location.href='approvals.php';</script>";
        exit;
    }

    $itemId = (int) $loanRow['item_id'];

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE loans SET status='borrowed' WHERE id=?")->execute([$id]);
        // Observer StockManager otomatis: available = available - 1
        $loanSubject->setStatus($id, 'borrowed', ['item_id' => $itemId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    echo "<script>alert('Barang berhasil diberikan ke peminjam.'); window.location.href='approvals.php';</script>";
    exit;
}

// 3. Proses Tolak
if (isset($_GET['action']) && isset($_GET['id']) && $_GET['action'] == 'reject') {
    $id = (int) $_GET['id'];

    // === BUGFIX: GUARD STATUS — hanya 'pending' yang bisa ditolak ===
    $stmtLoan = $pdo->prepare("SELECT item_id, status FROM loans WHERE id = ?");
    $stmtLoan->execute([$id]);
    $loanRow = $stmtLoan->fetch();

    if (!$loanRow) {
        echo "<script>alert('Peminjaman #{$id} tidak ditemukan.'); window.location.href='approvals.php';</script>";
        exit;
    }
    if ($loanRow['status'] !== 'pending') {
        echo "<script>alert('GAGAL! Peminjaman #{$id} sudah diproses (status saat ini: {$loanRow['status']}). Hanya pengajuan berstatus pending yang bisa ditolak.'); window.location.href='approvals.php';</script>";
        exit;
    }

    $itemId = (int) $loanRow['item_id'];

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE loans SET status='rejected' WHERE id=?")->execute([$id]);
        $loanSubject->setStatus($id, 'rejected', ['item_id' => $itemId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    header("Location: approvals.php");
    exit;
}

// --- AMBIL DATA (tidak berubah) ---
$loans = $pdo->query("SELECT loans.*, items.name as item_name, users.name as user_name 
                      FROM loans 
                      JOIN items ON loans.item_id = items.id 
                      JOIN users ON loans.user_id = users.id 
                      WHERE loans.status IN ('pending', 'approved')
                      ORDER BY loans.created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Persetujuan Peminjaman</title>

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

                <span class="logo-text">
                    Admin Panel
                </span>

            </div>


            <ul class="sidebar-menu">

                <li>

                    <button onclick="window.location.href='index.php'">

                        <i class="fas fa-home"></i>

                        <span>
                            Dashboard
                        </span>

                    </button>

                </li>


                <li>

                    <button onclick="window.location.href='inventory.php'">

                        <i class="fas fa-box"></i>

                        <span>
                            Inventaris
                        </span>

                    </button>

                </li>

                <li><button class="" onclick="window.location.href='categories.php'"><i class="fas fa-tags"></i><span>Kategori</span></button></li>


                <li>

                    <button class="active">

                        <i class="fas fa-check-circle"></i>

                        <span>
                            Persetujuan
                        </span>

                    </button>

                </li>


                <li>

                    <button onclick="window.location.href='returns.php'">

                        <i class="fas fa-exchange-alt"></i>

                        <span>
                            Pengembalian
                        </span>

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


            <!-- HEADER -->

            <div class="page-header">

                <div>

                    <h2>
                        Persetujuan & Serah Terima
                    </h2>

                    <p>
                        Kelola permintaan peminjaman dan proses pengambilan barang.
                    </p>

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
             PANDUAN
        ========================== -->

            <div class="guide-card">

                <div class="guide-header">

                    <div class="guide-icon">
                        <i class="fas fa-circle-info"></i>
                    </div>

                    <div>

                        <h3>
                            Panduan Proses Peminjaman
                        </h3>

                        <p>
                            Ikuti tahapan berikut untuk memproses peminjaman.
                        </p>

                    </div>

                </div>


                <ul class="guide-list">

                    <li class="guide-item">

                        <div class="guide-number">
                            01
                        </div>

                        <div>

                            <strong>
                                Pending
                            </strong>

                            <span>
                                Periksa permintaan kemudian klik Setujui atau Tolak.
                            </span>

                        </div>

                    </li>


                    <li class="guide-item">

                        <div class="guide-number">
                            02
                        </div>

                        <div>

                            <strong>
                                Approved
                            </strong>

                            <span>
                                Barang telah disiapkan dan siap diberikan kepada peminjam.
                            </span>

                        </div>

                    </li>


                    <li class="guide-item">

                        <div class="guide-number">
                            03
                        </div>

                        <div>

                            <strong>
                                Barang Diambil
                            </strong>

                            <span>
                                Konfirmasi saat barang diambil. Stok otomatis berkurang.
                            </span>

                        </div>

                    </li>

                </ul>

            </div>


            <!-- =========================
             DAFTAR PEMINJAMAN
        ========================== -->

            <div class="content-card">


                <div class="section-header">

                    <div class="section-title">

                        <div class="section-title-icon">

                            <i class="fas fa-clipboard-check"></i>

                        </div>

                        <div>

                            <h3>
                                Permintaan Peminjaman
                            </h3>

                            <p>
                                Permintaan yang membutuhkan tindakan admin.
                            </p>

                        </div>

                    </div>

                </div>


                <?php if (count($loans) == 0): ?>


                    <!-- EMPTY -->

                    <div class="empty-state">

                        <div class="empty-icon">

                            <i class="fas fa-check-double"></i>

                        </div>

                        <h4>
                            Tidak Ada Permintaan
                        </h4>

                        <p>
                            Tidak ada permintaan baru atau menunggu serah terima.
                        </p>

                    </div>


                <?php else: ?>


                    <div class="table-wrapper">

                        <table class="approval-table">

                            <thead>

                                <tr>

                                    <th>
                                        Barang
                                    </th>

                                    <th>
                                        Peminjam
                                    </th>

                                    <th>
                                        Status
                                    </th>

                                    <th>
                                        Aksi
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                                <?php foreach ($loans as $l): ?>


                                    <tr>


                                        <!-- BARANG -->

                                        <td>

                                            <div class="item-info">

                                                <div class="item-icon">

                                                    <i class="fas fa-box"></i>

                                                </div>

                                                <span class="item-name">

                                                    <?= htmlspecialchars($l['item_name']) ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- PEMINJAM -->

                                        <td>

                                            <div class="user-info">

                                                <div class="user-avatar">

                                                    <i class="fas fa-user"></i>

                                                </div>

                                                <div>

                                                    <span class="user-name">

                                                        <?= htmlspecialchars($l['user_name']) ?>

                                                    </span>

                                                    <span class="loan-date">

                                                        <?= htmlspecialchars($l['start_date']) ?>

                                                        &nbsp;—&nbsp;

                                                        <?= htmlspecialchars($l['end_date']) ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- STATUS -->

                                        <td>

                                            <span class="status-badge status-<?= htmlspecialchars($l['status']) ?>">

                                                <?= ucfirst(htmlspecialchars($l['status'])) ?>

                                            </span>

                                        </td>


                                        <!-- AKSI -->

                                        <td>

                                            <div class="action-group">


                                                <?php if ($l['status'] == 'pending'): ?>


                                                    <!-- SETUJUI -->

                                                    <a
                                                        href="?action=approve&id=<?= $l['id'] ?>"
                                                        class="action-btn-approved approve-btn">

                                                        <i class="fas fa-check"></i>

                                                        Setujui

                                                    </a>


                                                    <!-- TOLAK -->

                                                    <a
                                                        href="?action=reject&id=<?= $l['id'] ?>"
                                                        class="action-btn-approved reject-btn"
                                                        onclick="return confirm('Yakin ingin menolak permintaan peminjaman ini?')">

                                                        <i class="fas fa-times"></i>

                                                        Tolak

                                                    </a>


                                                <?php elseif ($l['status'] == 'approved'): ?>


                                                    <!-- SERAH TERIMA -->

                                                    <a
                                                        href="?action=handover&id=<?= $l['id'] ?>"
                                                        class="action-btn-approved  handover-btn"
                                                        onclick="return confirm('Yakin barang sudah diambil oleh peminjam?')">

                                                        <i class="fas fa-hand-holding"></i>

                                                        Barang Diambil

                                                    </a>


                                                <?php endif; ?>


                                            </div>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            </tbody>

                        </table>

                    </div>


                <?php endif; ?>


            </div>


        </main>

    </div>

</body>

</html>
