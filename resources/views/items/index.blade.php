@extends('layouts.app')
@section('title', 'Daftar Barang')
@section('content')
<div class="au flex justify-between items-center mb-4 gap-3">
    <h1 class="text-2xl font-bold tracking-tight">Daftar Barang</h1>
    <div class="flex gap-2">
        <button type="button" class="btn btn-o px-3.5" onclick="openM('#mk')"><i class="bi bi-tags"></i> Kategori</button>
        <button type="button" class="btn btn-p" onclick="newItem()"><i class="bi bi-plus-lg"></i> Tambah</button>
    </div>
</div>

<div class="au grid grid-cols-5 gap-2">
    <div class="relative col-span-3">
        <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input id="iq" class="inp pl-10" placeholder="Cari barang…" oninput="filt()">
    </div>
    <select id="ic" class="inp col-span-2" onchange="filt()">
        <option value="">Semua</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
    </select>
</div>

<div id="list">
    @foreach ($categories as $c)
        @php $its = $items[$c->id] ?? collect(); @endphp
        @if ($its->isNotEmpty())
            <div data-grp="{{ $c->id }}" class="au">
                <div class="cat-h">{{ $c->name }}</div>
                <div class="card py-1">
                    @foreach ($its as $i)
                        <div data-row data-name="{{ mb_strtolower($i->name) }}" class="rowx {{ $i->is_active ? '' : 'opacity-50' }}">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold truncate">{{ $i->name }}
                                    @unless ($i->is_active)<span class="ml-1 px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-[9.5px]">Nonaktif</span>@endunless
                                </div>
                                <div class="mut">Default: {{ $i->default_qty ? \App\Support\Fmt::qty($i->default_qty) : 'belum ditentukan' }} {{ $i->unit }}</div>
                            </div>
                            <button type="button" class="ibtn" title="Edit" onclick="editItem(this)"
                                    data-url="{{ route('items.update', $i) }}" data-nm="{{ $i->name }}" data-cat="{{ $i->category_id }}"
                                    data-qty="{{ $i->default_qty ? \App\Support\Fmt::qty($i->default_qty) : '' }}" data-unit="{{ $i->unit }}" data-active="{{ $i->is_active ? 1 : 0 }}"><i class="bi bi-pencil"></i></button>
                            <form method="POST" action="{{ route('items.toggle', $i) }}">@csrf @method('PATCH')
                                <button class="ibtn" title="{{ $i->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi bi-{{ $i->is_active ? 'eye-slash' : 'eye' }}"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
    <div id="none" class="hidden text-center text-slate-400 py-14"><i class="bi bi-search text-4xl"></i><div class="mt-2 text-sm">Barang tidak ditemukan</div></div>
</div>
@endsection

@push('modals')
@php $units = ['pcs', 'botol', 'pack', 'kg', 'liter', 'sachet', 'dus']; @endphp
{{-- Form tambah / edit barang --}}
<div id="mi" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mi')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-4"><h2 class="text-lg font-bold" id="mit">Tambah Barang</h2><button type="button" class="ibtn" onclick="closeM('#mi')"><i class="bi bi-x-lg"></i></button></div>
        <form method="POST" action="{{ old('_url', route('items.store')) }}" id="fi" class="space-y-3">
            @csrf
            <input type="hidden" name="_method" id="fmeth" value="{{ old('_method', 'POST') }}">
            <input type="hidden" name="_url" id="furl" value="{{ old('_url', route('items.store')) }}">
            <input type="hidden" name="_form" value="item">
            <div><label class="mut">Nama barang</label><input id="fn" name="name" value="{{ old('name') }}" class="inp mt-1" placeholder="Contoh: Garam dapur" required></div>
            <div>
                <div class="flex justify-between items-center"><label class="mut">Kategori</label><a class="text-xs font-semibold text-emerald-700 cursor-pointer" onclick="closeM('#mi');openM('#mk')">+ Kelola kategori</a></div>
                <select id="fc" name="category_id" class="inp mt-1">
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="mut">Kebutuhan default</label><input id="fq" name="default_qty" value="{{ old('default_qty') }}" type="number" min="0" step="any" inputmode="decimal" class="inp mt-1" placeholder="0 = belum ada"></div>
                <div><label class="mut">Satuan</label>
                    <select id="fu" name="unit" class="inp mt-1">@foreach ($units as $u)<option @selected(old('unit', 'pcs') == $u)>{{ $u }}</option>@endforeach</select>
                </div>
            </div>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center justify-between py-2 cursor-pointer">
                <span class="font-medium">Barang aktif</span>
                <input id="fa" type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', 1))>
                <span class="w-12 h-7 rounded-full bg-slate-200 peer-checked:bg-emerald-600 relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-6 after:h-6 after:bg-white after:rounded-full after:shadow after:transition peer-checked:after:translate-x-5"></span>
            </label>
            <div class="flex gap-2 pt-2"><button type="button" class="btn btn-o flex-1" onclick="closeM('#mi')">Batal</button><button class="btn btn-p flex-1">Simpan</button></div>
        </form>
    </div>
