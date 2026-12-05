@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
@php($me = auth()->user())
<div class="au mb-4">
    <h1 class="text-2xl font-bold tracking-tight">Pengaturan</h1>
    <p class="mut text-sm mt-0.5">Profil, keamanan, dan pengguna aplikasi.</p>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <div class="card au">
        <h2 class="font-semibold mb-1">Profil saya</h2>
        <p class="mut mb-4">Nama ini tampil sebagai pencatat di riwayat belanja.</p>
        <form method="POST" action="{{ route('pengaturan.profil') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="profil">
            <div>
                <label class="mut" for="pn">Nama</label>
                <input id="pn" name="name" class="inp mt-1" autocomplete="name" required
                       value="{{ old('_form') === 'profil' ? old('name', $me->name) : $me->name }}">
            </div>
            <div>
                <label class="mut" for="pu">Nama pengguna</label>
                <input id="pu" name="username" class="inp mt-1" autocomplete="username" required
                       value="{{ old('_form') === 'profil' ? old('username', $me->username) : $me->username }}">
            </div>
            @if (old('_form') === 'profil')
                @error('name')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
                @error('username')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
            @endif
            <button class="btn btn-p w-full"><i class="bi bi-check2"></i> Simpan profil</button>
        </form>
    </div>

    <div class="card au">
        <h2 class="font-semibold mb-1">Ganti kata sandi</h2>
        <p class="mut mb-4">Minimal 8 karakter. Gunakan sandi yang tidak dipakai di layanan lain.</p>
        <form method="POST" action="{{ route('pengaturan.sandi') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="sandi">
            <div>
                <label class="mut" for="pc">Kata sandi saat ini</label>
                <input id="pc" name="current_password" type="password" class="inp mt-1" autocomplete="current-password" required>
            </div>
            <div>
                <label class="mut" for="pp">Kata sandi baru</label>
                <input id="pp" name="password" type="password" class="inp mt-1" autocomplete="new-password" required>
            </div>
            <div>
                <label class="mut" for="pc2">Ulangi kata sandi baru</label>
                <input id="pc2" name="password_confirmation" type="password" class="inp mt-1" autocomplete="new-password" required>
            </div>
            @if (old('_form') === 'sandi')
                @error('current_password')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
                @error('password')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
            @endif
            <button class="btn btn-p w-full"><i class="bi bi-shield-lock"></i> Perbarui kata sandi</button>
        </form>
    </div>

    <div class="card au lg:col-span-2">
        <h2 class="font-semibold mb-1">Pertanyaan rahasia</h2>
        <p class="mut mb-4">Dipakai untuk memulihkan kata sandi lewat menu <b>Lupa kata sandi</b>. Jawaban tidak membedakan huruf besar/kecil.</p>
        @if (blank($me->security_question))
            <p class="mb-3 text-xs font-semibold text-amber-600"><i class="bi bi-exclamation-triangle"></i> Belum diatur — pemulihan sandi belum bisa dipakai untuk akun ini.</p>
        @endif
        <form method="POST" action="{{ route('pengaturan.keamanan') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="keamanan">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mut" for="sq">Pertanyaan</label>
                    <input id="sq" name="security_question" class="inp mt-1" maxlength="150" required
                           placeholder="mis. Nama panggilan ibu kandung?"
                           value="{{ old('_form') === 'keamanan' ? old('security_question', $me->security_question) : $me->security_question }}">
                </div>
                <div>
                    <label class="mut" for="sa">Jawaban baru</label>
                    <input id="sa" name="security_answer" type="password" class="inp mt-1" autocomplete="off" maxlength="100" required
                           placeholder="Ketik ulang jawaban untuk mengganti">
                </div>
            </div>
            @if (old('_form') === 'keamanan')
                @error('security_question')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
                @error('security_answer')<p class="text-rose-500 text-xs">{{ $message }}</p>@enderror
            @endif
            <button class="btn btn-p"><i class="bi bi-shield-check"></i> Simpan pertanyaan rahasia</button>
        </form>
    </div>

    <div class="card au lg:col-span-2">
        <div class="flex justify-between items-center gap-3 mb-1">
            <h2 class="font-semibold">Kelola pengguna</h2>
            <button type="button" class="btn btn-o px-3.5" onclick="newUser()"><i class="bi bi-person-plus"></i> Tambah</button>
        </div>
        <p class="mut mb-2">Suami dan istri berbagi data belanja yang sama.</p>
        <div>
            @foreach ($users as $u)
                <div class="rowx">
                    <x-avatar :name="$u->name" />
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold truncate">
                            {{ $u->name }}
                            @if ($u->is($me))<span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[9.5px]">Anda</span>@endif
                        </div>
                        <div class="mut">{{ '@'.$u->username }} · {{ $u->transactions_count }} transaksi</div>
                        @if (blank($u->security_question))
                            <div class="text-[11px] font-semibold text-amber-600"><i class="bi bi-shield-exclamation"></i> belum ada pertanyaan rahasia</div>
                        @endif
                    </div>
                    <button type="button" class="ibtn" title="Edit" onclick="editUser(this)"
                            data-url="{{ route('pengaturan.pengguna.update', $u) }}" data-nm="{{ $u->name }}" data-un="{{ $u->username }}"><i class="bi bi-pencil"></i></button>
                    <button type="button" class="ibtn" title="Atur ulang sandi" onclick="resetUser(this)"
                            data-url="{{ route('pengaturan.pengguna.sandi', $u) }}" data-nm="{{ $u->name }}"><i class="bi bi-key"></i></button>
                    @unless ($u->is($me))
                        <form method="POST" action="{{ route('pengaturan.pengguna.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="ibtn hover:bg-rose-100 hover:text-rose-600" title="Hapus" @disabled($u->transactions_count > 0)><i class="bi bi-trash3"></i></button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('modals')
{{-- Tambah / edit pengguna --}}
<div id="mu" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mu')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold" id="mut">Tambah Pengguna</h2>
            <button type="button" class="ibtn" onclick="closeM('#mu')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" action="{{ old('_url', route('pengaturan.pengguna.store')) }}" id="fu" class="space-y-3">
            @csrf
            <input type="hidden" name="_method" id="fum" value="{{ old('_method', 'POST') }}">
            <input type="hidden" name="_url" id="fuu" value="{{ old('_url', route('pengaturan.pengguna.store')) }}">
            <input type="hidden" name="_form" value="pengguna">
            <div><label class="mut">Nama</label><input id="fun" name="name" class="inp mt-1" value="{{ old('name') }}" required autocomplete="off"></div>
            <div><label class="mut">Nama pengguna</label><input id="fuc" name="username" class="inp mt-1" value="{{ old('username') }}" required autocomplete="off"></div>
            <div id="fupw" class="space-y-3">
                <div><label class="mut">Kata sandi</label><input id="fup" name="password" type="password" class="inp mt-1" autocomplete="new-password"></div>
                <div><label class="mut">Ulangi kata sandi</label><input id="fupc" name="password_confirmation" type="password" class="inp mt-1" autocomplete="new-password"></div>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" class="btn btn-o flex-1" onclick="closeM('#mu')">Batal</button>
                <button class="btn btn-p flex-1">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Atur ulang sandi pengguna --}}
