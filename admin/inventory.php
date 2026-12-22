<?php
/**
 * BLOK PHP ATAS: admin/inventory.php
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada admin/inventory.php
 * dengan blok ini. Bagian HTML di bawahnya TIDAK berubah.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Penting) EDIT BARANG TIDAK LAGI MERUSAK STOK. Dulu update_item selalu
 *    menulis `available = stock`: mengedit deskripsi saja "mengembalikan"
 *    barang yang sedang dipinjam ke tersedia (stok 3, 1 dipinjam -> tersedia
 *    3), lalu jadi 4 saat barang itu dikembalikan. Kini invariant dijaga:
 *    available = stock - (jumlah pinjaman status 'borrowed'), konsisten
 *    dengan StockManager (Observer) yang mengurangi saat 'borrowed' dan
 *    menambah saat 'returned'.
 *  - (Penting) UPLOAD GAGAL -> BARANG TIDAK TERSIMPAN. Dulu handleImageUpload
 *    mengembalikan placeholder https://via.placeholder.com saat file salah,
 *    lalu INSERT tetap dijalankan sehingga barang tersimpan tanpa foto.
 *    Kontrak baru: NULL = tidak ada file (edit mempertahankan foto lama),
 *    FALSE = file tidak valid -> tambah/update DIBATALKAN.
 */

session_start();
require '../db.php';
checkAuth();
requireRole('admin');

$pendingLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status='pending'")->fetchColumn();

// --- AMBIL DATA KATEGORI UNTUK DROPDOWN ---
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$catList = $catStmt->fetchAll();

