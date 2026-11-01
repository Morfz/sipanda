<?php

test('[T-08] respons aplikasi menyertakan header keamanan X-Frame-Options, X-Content-Type-Options, dan Referrer-Policy', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);

    // X-Frame-Options: SAMEORIGIN
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');

    // X-Content-Type-Options: nosniff
    $response->assertHeader('X-Content-Type-Options', 'nosniff');

    // Referrer-Policy: same-origin
    $response->assertHeader('Referrer-Policy', 'same-origin');

    // Sesuai instruksi: JANGAN pasang Content-Security-Policy ketat
    expect($response->headers->has('Content-Security-Policy'))->toBeFalse();
});
