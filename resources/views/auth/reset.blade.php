@extends('layouts.app')
@section('title', 'Jawab Pertanyaan Rahasia')
@section('content')
<section class="relative min-h-screen grid place-items-center p-4">
    <div class="absolute top-4 right-4"><x-theme-switch /></div>
    <div class="card au w-full max-w-sm p-6 sm:p-8">
        <div class="w-14 h-14 rounded-2xl bg-linear-to-br from-emerald-400 to-emerald-800 text-white grid place-items-center text-2xl shadow-lg shadow-emerald-600/30 mx-auto"><i class="bi bi-shield-lock-fill"></i></div>
        <h1 class="text-xl font-bold text-center mt-4">Pertanyaan Rahasia</h1>
        <p class="mut text-center mt-1 mb-1 text-sm">Akun <b class="text-slate-700">{{ '@'.$username }}</b></p>
        <p class="text-center font-semibold mb-5 text-sm">{{ $question }}</p>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
            @csrf
            <div>
                <label class="mut" for="fa">Jawaban</label>
                <input id="fa" name="answer" class="inp mt-1" autocomplete="off" placeholder="Jawaban pertanyaan rahasia" required autofocus>
                @error('answer')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mut" for="fp">Kata sandi baru</label>
                <input id="fp" name="password" type="password" class="inp mt-1" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
            </div>
            <div>
                <label class="mut" for="fc">Ulangi kata sandi baru</label>
                <input id="fc" name="password_confirmation" type="password" class="inp mt-1" autocomplete="new-password" required>
                @error('password')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-p w-full"><i class="bi bi-check2"></i> Simpan kata sandi baru</button>
        </form>

        <a href="{{ route('password.request') }}" class="mut text-center block mt-5 text-sm hover:underline"><i class="bi bi-arrow-left"></i> Ganti nama pengguna</a>
    </div>
</section>
@endsection