// ============================================================
// FUNGSI KOMPRESI & RESIZE GAMBAR (GD Library)
// ============================================================
// - Resize otomatis jika lebar melebihi $maxWidth (aspect ratio dipertahankan)
// - Kompres kualitas sesuai $quality (JPEG: 0-100, PNG: 0-9)
// - Mendukung JPG, PNG, GIF
// - Mengembalikan nama file hasil kompresi, atau false jika gagal
function compressImage($source, $destination, $quality = 75, $maxWidth = 800) {
    // Pastikan folder tujuan ada
    $destDir = dirname($destination);
    if (!is_dir($destDir)) {
        mkdir($destDir, 0775, true);
    }

    $imgInfo = @getimagesize($source);
    if (!$imgInfo) return false;

    $mime      = $imgInfo['mime'];
    $origW     = $imgInfo[0];
    $origH     = $imgInfo[1];

    // Hitung dimensi baru dengan menjaga aspect ratio
    if ($origW > $maxWidth) {
        $newW = $maxWidth;
        $newH = (int) round(($origH / $origW) * $maxWidth);
    } else {
        $newW = $origW;
        $newH = $origH;
    }

    // Buat resource gambar dari sumber
    switch ($mime) {
        case 'image/jpeg':
            $srcImg = @imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $srcImg = @imagecreatefrompng($source);
            break;
        case 'image/gif':
            $srcImg = @imagecreatefromgif($source);
            break;
        default:
            return false; // tipe tidak didukung
    }

    if (!$srcImg) return false;

    // Canvas baru
    $newImg = imagecreatetruecolor($newW, $newH);

    // Pertahankan transparansi untuk PNG & GIF
    if ($mime === 'image/png' || $mime === 'image/gif') {
        imagealphablending($newImg, false);
        imagesavealpha($newImg, true);
        $transparent = imagecolorallocatealpha($newImg, 255, 255, 255, 127);
        imagefilledrectangle($newImg, 0, 0, $newW, $newH, $transparent);
    }

    // Resize & resample
    imagecopyresampled($newImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    // Simpan hasil sesuai tipe asli
    $ok = false;
    switch ($mime) {
        case 'image/jpeg':
            $ok = imagejpeg($newImg, $destination, $quality);
            break;
        case 'image/png':
            // PNG: 0 (tidak kompres) .. 9 (kompres paling kuat)
            $pngLevel = 9 - (int) round(($quality / 100) * 9);
            $ok = imagepng($newImg, $destination, $pngLevel);
            break;
        case 'image/gif':
            $ok = imagegif($newImg, $destination);
            break;
    }

    imagedestroy($srcImg);
    imagedestroy($newImg);

    return $ok ? basename($destination) : false;
}

// ============================================================
// HELPER: proses upload gambar (dengan kompresi)
// ============================================================
// KONTRAK BARU (BUGFIX):
//   BERHASIL         -> string "uploads/xxx.jpg"
//   TIDAK ADA FILE   -> NULL   (edit mempertahankan foto lama;
//                              tambah wajib foto -> dibatalkan pemanggil)
//   FILE TIDAK VALID -> FALSE  + $msg terisi (pemanggil WAJIB batal menyimpan)
//
// Dulu: gagal upload tetap mengembalikan placeholder
// "https://via.placeholder.com/300?text=No+Image" sehingga barang tersimpan
// tanpa foto dan halaman detail menampilkan src="../https://..." (rusak).
function handleImageUpload($fileField, &$msg) {
    // Tidak ada file yang dikirim sama sekali
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        $msg = "Gagal menerima file (kode upload " . (int) $_FILES[$fileField]['error'] . ").";
        return false;
    }

    // === CEK UKURAN FILE (maks 5MB) ===
    $maxFileSize = 5 * 1024 * 1024; // 5MB
    if ($_FILES[$fileField]['size'] > $maxFileSize) {
        $msg = "Ukuran file terlalu besar. Maksimal 5MB.";
        return false;
    }

    $targetDir = "../uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $fileInfo = pathinfo($_FILES[$fileField]['name']);
    $ext      = strtolower($fileInfo['extension'] ?? '');
    $allowed  = ['jpg', 'png', 'jpeg', 'gif'];

    if (!in_array($ext, $allowed)) {
        $msg = "Hanya file JPG, PNG, JPEG, GIF yang diperbolehkan.";
        return false;
    }

    // === PERBAIKAN: ekstensi sesuai tipe asli ===
    $extMap = [
        'jpg'  => 'jpg',
        'jpeg' => 'jpg',
        'png'  => 'png',
        'gif'  => 'gif',
    ];
    $finalExt     = $extMap[$ext];
    $newFileName  = time() . "_" . bin2hex(random_bytes(3)) . '.' . $finalExt;

    $targetPath = $targetDir . $newFileName;
    $tmpName    = $_FILES[$fileField]['tmp_name'];

    // === CEK APAKAH PERLU DIKOMPRESI ===
    // Jika gambar asli <= 800px lebar & ukuran < 500KB, gunakan apa adanya
    $imgInfo = @getimagesize($tmpName);
    $origW   = $imgInfo ? $imgInfo[0] : 0;
    $origSize = $_FILES[$fileField]['size'];

    if ($imgInfo && $origW <= 800 && $origSize < 500000) {
        // Gambar sudah kecil, tidak perlu kompresi
        if (move_uploaded_file($tmpName, $targetPath)) {
            return "uploads/" . $newFileName;
        }
        $msg = "Gagal mengunggah gambar.";
        return false;
    }

    // Kompres & resize (max lebar 800px, kualitas 75)
    $result = compressImage($tmpName, $targetPath, 75, 800);

    if ($result) {
        return "uploads/" . $newFileName;
    }

    // Fallback: gunakan file asli tanpa kompresi
    if (move_uploaded_file($tmpName, $targetPath)) {
        return "uploads/" . $newFileName;
    }

    $msg = "Gagal mengunggah gambar.";
    return false;
}

