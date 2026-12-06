@extends('layouts.app')
@section('title', $tx ? 'Edit Belanja' : 'Mulai Belanja')
@section('content')
@php $units = ['pcs', 'botol', 'pack', 'kg', 'liter', 'sachet', 'dus']; @endphp
<form id="fx" method="POST" action="{{ $tx ? route('riwayat.update', $tx) : route('belanja.store') }}">
    @csrf
    @if ($tx) @method('PUT') @endif

    {{-- Tampilan 1: pilih barang --}}
    <div id="v-shop">
        <div class="au flex justify-between items-start mb-4 gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ $tx ? 'Edit Belanja' : 'Mulai Belanja' }}</h1>
                <p class="mut text-sm mt-0.5">{{ $tx ? 'Mengubah transaksi '.\App\Support\Fmt::date($tx->shopped_on) : 'Centang barang yang dibeli, lalu isi jumlah & harga' }}</p>
            </div>
            <button type="button" class="btn btn-o shrink-0 px-3.5" onclick="openM('#mq')"><i class="bi bi-plus-lg"></i> Barang</button>
        </div>
        <div class="au grid grid-cols-5 gap-2 mb-1">
            <div class="relative col-span-3">
                <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="sq" class="inp pl-10" placeholder="Cari barang…" oninput="filt()" autocomplete="off">
            </div>
            <select id="sc" class="inp col-span-2" onchange="filt()">
                <option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div id="shop-list">
            @foreach ($categories as $c)
                <div data-grp="{{ $c->id }}">
                    <div class="cat-h">{{ $c->name }}</div>
                    <div data-list>
                        @foreach ($items[$c->id] ?? [] as $item)
                            @include('shop._row', ['item' => $item, 'line' => $lines->get($item->id), 'lastPrice' => $lastPrice->get($item->id)])
                        @endforeach
                    </div>
                </div>
            @endforeach
            <div id="none" class="hidden text-center text-slate-400 py-14"><i class="bi bi-search text-4xl"></i><div class="mt-2 text-sm">Barang tidak ditemukan</div></div>
        </div>
        <div class="h-24"></div>
    </div>

    {{-- Tampilan 2: review (tanggal & pencatat ikut terkirim walau panel tersembunyi) --}}
    <div id="v-rev" class="hidden">
        <div class="au mb-4"><h1 class="text-2xl font-bold tracking-tight">Review Belanja</h1><p class="mut text-sm mt-0.5">Periksa kembali sebelum disimpan</p></div>
        <div class="card au mb-4 grid grid-cols-2 gap-3">
            <div>
                <label class="mut">Tanggal belanja</label>
                <input type="date" name="shopped_on" class="inp mt-1" required value="{{ old('shopped_on', $tx ? $tx->shopped_on->toDateString() : now()->toDateString()) }}">
            </div>
            <div>
                <label class="mut">Pencatat</label>
                <select name="user_id" class="inp mt-1">
                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected(old('user_id', $tx?->user_id ?? auth()->id()) == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="card au mb-4">
            <div id="rev-lines"></div>
            <div class="flex justify-between items-center pt-4 mt-1 border-t-2 border-dashed border-slate-200">
                <span class="font-semibold text-slate-500">Total</span><b class="text-2xl text-emerald-700 tabular-nums" id="rev-total">Rp 0</b>
            </div>
        </div>
        <div class="au flex gap-2">
            <button type="button" class="btn btn-o flex-1" onclick="setView(false)"><i class="bi bi-arrow-left"></i> Kembali Edit</button>
            <button type="button" class="btn btn-p flex-1 js-save" onclick="submitForm()">Simpan Transaksi</button>
        </div>
    </div>
</form>
@endsection

@push('modals')
<div id="tb" class="fixed z-40 inset-x-3 bottom-[5.6rem] lg:left-[17rem] lg:right-8 lg:bottom-6 lg:max-w-3xl rounded-3xl bg-[#0a1120]/80 backdrop-blur-2xl ring-1 ring-white/15 text-white p-3 pl-5 flex items-center justify-between gap-2 shadow-2xl shadow-slate-900/30 transition-all duration-500">
    <div class="min-w-0"><div class="text-[10.5px] text-slate-400" id="x_c">0 barang dipilih</div><div class="font-bold text-lg tabular-nums truncate" id="x_t">Rp 0</div></div>
    <div class="flex gap-2 shrink-0">
        <button type="button" class="btn bg-white/10 hover:bg-white/20 px-3.5 sm:px-4" onclick="showRev()">Review<span class="hidden sm:inline">&nbsp;Belanja</span></button>
        <button type="button" class="btn js-save bg-emerald-500 hover:bg-emerald-400 px-3.5 sm:px-4" onclick="submitForm()">Simpan<span class="hidden sm:inline">&nbsp;Transaksi</span></button>
    </div>
</div>

{{-- Tambah barang baru tanpa meninggalkan halaman --}}
<div id="mq" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mq')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-4"><h2 class="text-lg font-bold">Tambah Barang Baru</h2><button type="button" class="ibtn" onclick="closeM('#mq')"><i class="bi bi-x-lg"></i></button></div>
        <form id="fq" class="space-y-3" onsubmit="quickAdd();return false">
            <div><label class="mut">Nama barang</label><input name="name" class="inp mt-1" placeholder="Contoh: Garam dapur" required></div>
            <div><label class="mut">Kategori</label>
                <select name="category_id" class="inp mt-1">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="mut">Kebutuhan default</label><input name="default_qty" type="number" min="0" step="any" inputmode="decimal" class="inp mt-1" placeholder="0 = belum ada"></div>
                <div><label class="mut">Satuan</label><select name="unit" class="inp mt-1">@foreach ($units as $u)<option>{{ $u }}</option>@endforeach</select></div>
            </div>
            <div class="flex gap-2 pt-2"><button type="button" class="btn btn-o flex-1" onclick="closeM('#mq')">Batal</button><button class="btn btn-p flex-1">Simpan &amp; Pilih</button></div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const g = (id) => document.getElementById(id);
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');
const qfmt = (n) => (+n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
const rows = () => [...document.querySelectorAll('[data-row]')];
const picked = () => rows().filter((r) => r.classList.contains('on'));
const num = (r, c) => parseFloat(r.querySelector(c).value) || 0;
const quickUrl = @json(route('belanja.item'));

function sub(r) { r.querySelector('.st').textContent = rp(num(r, '.iq') * num(r, '.ip')); }
function recalc() {
    let t = 0; const s = picked();
    s.forEach((r) => (t += num(r, '.iq') * num(r, '.ip')));
    countTo(g('x_t'), t);
    g('x_c').textContent = s.length + ' barang dipilih';
}
function tog(cb) {
    const r = cb.closest('[data-row]'), q = r.querySelector('.iq'), p = r.querySelector('.ip');
    if (cb.checked) {
        r.classList.add('on'); q.disabled = false; p.disabled = false;
        if (!q.value) q.value = r.dataset.def;
        if (!p.value) p.value = r.dataset.last;
        sub(r);
    } else {
        r.classList.remove('on'); q.disabled = true; p.disabled = true;
        r.querySelector('.st').textContent = '';
    }
    recalc();
}
function upd(inp) { sub(inp.closest('[data-row]')); recalc(); }

function filt() {
    const q = g('sq').value.toLowerCase(), c = g('sc').value; let total = 0;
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

function setView(rev) {
    g('v-shop').classList.toggle('hidden', rev);
    g('v-rev').classList.toggle('hidden', !rev);
    const tb = g('tb');
    tb.classList.toggle('translate-y-[220%]', rev);
    tb.classList.toggle('opacity-0', rev);
    tb.classList.toggle('pointer-events-none', rev);
    g(rev ? 'v-rev' : 'v-shop').querySelectorAll('.au').forEach((e, i) => {
        e.style.animation = 'none'; void e.offsetWidth; e.style.animation = ''; e.style.animationDelay = i * 50 + 'ms';
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function showRev() {
    const s = picked();
    if (!s.length) return toast('Pilih minimal satu barang', true);
    let html = '', total = 0;
    s.forEach((r) => {
        const q = num(r, '.iq'), p = num(r, '.ip'), line = q * p; total += line;
        html += '<div class="rowx"><div class="flex-1 min-w-0"><div class="font-semibold truncate">' + esc(r.dataset.title) + '</div>'
            + '<div class="mut">' + qfmt(q) + ' ' + esc(r.dataset.unit) + ' × ' + rp(p) + '</div></div><b class="tabular-nums">' + rp(line) + '</b></div>';
    });
    g('rev-lines').innerHTML = html;
    g('rev-total').textContent = rp(total);
    setView(true);
}
const isEdit = @json((bool) $tx);
const riwayatUrl = @json(route('riwayat'));

function payload() {
    const s = picked();
    return {
        shopped_on: g('fx').querySelector('[name=shopped_on]').value,
        user_id: +g('fx').querySelector('[name=user_id]').value,
        lines: s.map((r) => ({ item_id: +r.dataset.id, qty: num(r, '.iq'), price: num(r, '.ip') })),
    };
}

async function simpanOffline(entry, jaringan = false) {
    if (!window.bkQueue) return toast('Penyimpanan offline tidak tersedia di perangkat ini', true);
    await window.bkQueue(entry);
    toast(jaringan ? 'Jaringan terputus — belanja disimpan di perangkat' : 'Offline — belanja disimpan di perangkat');
    setTimeout(() => {
        rows().forEach((r) => {
            const cb = r.querySelector('input[type=checkbox]');
            if (cb.checked) { cb.checked = false; tog(cb); }
        });
        setView(false);
        recalc();
    }, 700);
}

let mengirim = false;

async function submitForm() {
    if (mengirim) return; // cegah ketukan ganda membuat dua entri antrean
    mengirim = true;

    try {
        const s = picked();
        if (!s.length) return toast('Pilih minimal satu barang', true);
        s.forEach((r) => { const p = r.querySelector('.ip'); if (!p.value) p.value = '0'; });
        const entry = payload();

        if (!navigator.onLine) {
            if (isEdit) return toast('Mengubah transaksi butuh koneksi', true);
            return simpanOffline(entry);
        }

        const tombol = [...document.querySelectorAll('.js-save')];
        tombol.forEach((b) => (b.disabled = true));

        try {
            const res = await fetch(g('fx').action, {
                method: 'POST',
                body: new FormData(g('fx')),
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            const j = await res.json().catch(() => ({}));
            if (res.ok && j.ok) {
                toast(j.message || 'Transaksi tersimpan');
                const tujuan = j.redirect || riwayatUrl;
                setTimeout(() => (location.href = tujuan), 900);
                return;
            }
            toast(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Gagal menyimpan'), true);
        } catch (e) {
            if (!isEdit) return simpanOffline(entry, true);
            toast('Koneksi terputus, coba lagi', true);
        }

        tombol.forEach((b) => (b.disabled = false));
    } finally {
        mengirim = false;
    }
}

async function quickAdd() {
    const res = await fetch(quickUrl, {
        method: 'POST', body: new FormData(g('fq')),
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
    });
    const j = await res.json();
    if (!res.ok) return toast(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Gagal menambah barang'), true);
    const list = document.querySelector('[data-grp="' + j.category_id + '"] [data-list]');
    list.insertAdjacentHTML('afterbegin', j.html);
    const row = list.querySelector('[data-id="' + j.id + '"]'), cb = row.querySelector('input[type=checkbox]');
    cb.checked = true; tog(cb);
    g('fq').reset(); closeM('#mq'); toast('Barang ditambahkan & dipilih');
    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.addEventListener('DOMContentLoaded', () => {
    recalc();
    @if ($errors->any() && old('lines')) showRev(); @endif
});
</script>
@endpush
