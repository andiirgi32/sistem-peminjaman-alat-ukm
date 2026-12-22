<?php
/**
 * BLOK PHP ATAS: client/detail.php
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada client/detail.php
 * dengan blok ini. Bagian HTML di bawahnya TIDAK berubah.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Sedang) Batas peminjaman 1-3 hari kini juga divalidasi di SERVER.
 *    Dulu hanya dicek JavaScript di browser (bisa dilewati dengan request
 *    POST manual). Aturan server identik dengan aturan JS: minimal 1 hari,
 *    maksimal 3 hari, mulai tidak boleh di masa lalu.
 */

session_start();
require '../db.php';
checkAuth();
requireRole('member');

// Cek apakah ada ID di URL
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$item_id = $_GET['id'];
$msg = "";

// Ambil Data Barang
$stmt = $pdo->prepare("SELECT items.*, categories.name as category_name FROM items JOIN categories ON items.category_id = categories.id WHERE items.id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

// Jika barang tidak ditemukan
if (!$item) {
    die("Barang tidak ditemukan.");
}

// --- PROSES BOOKING (SAAT TOMBOL DI TEKAN) ---
if (isset($_POST['booking'])) {
    $start   = $_POST['start_date'] ?? '';
    $end     = $_POST['end_date'] ?? '';
    $purpose = $_POST['purpose'] ?? '';

    // === BUGFIX (Sedang): validasi tanggal di SUDUT SERVER ===
    $today = date('Y-m-d');
    $formatOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
             && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end);

    if (!$formatOk) {
        $msg = "Format tanggal tidak valid!";
    } elseif ($start < $today) {
        $msg = "Tanggal mulai tidak boleh di masa lalu!";
    } elseif ($end < $start) {
        $msg = "Tanggal pengembalian tidak boleh lebih awal dari tanggal pinjam!";
    } else {
        // Rumus sama dengan validasi JS: selisih hari minimal 1, maksimal 3
        $diffDays = (int) ceil(abs(strtotime($end) - strtotime($start)) / 86400);

        if ($diffDays < 1) {
            $msg = "Minimal peminjaman adalah 1 hari.";
        } elseif ($diffDays > 3) {
            $msg = "Maksimal peminjaman adalah 3 hari.";
        }
    }

    if ($msg === "") {
        // 1. Ambil Stok Total
        $stmtTotal = $pdo->prepare("SELECT stock FROM items WHERE id = ?");
        $stmtTotal->execute([$item_id]);
        $totalStock = $stmtTotal->fetchColumn();

        // 2. Hitung Berapa Orang yang Sedang Antri/Meminjam (Pending, Approved, Borrowed)
        // Kita hitung 'Pending' juga karena slot mereka sudah diambil saat mengajukan
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE item_id = ? AND status IN ('pending', 'approved', 'borrowed')");
        $stmtCount->execute([$item_id]);
        $borrowedCount = $stmtCount->fetchColumn();

        // 3. Hitung Slot Sisa yang Sebenarnya
        $availableSlots = $totalStock - $borrowedCount;

        // 4. Cek jika masih ada slot kosong
        if ($availableSlots <= 0) {
            $msg = "Gagal! Stok Penuh. Sedang ada $borrowedCount orang mengantri atau meminjam barang ini.";
        } else {
            // 5. Simpan Peminjaman
            $sql = "INSERT INTO loans (user_id, item_id, start_date, end_date, purpose, status) VALUES (?, ?, ?, ?, ?, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_SESSION['user_id'], $item_id, $start, $end, $purpose]);

            echo "<script>alert('Pengajuan berhasil dikirim! Menunggu konfirmasi admin.'); window.location.href='dashboard.php';</script>";
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Barang</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="../css/style.css">
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        rel="stylesheet"
    >

</head>


<body>


    <!-- =========================
         NAVBAR
    ========================== -->

    <nav class="navbar">

        <div class="nav-content">

            <div class="logo">

                <i class="fas fa-box-open"></i>

                <span>
                    UKM Inventaris
                </span>

            </div>


            <div class="nav-actions">

                <button
                    class="nav-btn"
                    onclick="window.location.href='index.php'"
                >
                    <i class="fas fa-th-large"></i>
                    <span>Katalog</span>
                </button>


                <button
                    class="nav-btn"
                    onclick="window.location.href='dashboard.php'"
                >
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
         MAIN
    ========================== -->

    <main class="page-container">


        <!-- KEMBALI -->

        <div class="back-wrapper">

            <button
                class="btn btn-back"
                onclick="window.location.href='index.php'">

                <i class="fas fa-arrow-left"></i>

                Kembali ke Katalog

            </button>

        </div>


        <!-- =========================
             DETAIL CARD
        ========================== -->

        <div class="detail-card">


            <!-- =========================
                 PRODUCT DETAIL
            ========================== -->

            <div class="detail-main">


                <!-- IMAGE -->

                <div class="image-container">

                    <img
                        src="<?= htmlspecialchars(item_image_src($item['image'])) ?>"
                        alt="<?= htmlspecialchars($item['name']) ?>"
                        class="product-image"
                    >


                    <div class="image-overlay">

                        <span
                            class="badge <?= $item['available'] > 0 ? 'badge-avail' : 'badge-empty' ?>"
                        >

                            <?=
                                $item['available'] > 0
                                ? "Tersedia ({$item['available']})"
                                : "HABIS"
                            ?>

                        </span>

                    </div>

                </div>


                <!-- INFO -->

                <div class="detail-info">


                    <span class="category"><?= htmlspecialchars($item['category_name']) ?></span>


                    <h1>
                        <?= htmlspecialchars($item['name']) ?>
                    </h1>


                    <div class="description">
                        <?= nl2br(htmlspecialchars($item['description'])) ?>
                    </div>


                    <!-- RULES -->

                    <div class="rules-box">

                        <div class="rules-title">

                            <i class="fas fa-info-circle"></i>

                            <span>
                                Aturan Peminjaman
                            </span>

                        </div>


                        <ul class="rules-list">

                            <li>
                                <i class="fas fa-check"></i>
                                <span>
                                    Maksimal peminjaman adalah 3 hari.
                                </span>
                            </li>


                            <li>
                                <i class="fas fa-check"></i>
                                <span>
                                    Denda keterlambatan Rp 5.000 per hari.
                                </span>
                            </li>


                            <li>
                                <i class="fas fa-check"></i>
                                <span>
                                    Kerusakan barang menjadi tanggung jawab peminjam.
                                </span>
                            </li>


                            <li>
                                <i class="fas fa-check"></i>
                                <span>
                                    Barang harus dikembalikan dalam kondisi baik.
                                </span>
                            </li>

                        </ul>

                    </div>

                </div>

            </div>


            <!-- =========================
                 BOOKING
            ========================== -->

            <div class="booking-section">


                <div class="booking-heading">

                    <div class="booking-icon">
                        <i class="fas fa-calendar-plus"></i>
                    </div>

                    <div>

                        <h2>
                            Formulir Peminjaman
                        </h2>

                        <p>
                            Lengkapi data berikut untuk mengajukan peminjaman.
                        </p>

                    </div>

                </div>


                <!-- MESSAGE -->

                <?php if($msg): ?>

                    <div class="alert alert-danger">

                        <i class="fas fa-exclamation-circle"></i>

                        <span>
                            <?= $msg ?>
                        </span>

                    </div>

                <?php endif; ?>


                <!-- =========================
                     OUT OF STOCK
                ========================== -->

                <?php if($item['available'] <= 0): ?>


                    <div class="out-stock">

                        <div class="out-stock-icon">

                            <i class="fas fa-box-open"></i>

                        </div>


                        <h3>
                            Mohon Maaf
                        </h3>


                        <p>
                            Barang ini sedang tidak tersedia karena stok sedang habis.
                        </p>


                        <button
                            type="button"
                            class="disabled-btn"
                            disabled
                        >
                            <i class="fas fa-ban"></i>
                            &nbsp;
                            Ajukan Peminjaman — Tidak Tersedia
                        </button>

                    </div>


                <?php else: ?>


                    <!-- =========================
                         BOOKING FORM
                    ========================== -->

                    <form
                            id="bookingForm"
                            method="POST">

                            <input
                                type="hidden"
                                name="item_id"
                                value="<?= $item['id'] ?>"
                            >


                            <!-- TANGGAL -->

                            <div class="form-grid">


                                <!-- TANGGAL MULAI -->

                                <div class="form-group">

                                    <label for="start_date">
                                        Tanggal Mulai
                                    </label>

                                    <div class="input-wrapper">

                                        <i class="far fa-calendar-alt input-icon"></i>

                                        <input
                                            type="date"
                                            id="start_date"
                                            name="start_date"
                                            class="form-input"
                                            required
                                            min="<?= date('Y-m-d') ?>"
                                        >

                                    </div>

                                </div>


                                <!-- TANGGAL KEMBALI -->

                                <div class="form-group">

                                    <label for="end_date">
                                        Tanggal Kembali
                                    </label>

                                    <div class="input-wrapper">

                                        <i class="far fa-calendar-check input-icon"></i>

                                        <input
                                            type="date"
                                            id="end_date"
                                            name="end_date"
                                            class="form-input"
                                            required
                                            min="<?= date('Y-m-d') ?>"
                                        >

                                    </div>

                                </div>

                            </div>


                            <!-- KEPERLUAN -->

                            <div class="form-group">

                                <label for="purpose">
                                    Keperluan
                                </label>

                                <textarea
                                    id="purpose"
                                    name="purpose"
                                    class="form-textarea"
                                    placeholder="Contoh: Untuk acara kemah..."
                                    required
                                    rows="3"></textarea>

                            </div>


                            <!-- =========================
                                 ERROR DURASI
                            ========================== -->

                            <div
                                id="durationError"
                                class="duration-error">

                                <i class="fas fa-exclamation-triangle"></i>

                                <span>
                                    Maksimal peminjaman adalah 3 hari.
                                    Silakan periksa tanggal.
                                </span>

                            </div>


                            <!-- SUBMIT -->

                            <button
                                type="submit"
                                id="btnSubmit"
                                name="booking"
                                class="btn btn-submit btn-block">

                                <i class="fas fa-paper-plane"></i>

                                Ajukan Peminjaman

                            </button>

                        </form>


                <?php endif; ?>


            </div>

        </div>

    </main>


    <!-- =========================
         DATE VALIDATION
    ========================== -->

    <script>

        const startDateInput =
            document.getElementById('start_date');

        const endDateInput =
            document.getElementById('end_date');

        const btnSubmit =
            document.getElementById('btnSubmit');

        const durationError =
            document.getElementById('durationError');


        /*
         * Fungsi validasi tanggal.
         *
         * Aturan:
         * - Minimal 1 hari
         * - Maksimal 3 hari
         */

        function validateDates() {

            /*
             * Jika form tidak tersedia
             * karena stok barang habis.
             */

            if (
                !startDateInput ||
                !endDateInput ||
                !btnSubmit ||
                !durationError
            ) {
                return;
            }


            const startVal =
                startDateInput.value;

            const endVal =
                endDateInput.value;


            /*
             * Jika tanggal belum lengkap,
             * tombol tidak dapat digunakan.
             */

            if (!startVal || !endVal) {

                durationError.classList.remove('show');

                btnSubmit.disabled = true;

                return;
            }


            const start =
                new Date(startVal);

            const end =
                new Date(endVal);


            /*
             * Hitung selisih tanggal.
             */

            const diffTime =
                Math.abs(end - start);

            const diffDays =
                Math.ceil(
                    diffTime /
                    (1000 * 60 * 60 * 24)
                );


            /*
             * Kurang dari 1 hari.
             */

            if (diffDays < 1) {

                durationError.innerHTML = `
                    <i class="fas fa-times"></i>
                    <span>
                        Minimal peminjaman adalah 1 hari.
                    </span>
                `;

                durationError.classList.add('show');

                btnSubmit.disabled = true;

            }


            /*
             * Lebih dari 3 hari.
             */

            else if (diffDays > 3) {

                durationError.innerHTML = `
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>
                        Maksimal peminjaman adalah 3 hari.
                    </span>
                `;

                durationError.classList.add('show');

                btnSubmit.disabled = true;

            }


            /*
             * Tanggal valid.
             */

            else {

                durationError.classList.remove('show');

                btnSubmit.disabled = false;

            }

        }


        /*
         * Ketika tanggal mulai berubah,
         * tanggal kembali tidak boleh
         * lebih awal dari tanggal mulai.
         */

        if (startDateInput && endDateInput) {

            startDateInput.addEventListener(
                'change',
                function () {

                    endDateInput.min =
                        this.value;

                    /*
                     * Jika tanggal kembali
                     * lebih kecil dari tanggal mulai,
                     * kosongkan kembali.
                     */

                    if (
                        endDateInput.value &&
                        endDateInput.value < this.value
                    ) {

                        endDateInput.value = '';

                    }

                    validateDates();

                }
            );


            endDateInput.addEventListener(
                'change',
                validateDates
            );

        }

    </script>


</body>

</html>