// --- 1. PROSES TAMBAH BARANG ---
// BUGFIX (Penting): upload wajib berhasil. File salah/tidak ada -> barang
// TIDAK disimpan (dulu tetap tersimpan tanpa foto).
if (isset($_POST['add_item'])) {
    $name        = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $stock       = (int) $_POST['stock'];
    $desc        = $_POST['description'];

    $msg        = '';
    $imagePath  = handleImageUpload('image', $msg); // string | NULL | FALSE

    if ($name === '' || $stock < 1) {
        $msg = "Nama dan Stok wajib diisi.";
    } elseif ($imagePath === null) {
        $msg = "Foto barang wajib diunggah.";
    } elseif ($imagePath === false) {
        // $msg sudah diisi handleImageUpload -> JANGAN INSERT
    } else {
        $available = $stock; // barang baru: belum ada yang dipinjam
        $sql = "INSERT INTO items (name, category_id, stock, available, image, description) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $category_id, $stock, $available, $imagePath, $desc]);

        $msg = "Barang baru berhasil ditambahkan!";
    }
}

// --- 2. PROSES UPDATE BARANG (Edit) ---
if (isset($_POST['update_item'])) {
    $id          = (int) $_POST['id'];
    $name        = trim($_POST['name']);
    $category_id = $_POST['category_id'];
    $stock       = (int) $_POST['stock'];
    $desc        = $_POST['description'];
    $oldImage    = $_POST['old_image'] ?? '';

    // Foto: tanpa file baru -> pertahankan yang lama.
    // File baru yang TIDAK VALID -> update dibatalkan (BUGFIX: dulu tetap disimpan).
    $newImagePath = $oldImage;
    $uploadMsg    = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploaded = handleImageUpload('image', $uploadMsg);

        if ($uploaded === false) {
            echo "<script>alert('" . addslashes($uploadMsg) . " Perubahan tidak disimpan.'); window.location.href='inventory.php';</script>";
            exit;
        }

        if (is_string($uploaded)) {
            $newImagePath = $uploaded;

            // Hapus file lama jika file lokal yang benar-benar ada
            if ($oldImage
                && !preg_match('#^https?://#i', $oldImage)
                && file_exists("../" . $oldImage)) {
                unlink("../" . $oldImage);
            }
        }
    }

    // === BUGFIX (Penting): jangan reset `available = stock` saat edit ===
    // Invariant: available = stock - (pinjaman berstatus 'borrowed').
    // Rumus ini konsisten dengan StockManager (Observer) yang mengurangi stok
    // saat 'borrowed' dan menambah saat 'returned'. Jika admin mengubah stok,
    // available ikut disesuaikan otomatis; jika hanya mengedit deskripsi,
    // available tidak berubah sama sekali.
    $stmtBorrowed = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE item_id = ? AND status = 'borrowed'");
    $stmtBorrowed->execute([$id]);
    $borrowed  = (int) $stmtBorrowed->fetchColumn();
    $available = max($stock - $borrowed, 0);

    $sql = "UPDATE items SET name = ?, category_id = ?, stock = ?, available = ?, image = ?, description = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $category_id, $stock, $available, $newImagePath, $desc, $id]);

    $alertMsg = 'Barang berhasil diperbarui!';
    echo "<script>alert('" . addslashes($alertMsg) . "'); window.location.href='inventory.php';</script>";
    exit;
}

