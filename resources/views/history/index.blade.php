@extends('layouts.app')
@section('title', 'Riwayat')
@section('content')
<div class="au mb-4"><h1 class="text-2xl font-bold tracking-tight">Riwayat Belanja</h1></div>

<form method="GET" class="card au mb-4 grid gap-2 sm:grid-cols-3">
    <div class="relative">
        <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input name="q" value="{{ $q }}" class="inp pl-10" placeholder="Cari transaksi / barang…" autocomplete="off"
               oninput="clearTimeout(window._t);window._t=setTimeout(()=>this.form.submit(),500)"
               @if ($q !== '') autofocus onfocus="this.setSelectionRange(this.value.length,this.value.length)" @endif>
    </div>
    <select name="bulan" class="inp" onchange="this.form.submit()">
        <option value="">Semua bulan</option>
        @foreach ($months as $m)<option value="{{ $m }}" @selected($month === $m)>{{ \Carbon\Carbon::parse($m.'-01')->translatedFormat('F Y') }}</option>@endforeach
    </select>
    <input type="date" name="tanggal" value="{{ $date }}" class="inp" onchange="this.form.submit()">
</form>
@if ($q !== '' || $month || $date)
    <div class="au mb-3 -mt-1"><a href="{{ route('riwayat') }}" class="text-sm font-semibold text-emerald-700"><i class="bi bi-x-circle"></i> Reset filter</a></div>
@endif

@forelse ($transactions as $t)
    <div class="card au p-3.5 mb-3 flex items-center gap-3 cursor-pointer transition duration-200 hover:-translate-y-0.5 hover:shadow-md active:scale-[.98]" onclick="detail({{ $t->id }})">
        <x-avatar :name="$t->user->name" />
        <div class="flex-1 min-w-0"><div class="font-semibold">{{ \App\Support\Fmt::date($t->shopped_on) }}</div><div class="mut">{{ $t->items->count() }} barang · {{ $t->user->name }}</div></div>
        <div class="text-right">
            <b class="tabular-nums block">@rp($t->total)</b>
            <div class="flex gap-1.5 justify-end mt-1">
                <a href="{{ route('riwayat.edit', $t) }}" class="ibtn w-8 h-8" title="Edit" onclick="event.stopPropagation()"><i class="bi bi-pencil"></i></a>
                <button type="button" class="ibtn w-8 h-8 hover:bg-rose-100 hover:text-rose-600" title="Hapus" onclick="event.stopPropagation();askDel({{ $t->id }})"><i class="bi bi-trash3"></i></button>
            </div>
        </div>
    </div>

    <template id="td-{{ $t->id }}">
        <div class="flex justify-between items-center mb-2 p-4 rounded-2xl bg-emerald-50">
            <div><div class="font-semibold">{{ \App\Support\Fmt::date($t->shopped_on) }}</div><div class="mut">Dicatat oleh {{ $t->user->name }}</div></div>
            <b class="text-xl text-emerald-700 tabular-nums">@rp($t->total)</b>
        </div>
        @foreach ($t->items as $l)
            <div class="rowx">
                <div class="flex-1 min-w-0"><div class="font-semibold truncate">{{ $l->name }}</div><div class="mut">@qty($l->qty) {{ $l->unit }} × @rp($l->price)</div></div>
                <b class="tabular-nums">@rp($l->subtotal)</b>
            </div>
        @endforeach
    </template>
@empty
    <div class="text-center text-slate-400 py-14 au"><i class="bi bi-inbox text-4xl"></i><div class="mt-2 text-sm">Belum ada transaksi</div></div>
@endforelse

{{ $transactions->links() }}
@endsection

@push('modals')
<div id="mx" class="m fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#mx')">
    <div class="pn modal-p">
        <div class="flex justify-between items-center mb-3"><h2 class="text-lg font-bold">Detail Transaksi</h2><button type="button" class="ibtn" onclick="closeM('#mx')"><i class="bi bi-x-lg"></i></button></div>
        <div id="mxb"></div>
        <div class="flex gap-2 mt-4">
            <a id="mx-edit" href="#" class="btn btn-o flex-1"><i class="bi bi-pencil"></i> Edit</a>
            <button type="button" id="mx-del" class="btn btn-d flex-1"><i class="bi bi-trash3"></i> Hapus</button>
        </div>
    </div>
</div>

<div id="md" class="m fixed inset-0 z-[60] flex items-end sm:items-center justify-center bg-black/30 backdrop-blur-md" onclick="if(event.target==this)closeM('#md')">
    <div class="pn modal-p sm:max-w-sm text-center">
        <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 grid place-items-center text-2xl mx-auto mb-3"><i class="bi bi-trash3"></i></div>
        <h2 class="text-lg font-bold">Hapus transaksi ini?</h2>
        <p class="mut mt-1 mb-5 text-sm">Transaksi yang dihapus tidak bisa dikembalikan.</p>
        <form id="fdel" method="POST" class="flex gap-2">@csrf @method('DELETE')
            <button type="button" class="btn btn-o flex-1" onclick="closeM('#md')">Batal</button>
            <button class="btn btn-d flex-1">Ya, Hapus</button>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const editUrl = @json(route('riwayat.edit', '__ID__')), delUrl = @json(route('riwayat.destroy', '__ID__'));
function detail(id) {
    document.getElementById('mxb').innerHTML = document.getElementById('td-' + id).innerHTML;
    document.getElementById('mx-edit').href = editUrl.replace('__ID__', id);
    document.getElementById('mx-del').onclick = () => askDel(id);
    openM('#mx');
}
function askDel(id) {
    document.getElementById('fdel').action = delUrl.replace('__ID__', id);
    closeM('#mx'); openM('#md');
}
</script>
@endpush
