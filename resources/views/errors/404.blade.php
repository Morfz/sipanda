@extends('errors.layout')
@section('title', '404 Halaman Tidak Ditemukan')
@section('icon_svg')
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
@endsection
@section('code_label', 'Kode Kesalahan: 404 Tidak Ditemukan')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', 'Halaman atau berkas yang Anda tuju tidak ditemukan atau telah dipindahkan ke tautan lain.')
@section('actions')
    <a href="/" class="block w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm">Kembali ke Beranda SIPANDA</a>
    <a href="/login" class="block w-full py-2.5 px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-700">Buka Halaman Masuk (Login)</a>
@endsection