<div id="mr" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mr')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-1">
            <h2 class="text-lg font-bold">Atur Ulang Sandi</h2>
            <button type="button" class="ibtn" onclick="closeM('#mr')"><i class="bi bi-x-lg"></i></button>
        </div>
        <p class="mut mb-4">Sandi baru untuk <b id="mrn">pengguna</b>.</p>
        <form method="POST" action="{{ old('_url', '#') }}" id="fr" class="space-y-3">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_url" id="fru" value="{{ old('_url', '#') }}">
            <input type="hidden" name="_form" value="sandi-pengguna">
            <div><label class="mut">Kata sandi baru</label><input id="frp" name="password" type="password" class="inp mt-1" autocomplete="new-password" required></div>
            <div><label class="mut">Ulangi kata sandi baru</label><input id="frpc" name="password_confirmation" type="password" class="inp mt-1" autocomplete="new-password" required></div>
            <div class="flex gap-2 pt-2">
                <button type="button" class="btn btn-o flex-1" onclick="closeM('#mr')">Batal</button>
                <button class="btn btn-p flex-1">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const userStoreUrl = @json(route('pengaturan.pengguna.store'));
const g = (id) => document.getElementById(id);

function setUserForm(url, method, title) {
    g('fu').action = url; g('fuu').value = url; g('fum').value = method; g('mut').textContent = title;
    const editing = method === 'PUT';
    g('fupw').classList.toggle('hidden', editing);
    g('fup').required = !editing;
    g('fupc').required = !editing;
}
function newUser() {
    setUserForm(userStoreUrl, 'POST', 'Tambah Pengguna');
    g('fun').value = ''; g('fuc').value = ''; g('fup').value = ''; g('fupc').value = '';
    openM('#mu');
}
function editUser(b) {
    setUserForm(b.dataset.url, 'PUT', 'Edit Pengguna');
    g('fun').value = b.dataset.nm; g('fuc').value = b.dataset.un;
    openM('#mu');
}
function resetUser(b) {
    g('fr').action = b.dataset.url; g('fru').value = b.dataset.url; g('mrn').textContent = b.dataset.nm;
    g('frp').value = ''; g('frpc').value = '';
    openM('#mr');
}
document.addEventListener('DOMContentLoaded', () => {
    @if (old('_form') === 'pengguna')
        g('fu').action = @json(old('_url', userStoreUrl));
        g('fuu').value = @json(old('_url', userStoreUrl));
        g('fum').value = @json(old('_method', 'POST'));
        g('mut').textContent = @json(old('_method') === 'PUT' ? 'Edit Pengguna' : 'Tambah Pengguna');
        g('fun').value = @json(old('name', ''));
        g('fuc').value = @json(old('username', ''));
        openM('#mu');
    @elseif (old('_form') === 'sandi-pengguna')
        g('fr').action = @json(old('_url', '#'));
        g('fru').value = @json(old('_url', '#'));
        openM('#mr');
    @endif
});
</script>
@endpush
