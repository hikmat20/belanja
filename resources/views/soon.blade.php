@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="au mb-4"><h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1></div>
<div class="card au text-center py-14">
    <div class="ico mx-auto mb-3 w-14 h-14 text-2xl"><i class="bi {{ $icon }}"></i></div>
    <div class="font-semibold">Halaman {{ $title }} dibangun di tahap berikutnya</div>
    <p class="mut text-sm mt-1">Tahap 1 mencakup login, master kategori &amp; barang, dan dashboard.</p>
    <a href="{{ route('dashboard') }}" class="btn btn-p mt-5"><i class="bi bi-house-door"></i> Kembali ke Dashboard</a>
</div>
@endsection