</div>

{{-- Kelola kategori --}}
<div id="mk" class="m fixed inset-0 z-[55] flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mk')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-1"><h2 class="text-lg font-bold">Kelola Kategori</h2><button type="button" class="ibtn" onclick="closeM('#mk')"><i class="bi bi-x-lg"></i></button></div>
        <p class="mut mb-3">Ubah nama langsung di kolom, lalu tekan Enter atau pindah kolom.</p>
        <div class="space-y-2 mb-4">
            @foreach ($categories as $c)
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('categories.update', $c) }}" class="flex-1 min-w-0">@csrf @method('PUT')
                        <input type="hidden" name="_form" value="cat">
                        <input name="name" value="{{ $c->name }}" class="inp" onchange="this.form.submit()" aria-label="Nama kategori">
                    </form>
                    <span class="mut w-16 text-center shrink-0">{{ $c->items_count }} barang</span>
                    <form method="POST" action="{{ route('categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')
                        <button class="ibtn shrink-0" title="Hapus" @disabled($c->items_count > 0)><i class="bi bi-trash3"></i></button>
                    </form>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('categories.store') }}" class="flex gap-2">@csrf
            <input type="hidden" name="_form" value="cat">
            <input name="name" class="inp" placeholder="Nama kategori baru" required>
            <button class="btn btn-p shrink-0"><i class="bi bi-plus-lg"></i> Tambah</button>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const storeUrl = @json(route('items.store'));
const g = (id) => document.getElementById(id);

function setForm(url, method, title) {
    g('fi').action = url; g('furl').value = url; g('fmeth').value = method; g('mit').textContent = title;
}
function newItem() {
    setForm(storeUrl, 'POST', 'Tambah Barang');
    g('fn').value = ''; g('fq').value = ''; g('fu').value = 'pcs'; g('fa').checked = true;
    openM('#mi');
}
function editItem(b) {
    setForm(b.dataset.url, 'PUT', 'Edit Barang');
    g('fn').value = b.dataset.nm; g('fc').value = b.dataset.cat; g('fq').value = b.dataset.qty.replace(',', '.');
    g('fu').value = b.dataset.unit; g('fa').checked = b.dataset.active === '1';
    openM('#mi');
}
function filt() {
    const q = g('iq').value.toLowerCase(), c = g('ic').value; let total = 0;
    document.querySelectorAll('[data-grp]').forEach((grp) => {
        let n = 0;
        grp.querySelectorAll('[data-row]').forEach((r) => {
            const ok = r.dataset.name.includes(q) && (!c || grp.dataset.grp === c);
            r.classList.toggle('hidden', !ok); n += ok;
        });
        grp.classList.toggle('hidden', !n); total += n;
    });
    g('none').classList.toggle('hidden', total > 0);
}
document.addEventListener('DOMContentLoaded', () => {
    @if (session('open_cat') || old('_form') === 'cat') openM('#mk'); @endif
    @if ($errors->any() && old('_form') === 'item')
        g('mit').textContent = g('fmeth').value === 'PUT' ? 'Edit Barang' : 'Tambah Barang';
        openM('#mi');
    @endif
});
</script>
@endpush
