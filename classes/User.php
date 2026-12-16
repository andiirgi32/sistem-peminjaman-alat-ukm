<?php
/**
 * ============================================================================
 *  POLA DESAIN: FACTORY
 * ============================================================================
 *  File   : classes/User.php
 *  Tujuan : Kontrak abstrak (interface) untuk seluruh varian pengguna.
 * ----------------------------------------------------------------------------
 *  Interface ini menjadi supertype umum bagi Admin dan Member. Modul klien
 *  (halaman login, guard requireRole) hanya berinteraksi dengan tipe `User`,
 *  TIDAK PERNAH dengan kelas konkret. Inilah pondasi polimorfisme yang
 *  membuat sistem terbuka untuk penambahan peran baru (Open/Closed).
 * ----------------------------------------------------------------------------
 *  Catatan parameter login():
 *    Pada rancangan konseptual laporan, login() digambar tanpa parameter.
 *    Pada implementasi nyata kami menambahkan parameter array $userData
 *    (baris hasil SELECT dari tabel users yang SUDAH diverifikasi password-
 *    verify di halaman login) agar metode dapat mengisi $_SESSION.
 * ============================================================================
 */

interface User
{
    /**
     * Jalankan aksi login spesifik peran: mengisi session dari data pengguna
     * yang sudah diverifikasi.
     *
     * @param array $userData Baris users (id, name, role, NIM, ...) yang valid.
     * @return bool True bila session berhasil diisi.
     */
    public function login(array $userData): bool;

    /**
     * Rute dashboard tujuan setelah login (relatif terhadap root project).
     * Mis. Admin => 'admin/index.php', Member => 'client/index.php'.
     */
    public function getDashboardRoute(): string;

    /** Nama peran ('admin' / 'member'). */
    public function getRole(): string;
}
