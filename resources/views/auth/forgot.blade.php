@extends('layouts.app')
@section('title', 'Lupa Kata Sandi')
@section('content')
<section class="relative min-h-screen grid place-items-center p-4">
    <div class="absolute top-4 right-4"><x-theme-switch /></div>
    <div class="card au w-full max-w-sm p-6 sm:p-8">
        <div class="w-14 h-14 rounded-2xl bg-linear-to-br from-emerald-400 to-emerald-800 text-white grid place-items-center text-2xl shadow-lg shadow-emerald-600/30 mx-auto"><i class="bi bi-key-fill"></i></div>
        <h1 class="text-xl font-bold text-center mt-4">Lupa Kata Sandi</h1>
        <p class="mut text-center mt-1 mb-5 text-sm">Masukkan nama pengguna, lalu jawab pertanyaan rahasia Anda.</p>

        <form method="POST" action="{{ route('password.username') }}" class="space-y-3">
            @csrf
            <div>
                <label class="mut" for="fu">Nama pengguna</label>
                <input id="fu" name="username" value="{{ old('username') }}" class="inp mt-1" autocomplete="username" placeholder="Nama pengguna" required autofocus>
            </div>
            @error('username')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
            <button class="btn btn-p w-full">Lanjut</button>
        </form>

        <a href="{{ route('login') }}" class="mut text-center block mt-5 text-sm hover:underline"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a>
    </div>
</section>
@endsection
