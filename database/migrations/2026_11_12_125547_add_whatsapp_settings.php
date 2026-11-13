<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambahkan pengaturan notifikasi WhatsApp ke tabel settings.
     */
    public function up(): void
    {
        $settings = [
            [
                'key'         => 'whatsapp_enabled',
                'value'       => '0',
                'description' => 'Aktifkan notifikasi WhatsApp (1 = aktif, 0 = nonaktif)',
            ],
            [
                'key'         => 'whatsapp_node_url',
                'value'       => 'http://127.0.0.1:3721',
                'description' => 'URL service Node.js Baileys WhatsApp (jalankan services/whatsapp/start-wa.bat)',
            ],
            [
                'key'         => 'whatsapp_api_key',
                'value'       => '',
                'description' => 'API key opsional untuk keamanan service WhatsApp (isi jika WA_API_KEY diset)',
            ],
            [
                'key'         => 'whatsapp_group_id',
                'value'       => '',
                'description' => 'ID grup WhatsApp tujuan notifikasi (format: 628xxx-123456@g.us atau nomor individu)',
            ],
            [
                'key'         => 'whatsapp_notify_scan',
                'value'       => '1',
                'description' => 'Kirim notifikasi setiap scan berhasil (1 = ya, 0 = tidak)',
            ],
            [
                'key'         => 'whatsapp_notify_anomaly',
                'value'       => '1',
                'description' => 'Kirim notifikasi setiap anomali/pelanggaran terdeteksi (1 = ya, 0 = tidak)',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }

    /**
     * Hapus pengaturan WhatsApp.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'whatsapp_enabled',
            'whatsapp_node_url',
            'whatsapp_api_key',
            'whatsapp_group_id',
            'whatsapp_notify_scan',
            'whatsapp_notify_anomaly',
        ])->delete();
    }
};
