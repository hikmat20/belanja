@props(['full' => false])
<div class="inline-flex p-1 gap-0.5 rounded-2xl bg-white/50 dark:bg-white/8 ring-1 ring-white/70 dark:ring-white/10 backdrop-blur-xl {{ $full ? 'w-full' : '' }}" role="group" aria-label="Tema">
    @foreach ([['light', 'bi-sun', 'Terang'], ['dark', 'bi-moon-stars', 'Gelap'], ['system', 'bi-circle-half', 'Sistem']] as [$key, $icon, $label])
        <button type="button" title="{{ $label }}" data-theme="{{ $key }}" onclick="setTheme('{{ $key }}')"
                class="seg-b {{ $full ? 'flex-1 gap-1.5 text-xs h-9' : 'w-9 h-8 text-sm' }}">
            <i class="bi {{ $icon }}"></i>@if ($full){{ $label }}@endif
        </button>
    @endforeach
</div>
