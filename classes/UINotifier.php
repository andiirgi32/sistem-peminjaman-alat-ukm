<?php
/**
 * ============================================================================
 *  POLA DESAIN: OBSERVER -- Pengawas Konkret
 * ============================================================================
 *  File   : classes/UINotifier.php
 *  Tujuan : Bereaksi terhadap perubahan status peminjaman dengan menyimpan
 *           notifikasi (flash message) yang ditampilkan di dashboard.
 * ----------------------------------------------------------------------------
 *  UINotifier membuktikan nilai pola Observer: menambah efek baru (notifikasi)
 *  TIDAK menyentuh kode Subject maupun StockManager -- cukup daftarkan diri
 *  via attach(). Titik ekstensi ini adalah tempat masa depan untuk hook
 *  notifikasi email / WhatsApp sebagaimana diilustrasikan pada laporan.
 * ============================================================================
 */

final class UINotifier implements Observer
{
    /** Peta status -> label ramah-baca */
    private const LABELS = [
        'pending'   => 'diajukan (menunggu persetujuan)',
        'approved'  => 'disetujui',
        'borrowed'  => 'diambil (sedang dipinjam)',
        'returned'  => 'dikembalikan',
        'rejected'  => 'ditolak',
    ];

    public function update(string $status, array $context = []): void
    {
        $loanId = $context['loan_id'] ?? '?';
        $label  = self::LABELS[$status] ?? $status;
        $msg    = "Peminjaman #{$loanId} {$label}.";

        // Pastikan session aktif sebelum menyimpan flash
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'][] = $msg;

        // --- Titik ekstensi (hook) masa depan ---------------------------
        // Sesuai ide "notifikasi email" pada laporan, di sini bisa ditambah:
        //
        //   $userEmail = $context['user_email'] ?? '';
        //   if ($userEmail) { mail($userEmail, "Status Peminjaman #{$loanId}", $msg); }
        //
        // atau push row ke tabel `notifications`, kirim WhatsApp, dsb.
        // Tidak ada kode Subject / StockManager yang perlu diubah.
        // ----------------------------------------------------------------
    }
}
