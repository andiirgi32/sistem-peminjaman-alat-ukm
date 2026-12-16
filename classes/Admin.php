<?php
/**
 * ============================================================================
 *  POLA DESAIN: FACTORY -- Varian Konkret
 * ============================================================================
 *  File   : classes/Admin.php
 *  Tujuan : Realisasi peran Admin dari kontrak User.
 * ----------------------------------------------------------------------------
 *  - login()       : mengisi session dari baris users yang sudah diverifikasi.
 *  - getDashboardRoute() : 'admin/index.php' (panel pengelolaan).
 *  - getRole()     : 'admin'.
 *  Penambahan perilaku khusus admin di masa depan cukup ditambahkan di sini,
 *  tanpa menyentuh kode klien (halaman login / guard).
 * ============================================================================
 */

final class Admin implements User
{
    public function login(array $userData): bool
    {
        if (empty($userData)) {
            return false;
        }
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['name']    = $userData['name'];
        $_SESSION['role']    = $userData['role'];
        $_SESSION['nim']     = $userData['NIM'] ?? null;
        return true;
    }

    public function getDashboardRoute(): string
    {
        return 'admin/index.php';
    }

    public function getRole(): string
    {
        return 'admin';
    }
}
