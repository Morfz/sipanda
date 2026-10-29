<?php

test('akses registrasi publik dialihkan ke login demi keamanan internal lapas', function () {
    $response = $this->get('/register');

    $response->assertRedirect('/login');
});

test('upaya post pendaftaran mandiri publik dialihkan ke login', function () {
    $response = $this->post('/register', [
        'name' => 'Tamu Luar',
        'email' => 'tamu@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/login');
    $this->assertGuest();
});
