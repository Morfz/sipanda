@extends('errors.layout')
@section('title', '403 Akses Ditolak')
@section('ribbon_badge', 'Akses Terbatas')
@section('ribbon_badge_class', 'bg-rose-900/80 text-rose-200 border border-rose-700/50')
@section('icon_box_class', 'bg-rose-500/10 border border-rose-500/20 text-rose-400')
@section('icon_svg')
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
@endsection
@section('pill_class', 'bg-rose-500/10 text-rose-300 border-rose-500/20')
@section('code_label', 'Kode Kesalahan: 403 Akses Ditolak')
@section('heading', 'Akses Ditolak')
@section('message', !empty($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak memiliki wewenang atau hak akses untuk membuka halaman ini pada sistem SIPANDA.')
@section('actions')
    <a href="/login" class="block w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm">Buka Halaman Masuk (Login)</a>
    <a href="/" class="block w-full py-2.5 px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-700">Kembali ke Beranda SIPANDA</a>
@endsection
