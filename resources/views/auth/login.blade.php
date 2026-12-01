@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<section class="relative min-h-screen grid place-items-center p-4">
    <div class="absolute top-4 right-4"><x-theme-switch /></div>
    <div class="card au w-full max-w-sm p-6 sm:p-8">
        <div class="w-14 h-14 rounded-2xl bg-linear-to-br from-emerald-400 to-emerald-800 text-white grid place-items-center text-2xl shadow-lg shadow-emerald-600/30 mx-auto"><i class="bi bi-basket3-fill"></i></div>
        <h1 class="text-xl font-bold text-center mt-4">BelanjaKeluarga</h1>
        <p class="mut text-center mt-1 mb-5 text-sm">Masuk untuk mencatat belanja keluarga</p>

        <div class="grid grid-cols-2 gap-2 mb-4">
            <button type="button" class="btn btn-o" onclick="quick('suami')"><i class="bi bi-person"></i> Suami</button>
            <button type="button" class="btn btn-o" onclick="quick('istri')"><i class="bi bi-person-heart"></i> Istri</button>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-3">
            @csrf
            <div>
                <label class="mut" for="lu">Nama pengguna</label>
                <input id="lu" name="username" value="{{ old('username') }}" class="inp mt-1" autocomplete="username" placeholder="suami / istri" required autofocus>
            </div>
            <div>
                <label class="mut" for="lp">Kata sandi</label>
                <div class="relative">
                    <input id="lp" name="password" type="password" class="inp mt-1 pr-11" autocomplete="current-password" placeholder="••••••••" required>
                    <button type="button" class="absolute right-3 top-1/2 mt-0.5 -translate-y-1/2 text-slate-400 hover:text-slate-600" onclick="const i=document.getElementById('lp');i.type=i.type=='password'?'text':'password';this.firstElementChild.className='bi bi-eye'+(i.type=='text'?'-slash':'')"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            @error('username')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
            <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="remember" value="1" class="w-4 h-4 accent-emerald-600"> Ingat saya</label>
            <button class="btn btn-p w-full">Masuk</button>
        </form>
        <p class="mut text-center mt-5">Akun demo: <b>suami</b> atau <b>istri</b> · sandi <b>belanja123</b></p>
    </div>
</section>
@endsection
@push('scripts')
<script>
function quick(u){document.getElementById('lu').value=u;document.getElementById('lp').value='belanja123'}
</script>
@endpush