// --- 3. PROSES HAPUS ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Cek pinjaman AKTIF (pending/approved/borrowed)
    $checkActive = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE item_id = ? AND status IN ('pending', 'approved', 'borrowed')");
    $checkActive->execute([$id]);
    $activeCount = $checkActive->fetchColumn();

    // Cek pinjaman RIWAYAT (semua status, termasuk returned/rejected)
    $checkHistory = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE item_id = ?");
    $checkHistory->execute([$id]);
    $historyCount = $checkHistory->fetchColumn();

    if ($activeCount > 0) {
        // Barang sedang dipinjam/menunggu → block total
        $msg = "Gagal! Barang sedang dipinjam atau menunggu persetujuan. Selesaikan dulu transaksinya.";
    } elseif ($historyCount > 0) {
        // Ada riwayat → block untuk jaga integritas laporan
        $msg = "Gagal! Barang memiliki riwayat peminjaman ({$historyCount} transaksi) dan tidak bisa dihapus demi integritas laporan. Alternatif: set stok = 0 untuk 'menonaktifkan' barang.";
    } else {
        // Aman untuk dihapus
        $stmt = $pdo->prepare("SELECT image FROM items WHERE id=?");
        $stmt->execute([$id]);
        $itemDel = $stmt->fetch();

        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $deleteOk = $stmt->execute([$id]);

        // Hapus foto hanya jika DB berhasil (dan foto memang file lokal)
        if ($deleteOk && $itemDel
            && !preg_match('#^https?://#i', (string) $itemDel['image'])
            && file_exists("../" . $itemDel['image'])) {
            unlink("../" . $itemDel['image']);
        }

        $msg = $deleteOk ? "Barang berhasil dihapus." : "Gagal menghapus barang.";
    }
}

// --- 4. AMBIL DATA UNTUK EDIT ---
$editData = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT items.*, categories.name as category_name FROM items LEFT JOIN categories ON items.category_id = categories.id WHERE items.id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $editData = $stmt->fetch();
}

// --- 5. AMBIL DAFTAR BARANG ---
$stmt = $pdo->query("SELECT items.*, categories.name as category_name FROM items LEFT JOIN categories ON items.category_id = categories.id ORDER BY items.id DESC");
$items = $stmt->fetchAll();

