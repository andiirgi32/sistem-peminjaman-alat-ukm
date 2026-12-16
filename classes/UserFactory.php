<?php
/**
 * ============================================================================
 *  POLA DESAIN: FACTORY -- Pabrik Pencipta Objek
 * ============================================================================
 *  File   : classes/UserFactory.php
 *  Tujuan : Memusatkan logika penciptaan objek User berdasarkan peran.
 * ----------------------------------------------------------------------------
 *  Modul klien (halaman login, guard requireRole) CUKUP memanggil:
 *
 *      $user = UserFactory::createUser($role);
 *
 *  dan TIDAK PERNAH melakukan `new Admin()` / `new Member()` sendiri.
 *  Factory-lah yang menentukan kelas konkret mana yang diinstansiasi.
 *  Akibatnya, penambahan peran baru (mis. 'superadmin') hanya menyentuh
 *  Factory + menambah satu kelas konkret -- kode klien tetap utuh
 *  (prinsip Open/Closed).
 * ============================================================================
 */

final class UserFactory
{
    /**
     * Buat objek User sesuai peran.
     *
     * @param string $role 'admin' | 'member'
     * @return User Instansi konkret (Admin / Member).
     * @throws InvalidArgumentException Bila peran tidak dikenal.
     */
    public static function createUser(string $role): User
    {
        return match ($role) {
            'admin'  => new Admin(),
            'member' => new Member(),
            default  => throw new InvalidArgumentException("Peran tidak valid: {$role}"),
        };
    }
}
