<?php

test('404 error page displays custom Indonesian view with Lapas Cirebon dark navy ribbon', function () {
    $response = $this->get('/halaman-yang-pasti-tidak-ada-di-spion-999');

    $response->assertStatus(404);
    $response->assertSee('SPION LAPAS CIREBON');
    $response->assertSee('Halaman Tidak Ditemukan');
    $response->assertSee('Pita Resmi');
    $response->assertSee('Kembali ke Beranda SPION');
});

test('419 error page displays session expiration explanation and reload button', function () {
    $view = $this->view('errors.419');

    $view->assertSee('SPION LAPAS CIREBON');
    $view->assertSee('Sesi Telah Berakhir');
    $view->assertSee('Muat Ulang Halaman');
    $view->assertSee('Masuk Kembali (Login)');
});

test('500 error page displays server error notification in Indonesian', function () {
    $view = $this->view('errors.500');

    $view->assertSee('SPION LAPAS CIREBON');
    $view->assertSee('Terjadi Kendala Sistem');
    $view->assertSee('Muat Ulang Halaman');
});

test('503 error page displays maintenance notice in Indonesian', function () {
    $view = $this->view('errors.503');

    $view->assertSee('SPION LAPAS CIREBON');
    $view->assertSee('Sistem Dalam Pemeliharaan');
    $view->assertSee('Muat Ulang Halaman');
});

test('403 error page displays restricted access notice with dark navy ribbon', function () {
    $view = $this->view('errors.403');

    $view->assertSee('SPION LAPAS CIREBON');
    $view->assertSee('Akses Ditolak');
});
