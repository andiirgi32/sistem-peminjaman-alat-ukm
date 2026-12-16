<?php
/**
 * ============================================================================
 *  db.php -- PUSAT BOOTSTRAP APLIKASI
 * ============================================================================
 *  File ini di-require oleh semua halaman (admin/*, client/*, root).
 *  Bertugas:
 *    1. Memulai session.
 *    2. Mendaftarkan autoloader untuk kelas pola desain di folder classes/.
 *    3. Menyediakan koneksi $pdo lewat POLA SINGLETON (DatabaseConnection).
 *    4. Menyediakan helper otentikasi: checkAuth() & requireRole().
 * ----------------------------------------------------------------------------
 *  Karena $pdo tetap diekspos sebagai variabel global, SEMUA halaman lama
 *  yang menulis `require '../db.php'; ... $pdo->query(...)` TETAP JALAN
 *  tanpa perubahan -- kini koneksinya bersumber dari satu instansi Singleton.
 * ============================================================================
 */

/* 1. Mulai session (guard: beberapa halaman sudah memanggil session_start()
 *    sebelum require db.php -- hindari notice/warning double-start). */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* 1. Autoloader sederhana: muat kelas dari folder classes/ secara otomatis.
 *    __DIR__ selalu merujuk root project (lokasi db.php), jadi aman dipanggil
 *    dari halaman mana pun (admin/* maupun root). */
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/* 2. POLA SINGLETON -- satu-satunya koneksi PDO yang dibagikan ke seluruh
 *    modul. Tidak ada `new PDO(...)` di file lain. */
$pdo = DatabaseConnection::getInstance()->getConnection();

/**
 * Pastikan pengguna sudah login. Jika belum, redirect ke halaman login.
 * (Dipakai oleh halaman di folder admin/ & client/ -> redirect ../index.php)
 */
function checkAuth(): void
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit;
    }
}

/**
 * POLA FACTORY (penerapan di sisi guard halaman).
 *
 * Pastikan pengguna memiliki peran tertentu. Jika tidak, arahkan otomatis
 * ke dashboard milik perannya lewat UserFactory (routing polimorfik).
 * Mengganti blok manual lama:
 *     if ($_SESSION['role'] != 'admin') { header("Location: ../client/index.php"); exit; }
 *
 * @param string $role Peran yang diwajibkan ('admin' | 'member').
 */
function requireRole(string $role): void
{
    checkAuth();
    if (($_SESSION['role'] ?? '') !== $role) {
        // Factory menentukan route tujuan sesuai peran pengguna yang sedang login.
        $user = UserFactory::createUser($_SESSION['role']);
        // Halaman admin/ & client/ berada satu level di bawah root,
        // jadi naik dulu ke root (../) lalu ke route peran.
        header("Location: ../" . $user->getDashboardRoute());
        exit;
    }
}

/**
 * Helper: bangun LoanSubject standar dengan Observer default sudah terdaftar
 * (StockManager + UINotifier). Dipakai di admin/approvals.php & returns.php.
 */
function buildLoanSubject(): LoanSubject
{
    $subject = new LoanSubject();
    $subject->attach(new StockManager($GLOBALS['pdo']));
    $subject->attach(new UINotifier());
    return $subject;
}
