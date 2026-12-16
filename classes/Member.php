<?php
/**
 * ============================================================================
 *  POLA DESAIN: FACTORY -- Varian Konkret
 * ============================================================================
 *  File   : classes/Member.php
 *  Tujuan : Realisasi peran Member dari kontrak User.
 * ----------------------------------------------------------------------------
 *  - login()       : mengisi session dari baris users yang sudah diverifikasi.
 *  - getDashboardRoute() : 'client/index.php' (katalog peminjaman).
 *  - getRole()     : 'member'.
 * ============================================================================
 */

final class Member implements User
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
        return 'client/index.php';
    }

    public function getRole(): string
    {
        return 'member';
    }
}
