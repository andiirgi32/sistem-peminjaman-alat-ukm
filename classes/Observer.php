<?php
/**
 * ============================================================================
 *  POLA DESAIN: OBSERVER -- Kontrak Pengawas
 * ============================================================================
 *  File   : classes/Observer.php
 *  Tujuan : Interface seragam bagi seluruh modul yang ingin bereaksi
 *           terhadap perubahan status peminjaman.
 * ----------------------------------------------------------------------------
 *  Setiap Observer cukup mengimplementasikan update() dan mendaftarkan diri
 *  via LoanSubject::attach(). Subject TIDAK pernah tahu implementasi konkret
 *  observer apa pun -- inilah inti loose coupling pola Observer.
 * ----------------------------------------------------------------------------
 *  Catatan parameter:
 *    Rancangan konseptual laporan menuliskan update(string $status).
 *    Implementasi nyata menambahkan parameter array $context agar Observer
 *    (mis. StockManager) dapat mengenali loan_id, item_id, dan condition
 *    return untuk menyesuaikan stok secara tepat.
 * ============================================================================
 */

interface Observer
{
    /**
     * Dipanggil otomatis oleh LoanSubject::notify() saat status peminjaman berubah.
     *
     * @param string $status  Status baru: pending|approved|borrowed|returned|rejected.
     * @param array  $context Data pendukung: loan_id, item_id, condition, user_id, dst.
     */
    public function update(string $status, array $context = []): void;
}
