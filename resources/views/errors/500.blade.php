@extends('errors.layout')
@section('title', '500 Terjadi Kendala Sistem')
@section('ribbon_badge', 'Kendala Server')
@section('ribbon_badge_class', 'bg-rose-900/80 text-rose-200 border border-rose-700/50')
@section('icon_box_class', 'bg-rose-500/10 border border-rose-500/20 text-rose-400')
@section('icon_svg')
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
@endsection
@section('pill_class', 'bg-rose-500/10 text-rose-300 border-rose-500/20')
@section('code_label', 'Kode Kesalahan: 500 Kesalahan Server')
@section('heading', 'Terjadi Kendala Sistem')
@section('message', 'Sistem mendeteksi kendala teknis internal saat memproses data. Tim teknis Administrator Lapas telah menerima catatan kejadian ini.')
@section('actions')
    <button type="button" onclick="window.location.reload();" class="w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
        Muat Ulang Halaman
    </button>
    <a href="/" class="block w-full py-2.5 px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-700">Kembali ke Beranda SIPANDA</a>
@endsection
@section('footer_org', 'Kementerian Imigrasi dan Pemasyarakatan RI')
