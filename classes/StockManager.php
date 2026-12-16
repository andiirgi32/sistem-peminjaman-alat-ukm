<?php
/**
 * ============================================================================
 *  POLA DESAIN: OBSERVER -- Pengawas Konkret
 * ============================================================================
 *  File   : classes/StockManager.php
 *  Tujuan : Bereaksi terhadap perubahan status peminjaman dengan
 *           menyesuaikan stok `available` pada tabel items.
 * ----------------------------------------------------------------------------
 *  Aturan bisnis (dipertahankan dari logika asli aplikasi):
 *    - status 'borrowed'  (serah terima / barang diambil) -> available - 1
 *    - status 'returned'  (pengembalian)                  -> available + 1,
 *      KECUALI kondisi 'Hilang' atau 'Rusak Berat' (barang tidak kembali).
 *    - status 'approved' / 'pending' / 'rejected'         -> tidak ubah stok
 *      fisik (approved = reservasi, barang belum keluar fisik).
 * ----------------------------------------------------------------------------
 *  Catatan: pada laporan konseptual, StockManager digambar bereaksi pada
 *  status 'approved'. Pada implementasi nyata ini kami selaraskan trigger-nya
 *  dengan alur bisnis aplikasi yang sebenarnya: pengurangan stok terjadi saat
 *  barang diambil (borrowed), bukan saat disetujui (approved). Pola Observer-
 *  nya tetap sama; hanya kondisi picunya disesuaikan agar aplikasi berjalan
 *  benar.
 * ============================================================================
 */

final class StockManager implements Observer
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function update(string $status, array $context = []): void
    {
        // Ambil item_id dari context, atau cari dari tabel loans sebagai fallback
        $itemId = $context['item_id'] ?? null;
        if (!$itemId && isset($context['loan_id'])) {
            $stmt = $this->pdo->prepare("SELECT item_id FROM loans WHERE id = ?");
            $stmt->execute([$context['loan_id']]);
            $itemId = $stmt->fetchColumn();
        }
        if (!$itemId) {
            return; // tidak ada item yang bisa disesuaikan
        }

        if ($status === 'borrowed') {
            // Barang fisik keluar -> stok available berkurang
            $this->pdo->prepare("UPDATE items SET available = available - 1 WHERE id = ?")
                      ->execute([$itemId]);
            return;
        }

        if ($status === 'returned') {
            // Kembalikan stok KECUALI barang hilang / rusak berat
            $condition = $context['condition'] ?? 'Baik';
            if ($condition !== 'Hilang' && $condition !== 'Rusak Berat') {
                $this->pdo->prepare("UPDATE items SET available = available + 1 WHERE id = ?")
                          ->execute([$itemId]);
            }
            return;
        }

        // approved / pending / rejected -> tidak ada efek pada stok fisik
    }
}
