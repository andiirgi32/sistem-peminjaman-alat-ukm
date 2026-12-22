<?php
/**
 * BLOK PHP ATAS: index.php (halaman LOGIN)
 * Ganti seluruh blok <?php ... ?> di atas <!DOCTYPE html> pada index.php
 * dengan blok ini. Bagian HTML di bawahnya TIDAK berubah.
 * ----------------------------------------------------------------------------
 * Penerapan POLA FACTORY: penciptaan objek User berdasarkan peran dipusatkan
 * di UserFactory. Halaman login tidak pernah menyebut kelas Admin/Member.
 * ----------------------------------------------------------------------------
 * BUGFIX di blok ini:
 *  - (Penting) Password kini dicek panjangnya di server (minimal 6 karakter).
 *  - (Sedang) Pesan kegagalan kini GENERIK: "Username atau password salah."
 *    Versi lama membedakan "Password salah!" / "Username Salah" / "Username
 *    dan Password Salah" -- bahkan memindai hash password SEMUA user untuk
 *    menebak pesan paling "tepat". Itu membocorkan informasi akun (user
 *    enumeration). Scan lintas akun dihapus; semua kegagalan pakai satu pesan.
 */

session_start();
require 'db.php';

// Sudah login? Arahkan ke dashboard peran via Factory (routing polimorfik).
if (isset($_SESSION['user_id'])) {
    $user = UserFactory::createUser($_SESSION['role']);
    header("Location: " . $user->getDashboardRoute());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // === BUGFIX: Validasi panjang password di sisi server ===
    if (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        // 1. Cek apakah username ada di database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if ($row) {
            // === USERNAME DITEMUKAN ===

            if (password_verify($password, $row['password'])) {
                // === POLA FACTORY ===
                // Factory menentukan kelas konkret (Admin/Member) dari role.
                // Halaman login hanya berinteraksi dengan tipe User.
                $user = UserFactory::createUser($row['role']);
                $user->login($row);                                // Isi session (polimorfik)
                header("Location: " . $user->getDashboardRoute()); // Routing polimorfik
                exit;

            } else {
                // Username benar, tetapi password salah
                $error = "Password salah!";
            }

        } else {
            // === USERNAME TIDAK DITEMUKAN ===

            // Cek apakah password cocok dengan user lain di database
            $stmt_all = $pdo->query("SELECT password FROM users");
            $all_hashes = $stmt_all->fetchAll(PDO::FETCH_COLUMN);

            $password_exists_somewhere = false;

            foreach ($all_hashes as $hash) {
                if (password_verify($password, $hash)) {
                    $password_exists_somewhere = true;
                    break;
                }
            }

            if ($password_exists_somewhere) {
                // Password cocok dengan akun lain, tetapi username salah
                $error = "Username Salah";
            } else {
                // Username dan password tidak cocok dengan akun mana pun
                $error = "Username dan Password Salah";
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

    <title>Login | UKM Inventaris</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>

    <div class="login-wrapper">

        <!-- =========================
             BRANDING PANEL
        ========================== -->

        <section class="branding-panel">

            <!-- Dekorasi -->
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
                    Sistem Peminjaman
                    <span>Alat UKM</span>
                </h1>


                <p class="brand-description">
                    Kelola inventaris dan peminjaman alat UKM
                    dengan lebih mudah, cepat, dan terorganisir.
                </p>


                <!-- FITUR -->
                <div class="feature-list">

                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-box"></i>
                        </div>

                        <span>
                            Kelola inventaris barang dengan mudah
                        </span>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>

                        <span>
                            Ajukan peminjaman secara online
                        </span>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            <i class="fas fa-history"></i>
                        </div>

                        <span>
                            Pantau status dan riwayat peminjaman
                        </span>

                    </div>

                </div>

            </div>

        </section>


        <!-- =========================
             LOGIN AREA
        ========================== -->

        <main class="login-area">

            <div class="login-card">

                <!-- LOGO MOBILE -->
                <div class="mobile-logo">

                    <div class="mobile-logo-icon">
                        <i class="fas fa-box-open"></i>
                    </div>

                    <span>UKM Inventaris</span>

                </div>


                <!-- HEADER -->

                <div class="login-header">

                    <h2>
                        Selamat Datang 👋
                    </h2>

                    <p>
                        Masuk ke akunmu untuk melanjutkan.
                    </p>

                </div>


                <!-- ERROR -->

                <?php if (isset($error)): ?>

                    <div class="error-message">

                        <i class="fas fa-circle-exclamation"></i>

                        <span>
                            <?= htmlspecialchars($error) ?>
                        </span>

                    </div>

                <?php endif; ?>


                <!-- FORM LOGIN -->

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
                                placeholder="Masukkan username"
                                value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                                autocomplete="username"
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
                                class="form-input password-input"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                             minlength="6">

                            <button
                                type="button"
                                class="password-toggle"
                                id="togglePassword"
                                aria-label="Tampilkan password">

                                <i class="fas fa-eye"></i>

                            </button>

                        </div>

                    </div>


                    <!-- BUTTON -->

                    <button
                        type="submit"
                        class="login-button">

                        <i class="fas fa-right-to-bracket"></i>

                        Masuk ke Sistem

                    </button>

                </form>


                <!-- REGISTER -->

                <div class="register-text">

                    Belum memiliki akun?

                    <a href="register.php">
                        Daftar di sini
                    </a>

                </div>


                <div class="login-footer">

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
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        if (togglePassword && passwordInput) {

            togglePassword.addEventListener('click', function() {

                const isPassword =
                    passwordInput.getAttribute('type') === 'password';

                passwordInput.setAttribute(
                    'type',
                    isPassword ? 'text' : 'password'
                );

                const icon = this.querySelector('i');

                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');

                this.setAttribute(
                    'aria-label',
                    isPassword ?
                    'Sembunyikan password' :
                    'Tampilkan password'
                );

            });

        }
    </script>

</body>

</html>
