<?php

test('404 error page displays custom Indonesian view with Lapas Kelas II Banjarmasin dark navy ribbon', function () {
    $response = $this->get('/halaman-yang-pasti-tidak-ada-di-sipanda-999');

    $response->assertStatus(404);
    $response->assertSee('SIPANDA LAPAS KELAS II BANJARMASIN');
    $response->assertSee('Halaman Tidak Ditemukan');
    $response->assertSee('Pita Resmi');
    $response->assertSee('Kembali ke Beranda SIPANDA');
});

test('419 error page displays session expiration explanation and reload button', function () {
    $view = $this->view('errors.419');

    $view->assertSee('SIPANDA LAPAS KELAS II BANJARMASIN');
    $view->assertSee('Sesi Telah Berakhir');
    $view->assertSee('Muat Ulang Halaman');
    $view->assertSee('Masuk Kembali (Login)');
});

test('500 error page displays server error notification in Indonesian', function () {
    $view = $this->view('errors.500');

    $view->assertSee('SIPANDA LAPAS KELAS II BANJARMASIN');
    $view->assertSee('Terjadi Kendala Sistem');
    $view->assertSee('Muat Ulang Halaman');
});

test('503 error page displays maintenance notice in Indonesian', function () {
    $view = $this->view('errors.503');

    $view->assertSee('SIPANDA LAPAS KELAS II BANJARMASIN');
    $view->assertSee('Sistem Dalam Pemeliharaan');
    $view->assertSee('Muat Ulang Halaman');
});

test('403 error page displays restricted access notice with dark navy ribbon', function () {
    $view = $this->view('errors.403');

    $view->assertSee('SIPANDA LAPAS KELAS II BANJARMASIN');
    $view->assertSee('Akses Ditolak');
});