// Hitung total ukuran folder uploads (info saja, untuk ditampilkan)
$uploadsSize = 0;
if (is_dir("../uploads/")) {
    foreach (glob("../uploads/*") as $f) {
        if (is_file($f)) $uploadsSize += filesize($f);
    }
}
$uploadsSizeMB = number_format($uploadsSize / 1024 / 1024, 2);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Inventaris</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="admin-layout">
        <!-- ========================= SIDEBAR ========================== -->
        <aside class="sidebar">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-cubes"></i></div>
                <span class="logo-text">Admin Panel</span>
            </div>
            <ul class="sidebar-menu">
                <li><button onclick="window.location.href='index.php'"><i class="fas fa-home"></i><span>Dashboard</span></button></li>
                <li><button class="active"><i class="fas fa-box"></i><span>Inventaris</span></button></li>
                <li><button class="" onclick="window.location.href='categories.php'"><i class="fas fa-tags"></i><span>Kategori</span></button></li>

                <li><button onclick="window.location.href='approvals.php'"><i class="fas fa-check-circle"></i>Persetujuan <?php if ($pendingLoans > 0) { ?><span class="nontifikasi"><?= $pendingLoans ?></span><?php } ?></button></li>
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

        <!-- ========================= MAIN CONTENT ========================== -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h2><?= $editData ? 'Edit Barang' : 'Manajemen Inventaris' ?></h2>
                    <p>Kelola data barang dan stok inventaris.</p>
                </div>
                <div class="admin-profile">
                    <div class="admin-avatar"><i class="fas fa-user"></i></div>
                    <div>
                        <strong><?= $_SESSION['name'] ?></strong>
                        <small><?= $_SESSION['role'] ?></small>
                    </div>
                </div>
            </div>

            <?php if (isset($msg)): ?>
                <div class="alert-custom">
                    <i class="fas fa-circle-info"></i>
                    <span><?= htmlspecialchars($msg) ?></span>
                </div>
            <?php endif; ?>

            <!-- ========================= FORM TAMBAH / EDIT ========================== -->
            <div class="form-card">
                <div class="form-header">
                    <div class="form-header-icon"><i class="fas <?= $editData ? 'fa-edit' : 'fa-plus' ?>"></i></div>
                    <div>
                        <h3><?= $editData ? 'Edit Barang' : 'Tambah Barang Baru' ?></h3>
                        <p><?= $editData ? 'Perbarui informasi barang yang dipilih.' : 'Tambahkan barang baru ke dalam inventaris.' ?></p>
                    </div>
                </div>

                <!-- Info kompresi otomatis -->
                <div class="compression-info" style="background:#eef6ff;border:1px solid #d0e3ff;border-radius:8px;padding:10px 14px;margin-bottom:16px;display:flex;gap:10px;align-items:center;font-size:13px;color:#1e6bb8;">
                    <i class="fas fa-compress-arrows-alt"></i>
                    <span><strong>Kompresi Otomatis:</strong> Gambar yang diunggah akan otomatis di-resize (maks. 800px lebar) & dikompresi (kualitas 75) untuk menghemat storage. Total storage uploads saat ini: <strong><?= $uploadsSizeMB ?> MB</strong>.</span>
                </div>

                <form method="POST" action="" enctype="multipart/form-data" class="form-grid">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                        <input type="hidden" name="old_image" value="<?= htmlspecialchars($editData['image']) ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="name" class="form-control-custom" placeholder="Contoh: Tenda Dome" required value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-control-custom" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($catList as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= (isset($editData) && $editData['category_id'] == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Total Stok</label>
                        <input type="number" name="stock" class="form-control-custom" placeholder="0" min="0" required value="<?= htmlspecialchars($editData['stock'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Gambar Barang <small style="color:#1e6bb8;font-weight:400;">(akan dikompresi otomatis)</small></label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/gif" class="form-file-custom">
                        <?php if ($editData): ?>
                            <div class="current-image">
                                <img src="<?= htmlspecialchars(item_image_src($editData['image'])) ?>" alt="Gambar <?= htmlspecialchars($editData['name']) ?>">
                                <small>Gambar saat ini</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group full">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="3" placeholder="Masukkan kondisi atau keterangan barang..."><?= htmlspecialchars($editData['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="<?= $editData ? 'update_item' : 'add_item' ?>" class="btn-modern btn-primary-modern">
                            <i class="fas <?= $editData ? 'fa-save' : 'fa-plus' ?>"></i>&nbsp;<?= $editData ? 'Simpan Perubahan' : 'Simpan Barang' ?>
                        </button>
                        <?php if ($editData): ?>
                            <a href="inventory.php" class="btn-modern btn-cancel"><i class="fas fa-xmark"></i>&nbsp;Batal Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- ========================= DAFTAR BARANG ========================== -->
            <div class="table-card">
                <div class="section-header">
                    <div class="section-title">
                        <div class="section-title-icon"><i class="fas fa-boxes-stacked"></i></div>
                        <div>
                            <h3>Daftar Barang</h3>
                            <p>Seluruh barang yang tersedia dalam inventaris.</p>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th>Gambar</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Tersedia</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($items) > 0): ?>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><img src="<?= htmlspecialchars(item_image_src($item['image'])) ?>" class="item-image" alt="<?= htmlspecialchars($item['name']) ?>"></td>
                                        <td>
                                            <span class="item-name"><?= htmlspecialchars($item['name']) ?></span>
                                            <span class="item-description"><?= htmlspecialchars(strlen($item['description']) > 40 ? substr($item['description'], 0, 40) . '...' : $item['description']) ?></span>
                                        </td>
                                        <td><span class="category-badge"><?= htmlspecialchars($item['category_name'] ?? 'N/A') ?></span></td>
                                        <td><span class="stock-number"><?= $item['stock'] ?></span></td>
                                        <td><span class="availability-badge <?= $item['available'] > 0 ? 'badge-avail' : 'badge-empty' ?>"><?= $item['available'] ?></span></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="?edit_id=<?= $item['id'] ?>" class="action-btn edit-btn" title="Edit Barang"><i class="fas fa-pen"></i></a>
                                                <a href="?delete=<?= $item['id'] ?>" class="action-btn delete-btn" title="Hapus Barang" onclick="return confirm('Yakin ingin menghapus barang ini?')"><i class="fas fa-trash"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state"><i class="fas fa-box-open"></i><p>Belum ada barang dalam inventaris.</p></div>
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
