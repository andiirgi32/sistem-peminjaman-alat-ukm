<?php
/**
 * ============================================================================
 *  POLA DESAIN: OBSERVER -- Subject (Penerbit / Publikator)
 * ============================================================================
 *  File   : classes/LoanSubject.php
 *  Tujuan : Entitas inti Peminjaman yang statusnya ingin dimonitor.
 * ----------------------------------------------------------------------------
 *  Saat setStatus() dipanggil, Subject menyimpan state barunya lalu otomatis
 *  menyiarkan (notify) ke SELURUH Observer terdaftar. Subject tidak tahu
 *  menahu implementasi observer -- ia hanya "memberi tahu" (tell, don't ask).
 * ----------------------------------------------------------------------------
 *  Catatan:
 *    - Subject TIDAK melakukan persistence ke tabel loans; itu tugas
 *      controller (halaman approvals/returns). Subject hanya memegang state
 *      di memori & memicu efek berantai, persis seperti rancangan konseptual
 *      laporan (setStatus mengubah $this->status lalu notify).
 *    - Parameter int $loanId & array $context ditambahkan agar Observer
 *      konkre dapat bertindak pada peminjaman yang spesifik.
 * ============================================================================
 */

class LoanSubject
{
    /** @var Observer[] Daftar Observer berlangganan */
    private array $observers = [];

    /** Status peminjaman saat ini (state di memori) */
    private string $status = 'pending';

    /** ID peminjaman yang statusnya sedang berubah */
    private ?int $loanId = null;

    /** Daftarkan Observer (berlangganan) */
    public function attach(Observer $observer): void
    {
        if (!in_array($observer, $this->observers, true)) {
            $this->observers[] = $observer;
        }
    }

    /** Cabut Observer (berhenti berlangganan) */
    public function detach(Observer $observer): void
    {
        $this->observers = array_values(
            array_filter($this->observers, fn($o) => $o !== $observer)
        );
    }

    /**
     * Ubah status peminjaman + picu efek berantai ke seluruh Observer.
     *
     * @param int    $loanId  ID peminjaman yang berubah.
     * @param string $status  Status baru.
     * @param array  $context Data pendukung (item_id, condition, user_id, dst).
     */
    public function setStatus(int $loanId, string $status, array $context = []): void
    {
        $this->loanId = $loanId;
        $this->status = $status;

        $context['loan_id'] = $loanId;
        $context['status']  = $status;

        $this->notify($status, $context);
    }

    /** Akses status saat ini */
    public function getStatus(): string
    {
        return $this->status;
    }

    /** Akses loan id saat ini */
    public function getLoanId(): ?int
    {
        return $this->loanId;
    }

    /** Siaran one-to-many ke seluruh Observer (broadcast) */
    private function notify(string $status, array $context): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($status, $context);
        }
    }
}
