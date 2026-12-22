<?php
/**
 * BLOK PHP ATAS: register.php
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada register.php
 * dengan blok ini. Bagian HTML di bawahnya TIDAK berubah.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Penting) Password kini divalidasi panjangnya di server: minimal 6
 *    karakter. Dulu placeholder form sudah menulis "Minimal 6 karakter"
 *    tetapi server tidak pernah memeriksanya.
 */

session_start();
require 'db.php';

$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $name = trim($_POST['name']);      // Nama Lengkap (untuk tampilan)
    $nim = trim($_POST['nim']);        // NIM Mahasiswa (wajib, NOT NULL di DB)
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Validasi Input Kosong
    if (empty($username) || empty($name) || empty($nim) || empty($password)) {
        $msg = "Semua kolom harus diisi!";
    }
    // 2. Validasi Konfirmasi Password
    elseif ($password !== $confirm_password) {
        $msg = "Password dan Konfirmasi Password tidak cocok!";
    }
    // 3. === BUGFIX (Penting): panjang password minimal 6 karakter (server-side) ===
    elseif (strlen($password) < 6) {
        $msg = "Password minimal 6 karakter!";
    }
    else {
        // 4. Cek apakah username sudah ada di database
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() > 0) {
            $msg = "Username sudah digunakan, silakan pilih yang lain.";
        } else {
            // 5. Simpan User Baru
            // Enkripsi password agar aman
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Role otomatis diset 'member'
            $role = 'member';

            $sql = "INSERT INTO users (username, password, name, role, NIM) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);

            if ($stmt->execute([$username, $hashed_password, $name, $role, $nim])) {
                // Jika sukses, arahkan ke halaman login
                echo "<script>
                        alert('Registrasi Berhasil! Silakan Login.');
                        window.location.href = 'index.php';
                      </script>";
                exit;
            } else {
                $msg = "Terjadi kesalahan sistem, coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun | UKM Inventaris</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>

    <div class="register-wrapper">

        <!-- =========================
             BRANDING PANEL
        ========================== -->

        <section class="branding-panel">

            <div class="circle circle-one"></div>
            <div class="circle circle-two"></div>
            <div class="circle circle-three"></div>

            <div class="brand-content">

                <!-- LOGO -->
                <div class="brand-logo">

                    <div class="brand-logo-icon">
                        <i class="fas fa-box-open"></i>
                    </div>

                    <span>UKM Inventaris</span>

                </div>

                <h1>
                    Bergabung
                    <span>Bersama Kami</span>
                </h1>

                <p class="brand-description">
                    Buat akun sekarang dan nikmati kemudahan
                    dalam mengajukan serta memantau peminjaman
                    alat dan perlengkapan UKM.
                </p>

                <!-- FEATURES -->

                <div class="feature-list">

                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>

                        <span>
                            Pendaftaran akun yang mudah dan cepat
                        </span>

                    </div>

                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-box-open"></i>
                        </div>

                        <span>
                            Akses katalog inventaris UKM
                        </span>

                    </div>

                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-clock-rotate-left"></i>
                        </div>

                        <span>
                            Pantau riwayat peminjaman kapan saja
                        </span>

                    </div>

                </div>

            </div>

        </section>

        <!-- =========================
             REGISTER AREA
        ========================== -->

        <main class="register-area">

            <div class="register-card">

                <!-- MOBILE LOGO -->

                <div class="mobile-logo">

                    <div class="mobile-logo-icon">
                        <i class="fas fa-box-open"></i>
                    </div>

                    <span>UKM Inventaris</span>

                </div>

                <!-- HEADER -->

                <div class="register-header">

                    <h2>
                        Buat Akun Baru ✨
                    </h2>

                    <p>
                        Lengkapi data berikut untuk membuat akun UKM Inventaris.
                    </p>

                </div>

                <!-- MESSAGE -->

                <?php if ($msg): ?>

                    <div class="message">

                        <i class="fas fa-circle-exclamation"></i>

                        <span>
                            <?= htmlspecialchars($msg) ?>
                        </span>

                    </div>

                <?php endif; ?>

                <!-- FORM -->

                <form method="POST">

                    <!-- USERNAME -->

                    <div class="form-group">

                        <label for="username">
                            Username
                        </label>

                        <div class="input-wrapper">

                            <i class="fas fa-user input-icon"></i>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-input"
                                placeholder="Contoh: andi123"
                                autocomplete="off"
                                required
                            >

                        </div>

                    </div>

                    <!-- NAMA LENGKAP -->

                    <div class="form-group">

                        <label for="name">
                            Nama Lengkap
                        </label>

                        <div class="input-wrapper">

                            <i class="fas fa-id-card input-icon"></i>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-input"
                                placeholder="Contoh: Andi Pratama"
                                autocomplete="name"
                                required
                            >

                        </div>

                    </div>

                    <!-- NIM -->

                    <div class="form-group">

                        <label for="nim">
                            NIM (Nomor Induk Mahasiswa)
                        </label>

                        <div class="input-wrapper">

                            <i class="fas fa-hashtag input-icon"></i>

                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                class="form-input"
                                placeholder="Contoh: D0224318"
                                autocomplete="off"
                                required
                            >

                        </div>

                    </div>

                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <i class="fas fa-lock input-icon"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input"
                                placeholder="Minimal 6 karakter"
                                autocomplete="new-password"
                                required
                             minlength="6">

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="password"
                                aria-label="Tampilkan password">

                                <i class="fas fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <!-- KONFIRMASI PASSWORD -->

                    <div class="form-group">

                        <label for="confirm_password">
                            Konfirmasi Password
                        </label>

                        <div class="input-wrapper">

                            <i class="fas fa-lock input-icon"></i>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-input"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                required
                             minlength="6">

                            <button
                                type="button"
                                class="password-toggle"
                                data-target="confirm_password"
                                aria-label="Tampilkan password">

                                <i class="fas fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <!-- SUBMIT -->

                    <button
                        type="submit"
                        class="register-button">

                        <i class="fas fa-user-plus"></i>

                        Daftar Sekarang

                    </button>

                </form>

                <!-- LOGIN -->

                <div class="login-link">

                    Sudah memiliki akun?

                    <a href="index.php">
                        Masuk di sini
                    </a>

                </div>

                <!-- FOOTER -->

                <div class="register-footer">

                    <i class="fas fa-shield-halved"></i>

                    Sistem Peminjaman Alat UKM

                </div>

            </div>

        </main>

    </div>

    <!-- =========================
         PASSWORD TOGGLE
    ========================== -->

    <script>
        const passwordToggles =
            document.querySelectorAll('.password-toggle');

        passwordToggles.forEach(function(button) {

            button.addEventListener('click', function() {

                const targetId =
                    this.getAttribute('data-target');

                const input =
                    document.getElementById(targetId);

                const icon =
                    this.querySelector('i');

                if (!input) return;

                const isPassword =
                    input.getAttribute('type') === 'password';

                input.setAttribute(
                    'type',
                    isPassword ? 'text' : 'password'
                );

                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');

                this.setAttribute(
                    'aria-label',
                    isPassword
                        ? 'Sembunyikan password'
                        : 'Tampilkan password'
                );

            });

        });
    </script>

</body>
</html>
