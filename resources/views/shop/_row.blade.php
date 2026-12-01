@php
    $on = (bool) $line;
    $qv = $line->qty ?? ($item->default_qty ?: 1);
    $pv = $line->price ?? ($lastPrice ?? '');
@endphp
<div class="it card p-3 mb-2.5 transition-all duration-300 {{ $on ? 'on' : '' }}" data-row data-id="{{ $item->id }}"
     data-name="{{ mb_strtolower($item->name) }}" data-title="{{ $item->name }}" data-unit="{{ $item->unit }}"
     data-def="{{ \App\Support\Fmt::num($item->default_qty ?: 1) }}" data-last="{{ $lastPrice !== null ? \App\Support\Fmt::num($lastPrice) : '' }}">
    <label class="flex items-center gap-3 cursor-pointer">
        <input type="checkbox" class="w-6 h-6 accent-emerald-600 shrink-0" @checked($on) onchange="tog(this)">
        <div class="flex-1 min-w-0">
            <div class="font-semibold truncate">{{ $item->name }}</div>
            <div class="mut">Kebutuhan: {{ $item->default_qty ? \App\Support\Fmt::qty($item->default_qty) : '–' }} {{ $item->unit }}</div>
        </div>
        <span class="st font-bold text-emerald-700 tabular-nums text-sm">@if ($on)@rp((float) $qv * (float) $pv)@endif</span>
    </label>
    <div class="x"><div>
        <div class="grid grid-cols-5 gap-2 pt-3">
            <div class="col-span-2">
                <label class="mut">Jumlah ({{ $item->unit }})</label>
                <input class="inp iq mt-1" type="number" min="0.01" step="any" inputmode="decimal" name="lines[{{ $item->id }}][qty]"
                       value="{{ $on ? \App\Support\Fmt::num($qv) : '' }}" oninput="upd(this)" @disabled(! $on)>
            </div>
            <div class="col-span-3">
                <label class="mut">Harga satuan (Rp)</label>
                <input class="inp ip mt-1" type="number" min="0" step="any" inputmode="numeric" placeholder="0" name="lines[{{ $item->id }}][price]"
                       value="{{ $on && $pv !== '' ? \App\Support\Fmt::num($pv) : '' }}" oninput="upd(this)" @disabled(! $on)>
            </div>
        </div>
    </div></div>
</div>
