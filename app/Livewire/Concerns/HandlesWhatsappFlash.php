<?php

namespace App\Livewire\Concerns;

use App\Services\WhatsappService;

trait HandlesWhatsappFlash
{
    public ?string $waFlashMessage = null;
    public ?string $waFlashType = null;
    public ?string $waShareUrl = null;

    public function dismissWaFlash(): void
    {
        $this->waFlashMessage = null;
        $this->waFlashType = null;
        $this->waShareUrl = null;
    }

    protected function sendWhatsappAndFlash(
        string $shareMessage,
        callable $sender,
        string $successMessage,
        string $disabledMessage = 'Layanan bot WhatsApp belum aktif di Pengaturan. Gunakan tombol "Buka WhatsApp Web" untuk membagikan pesan secara instan.'
    ): void {
        $this->waShareUrl = app(WhatsappService::class)->getShareUrl($shareMessage);

        if (! WhatsappService::isEnabled()) {
            $this->waFlashMessage = $disabledMessage;
            $this->waFlashType = 'info';
            return;
        }

        $result = $sender();
        if ($result['success'] ?? false) {
            $this->waFlashMessage = $successMessage;
            $this->waFlashType = 'success';
        } else {
            $err = $result['error'] ?? 'Layanan tidak merespons';
            $this->waFlashMessage = "Gagal kirim otomatis ({$err}). Anda tetap dapat menggunakan tombol 'Buka WhatsApp Web' di bawah.";
            $this->waFlashType = 'warning';
        }
    }
}
