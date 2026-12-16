<?php
session_start();
require '../db.php';
checkAuth();
requireRole('admin');

 $msg = "";
 $pendingLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();

// PROSES TAMBAH KATEGORI
if (isset($_POST['add_category'])) {
    $catName = trim($_POST['category_name']);
    if (!empty($catName)) {
        // Cek duplikat
        $check = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $check->execute([$catName]);
        if ($check->rowCount() > 0) {
            $msg = "Kategori '$catName' sudah ada!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$catName]);
            $msg = "Kategori berhasil ditambahkan!";
        }
    } else {
        $msg = "Nama kategori tidak boleh kosong.";
    }
}

// PROSES HAPUS KATEGORI
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Opsional: Cek apakah masih ada barang yang pakai kategori ini
    $checkItem = $pdo->prepare("SELECT id FROM items WHERE category_id = ?");
    $checkItem->execute([$id]);
    if ($checkItem->rowCount() > 0) {
        $msg = "Gagal hapus! Masih ada barang yang menggunakan kategori ini.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Kategori berhasil dihapus.";
    }
}

// AMBIL DAFTAR KATEGORI
 $categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM items WHERE category_id = c.id) as item_count FROM categories c ORDER BY c.name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kategori</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="admin-layout">
        
        <!-- SIDEBAR (Sama seperti di inventory.php) -->
        <aside class="sidebar">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-cubes"></i></div>
                <span class="logo-text">Admin Panel</span>
            </div>
            <ul class="sidebar-menu">
                <li><button onclick="window.location.href='index.php'"><i class="fas fa-home"></i><span>Dashboard</span></button></li>
                <li><button onclick="window.location.href='inventory.php'"><i class="fas fa-box"></i><span>Inventaris</span></button></li>
                <li><button class="active"><i class="fas fa-tags"></i><span>Kategori</span></button></li>
                <li><button onclick="window.location.href='approvals.php'"><i class="fas fa-check-circle"></i>Persetujuan <?php if($pendingLoans > 0) { ?><span class="nontifikasi"><?= $pendingLoans ?></span><?php } ?></button></li>
                <li><button onclick="window.location.href='returns.php'"><i class="fas fa-exchange-alt"></i><span>Pengembalian</span></button></li>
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

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h2>Manajemen Kategori</h2>
                    <p>Tambah atau hapus kategori untuk pengelompokan barang.</p>
                </div>
                <div class="admin-profile">
                    <div class="admin-avatar"><i class="fas fa-user"></i></div>
                    <div>
                        <strong><?= $_SESSION['name'] ?></strong>
                        <small><?= $_SESSION['role'] ?></small>
                    </div>
                </div>
            </div>

            <?php if (isset($msg) && $msg != ''): ?>
                <div class="alert-custom">
                    <i class="fas fa-circle-info"></i>
                    <span><?= htmlspecialchars($msg) ?></span>
                </div>
            <?php endif; ?>

            <!-- FORM TAMBAH KATEGORI -->
            <div class="form-card">
                <div class="form-header">
                    <div class="form-header-icon"><i class="fas fa-plus"></i></div>
                    <div>
                        <h3>Tambah Kategori Baru</h3>
                        <p>Masukkan nama kategori baru (misal: Musik, Seni, IT).</p>
                    </div>
                </div>

                <form method="POST" action="" class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="category_name" class="form-control-custom" placeholder="Contoh: Perlengkapan Musik" required>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="add_category" class="btn-modern btn-primary-modern">
                            <i class="fas fa-plus"></i>&nbsp;Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>

            <!-- DAFTAR KATEGORI -->
            <div class="table-card">
                <div class="section-header">
                    <div class="section-title">
                        <div class="section-title-icon"><i class="fas fa-list"></i></div>
                        <div>
                            <h3>Daftar Kategori</h3>
                            <p>Berikut adalah kategori yang tersedia di sistem.</p>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Jumlah Barang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($categories) > 0): ?>
                                <?php $no = 1; foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><span class="item-name"><?= htmlspecialchars($cat['name']) ?></span></td>
                                        <td><span class="stock-number"><?= $cat['item_count'] ?> Barang</span></td>
                                        <td>
                                            <?php if ($cat['item_count'] == 0): ?>
                                                <a href="?delete=<?= $cat['id'] ?>" class="action-btn delete-btn" title="Hapus Kategori" onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <span style="color:#888; font-size:12px;"><i class="fas fa-lock"></i> Digunakan</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state"><i class="fas fa-tags"></i><p>Belum ada kategori.</p></div>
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
