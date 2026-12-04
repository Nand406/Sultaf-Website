@props(['subtitle' => null, 'subtitleClass' => 'text-sultaf-muted'])

<div class="text-center pb-4 border-b border-dashed border-sultaf-border">
    <img src="{{ asset('assets/sultaf_logo.jpg') }}"
         alt="Logo Sultaf Restaurant"
         class="w-16 h-16 rounded-full object-cover mx-auto mb-2.5 border border-sultaf-border/70 shadow-xs">
    <h2 class="font-serif text-lg font-bold text-sultaf-ink tracking-wide">Sultaf Restaurant</h2>
    <p class="text-[11px] text-sultaf-muted leading-relaxed max-w-xs mx-auto mt-1">
        Jl. Harjosudiro No.129, Sanggrahan, Condongcatur, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta
    </p>
    <p class="text-xs font-medium text-sultaf-ink mt-1">No. Telp 08131699146</p>
    @if ($subtitle)
        <p class="text-[11px] font-bold uppercase tracking-widest mt-2 {{ $subtitleClass }}">
            {{ $subtitle }}
        </p>
    @endif
</div>
