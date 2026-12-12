@extends('errors.layout')
@section('title', '419 Sesi Berakhir')
@section('ribbon_badge', 'Sesi Kedaluwarsa')
@section('ribbon_badge_class', 'bg-amber-900/80 text-amber-200 border border-amber-700/50')
@section('icon_box_class', 'bg-amber-500/10 border border-amber-500/20 text-amber-400')
@section('icon_svg')
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
@endsection
@section('pill_class', 'bg-amber-500/10 text-amber-300 border-amber-500/20')
@section('code_label', 'Kode Kesalahan: 419 Halaman Kedaluwarsa')
@section('heading', 'Sesi Telah Berakhir')
@section('message', 'Masa aktif sesi kerja atau token keamanan formulir Anda telah berakhir demi keamanan data. Silakan muat ulang halaman untuk memperbarui sesi atau masuk kembali ke dalam sistem.')
@section('actions')
    <button type="button" onclick="window.location.reload();" class="w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
        Muat Ulang Halaman
    </button>
    <a href="/login" class="block w-full py-2.5 px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-700">Masuk Kembali (Login)</a>
@endsection
@section('footer_org', 'Kementerian Imigrasi dan Pemasyarakatan RI')
