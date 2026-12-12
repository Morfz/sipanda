@extends('errors.layout')
@section('title', '503 Pemeliharaan Sistem')
@section('ribbon_badge', 'Pemeliharaan')
@section('icon_svg')
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
@endsection
@section('code_label', 'Kode Status: 503 Layanan Pemeliharaan')
@section('heading', 'Sistem Dalam Pemeliharaan')
@section('message', 'Sistem SIPANDA sedang melakukan proses pemeliharaan rutin atau pencadangan basis data. Layanan akan segera aktif kembali dalam beberapa menit.')
@section('actions')
    <button type="button" onclick="window.location.reload();" class="w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
        Muat Ulang Halaman
    </button>
@endsection
@section('footer_org', 'Kementerian Imigrasi dan Pemasyarakatan RI')
