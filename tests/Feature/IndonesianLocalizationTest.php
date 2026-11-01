<?php

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    App::setLocale('id');
});

test('pagination language lines return formal Indonesian text', function () {
    expect(__('pagination.previous'))->toBe('&laquo; Sebelumnya')
        ->and(__('pagination.next'))->toBe('Berikutnya &raquo;');
});

test('validation language lines return formal Indonesian error messages', function () {
    expect(__('validation.required', ['attribute' => 'nama']))
        ->toBe('Isian nama wajib diisi.')
        ->and(__('validation.email', ['attribute' => 'surel']))
        ->toBe('Isian surel harus berupa alamat surel (email) yang valid.')
        ->and(__('validation.min.string', ['attribute' => 'kata sandi', 'min' => 8]))
        ->toBe('Isian kata sandi minimal harus 8 karakter.')
        ->and(__('validation.unique', ['attribute' => 'NIP']))
        ->toBe('Isian NIP sudah digunakan sebelumnya.')
        ->and(__('validation.confirmed', ['attribute' => 'kata sandi']))
        ->toBe('Konfirmasi isian kata sandi tidak cocok.');
});

test('Laravel validator automatically generates Indonesian error message using localized attribute names', function () {
    $validator = Validator::make([
        'email' => 'bukan-email-valid',
        'nip' => '',
    ], [
        'email' => 'required|email',
        'nip' => 'required',
    ]);

    expect($validator->fails())->toBeTrue();
    
    $errors = $validator->errors();
    expect($errors->first('email'))->toBe('Isian alamat surel harus berupa alamat surel (email) yang valid.')
        ->and($errors->first('nip'))->toBe('Isian NIP wajib diisi.');
});
