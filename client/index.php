<?php
session_start();
require '../db.php';
checkAuth();

$categoryFilter = $_GET['cat'] ?? 'All';
$search = $_GET['q'] ?? '';

requireRole('member');

// Gunakan JOIN untuk mengambil nama kategori
$sql = "SELECT items.*, categories.name as category_name FROM items JOIN categories ON items.category_id = categories.id";
$params = [];

if ($categoryFilter != 'All') {
    $sql .= " WHERE items.category_id = ?"; // Filter berdasarkan ID
    $params[] = $categoryFilter;
} elseif (!empty($search)) {
    $sql .= " WHERE items.name LIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Ambil Semua Kategori dari Tabel categories
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $catStmt->fetchAll(); // Sekarang ini array of objects/arrays, bukan string
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog Alat</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        rel="stylesheet">
</head>

<body>

    <!-- =========================
         NAVBAR
    ========================== -->

    <nav class="navbar">

        <div class="nav-content">

            <div class="logo">
                <i class="fas fa-box-open"></i>
                <span>UKM Inventaris</span>
            </div>


            <div class="nav-actions">

                <button
                    class="nav-btn"
                    onclick="window.location.href='dashboard.php'">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Status Peminjaman</span>
                </button>


                <form action="../logout.php" method="POST">
                    <button class="nav-btn logout" type="submit" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </button>
                </form>

            </div>

        </div>

    </nav>


    <!-- =========================
         HERO / SEARCH
    ========================== -->

    <section class="hero">

        <div class="hero-content">

            <h1>
                Halo, <?= htmlspecialchars($_SESSION['name']) ?>! 👋
            </h1>

            <p>
                Temukan alat yang kamu butuhkan dan ajukan peminjaman dengan mudah.
            </p>


            <form
                class="search-bar"
                method="GET">

                <i class="fas fa-search search-icon"></i>

                <input
                    type="text"
                    name="q"
                    placeholder="Cari nama alat..."
                    value="<?= htmlspecialchars($search) ?>">

                <button
                    type="submit"
                    class="search-btn"
                    aria-label="Cari">
                    <i class="fas fa-search"></i>
                </button>

            </form>

        </div>

    </section>


    <!-- =========================
         CATALOG
    ========================== -->

    <div class="catalog-container">


        <div class="section-heading">

            <h2>
                <i class="fas fa-th-large"></i>
                Katalog Alat
            </h2>

            <span>
                Pilih alat yang ingin kamu pinjam
            </span>

        </div>


        <!-- =========================
             CATEGORIES
        ========================== -->

        <div class="categories">

            <a
                href="?cat=All"
                class="cat-chip <?= $categoryFilter == 'All' ? 'active' : '' ?>">
                Semua
            </a>


            <?php foreach ($categories as $cat): ?>
                <a href="?cat=<?= $cat['id'] ?>" class="cat-chip <?= $categoryFilter == $cat['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
            <?php endforeach; ?>

        </div>


        <!-- =========================
             PRODUCT GRID
        ========================== -->

        <div class="product-grid">

            <?php if (!empty($items)): ?>

                <?php foreach ($items as $item): ?>

                    <div class="product-card">

                        <!-- IMAGE -->

                        <div class="product-img-wrapper">

                            <img
                                src="<?= htmlspecialchars(item_image_src($item['image'])) ?>"
                                alt="<?= htmlspecialchars($item['name']) ?>"
                                class="product-img"
                                onerror="this.src='https://via.placeholder.com/500x400?text=No+Image';">

                        </div>


                        <!-- BODY -->

                        <div class="product-body">


                            <div class="product-meta">

                                <span
                                    class="badge <?= $item['available'] > 0 ? 'badge-avail' : 'badge-empty' ?>">

                                    <?=
                                    $item['available'] > 0
                                        ? "Tersedia ({$item['available']})"
                                        : "Habis"
                                    ?>

                                </span>


                                <span class="category-label">
                                    <?= htmlspecialchars($item['category_name']) ?>
                                </span>

                            </div>


                            <h3>
                                <?= htmlspecialchars($item['name']) ?>
                            </h3>


                            <a
                                href="detail.php?id=<?= $item['id'] ?>"
                                class="detail-btn">
                                <i class="fas fa-eye"></i>
                                Lihat Detail
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>


            <?php else: ?>

                <!-- EMPTY STATE -->

                <div class="empty-catalog">

                    <div class="empty-icon">
                        <i class="fas fa-box-open"></i>
                    </div>

                    <h3>
                        Alat Tidak Ditemukan
                    </h3>

                    <p>
                        Coba gunakan kata pencarian atau kategori yang berbeda.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
