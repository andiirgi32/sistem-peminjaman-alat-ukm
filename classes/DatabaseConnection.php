<?php
/**
 * ============================================================================
 *  POLA DESAIN: SINGLETON
 * ============================================================================
 *  File   : classes/DatabaseConnection.php
 *  Tujuan : Manajemen Koneksi Basis Data (PDO)
 * ----------------------------------------------------------------------------
 *  Menjamin bahwa kelas koneksi hanya menghasilkan TEPAT SATU instansi PDO
 *  sepanjang siklus hidup request. Seluruh modul (admin/*, client/*, root)
 *  berbagi koneksi yang sama, sehingga:
 *    - memori tidak boros akibat duplikasi objek koneksi,
 *    - tidak menerobos connection limit server MySQL,
 *    - state koneksi (atribut PDO) konsisten di seluruh aplikasi.
 * ----------------------------------------------------------------------------
 *  Struktur (sesuai rancangan class diagram pada laporan):
 *    1. private static ?DatabaseConnection $instance  -> penampung instansi
 *    2. private PDO $pdo                              -> resource koneksi
 *    3. private function __construct()                -> cegah `new` dari luar
 *    4. public static function getInstance()          -> pintu akses global
 *    5. public function getConnection()               -> pintu akses fungsional
 * ----------------------------------------------------------------------------
 *  Catatan: lazy initialization -- koneksi baru benar-benar dibuat saat
 *  getInstance() pertama kali dipanggil, bukan saat aplikasi dimuat.
 * ============================================================================
 */

final class DatabaseConnection
{
    /* 1. Atribut statis penampung instansi (milik kelas, bukan objek) */
    private static ?DatabaseConnection $instance = null;

    /* 2. Atribut penampung resource koneksi PDO sesungguhnya */
    private PDO $pdo;

    /* 3. Constructor PRIVATE -- larangan `new DatabaseConnection()` dari luar */
    private function __construct()
    {
        $host = 'localhost';
        $db   = 'ukm_rental';
        $user = 'root';
        $pass = '';

        // $host = 'sql200.infinityfree.com';
        // $db   = 'if0_43340737_ukmrental';
        // $user = 'if0_43340737';
        // $pass = '280206irgi';

        try {
            $this->pdo = new PDO(
                "mysql:host={$host};dbname={$db};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die("Koneksi gagal: " . $e->getMessage());
        }
    }

    /* Cegah cloning & unserializing agar Singleton tidak "bocor" */
    private function __clone(): void {}
    public function __wakeup(): void
    {
        throw new Exception("Tidak boleh deserialize singleton DatabaseConnection.");
    }

    /* 4. Pintu akses global -- satu-satunya cara sah mendapatkan instansi */
    public static function getInstance(): DatabaseConnection
    {
        if (self::$instance === null) {
            self::$instance = new DatabaseConnection();   // lazy init
        }
        return self::$instance;
    }

    /* 5. Pintu akses fungsional -- kembalikan PDO siap pakai */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}
