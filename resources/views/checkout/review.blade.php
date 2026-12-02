<x-layouts.app title="{{ __('Review Order') }} - Sultaf">

    <div class="px-5 lg:px-0 pt-6 pb-6">

        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <a href="{{ route('menu.index') }}" class="text-sultaf-ink hover:text-sultaf-maroon">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                </a>
                <h1 class="font-serif text-2xl font-bold text-sultaf-maroon">{{ __('Checkout') }}</h1>
            </div>
            @include('components.lang-switch')
        </div>

        <x-checkout-steps :current="1" />

        @if (session('error'))
            <div class="mb-4 text-sm text-sultaf-danger bg-sultaf-danger-soft rounded-xl px-4 py-3">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="mb-4 text-sm text-sultaf-success bg-sultaf-success-soft rounded-xl px-4 py-3">✓ {{ session('success') }}</div>
        @endif

        <div class="flex flex-col lg:flex-row gap-8 items-start">

            <div class="flex-1 min-w-0">
                <h2 class="font-serif text-xl font-bold text-sultaf-maroon mb-4">{{ __('Review your order') }}</h2>

                <div class="bg-white rounded-2xl border border-sultaf-border/70 divide-y divide-sultaf-border overflow-hidden">
                    @forelse ($items as $item)
                        <div class="flex items-center gap-4 p-4">
                            <div class="w-16 h-16 rounded-xl bg-sultaf-cream-dark overflow-hidden shrink-0">
                                @if ($item['menu']->foto_menu)
                                    <img src="{{ asset($item['menu']->foto_menu) }}" class="w-full h-full object-cover">
                                @endif
                            </div>
                            <div class="flex-1">
                                <p class="font-semibold text-sultaf-ink">{{ __($item['menu']->nama_menu) }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    {{-- Form Kurang (-) --}}
                                    <form method="POST" action="{{ route('cart.decrease', $item['menu']->id_menu) }}">
                                        @csrf
                                        <button class="w-7 h-7 rounded-full border border-sultaf-border text-sultaf-ink hover:border-sultaf-maroon hover:text-sultaf-maroon flex items-center justify-center">−</button>
                                    </form>
                                    
                                    <span class="text-sm font-semibold text-sultaf-ink w-6 text-center">{{ $item['qty'] }}</span>
                                    
                                    {{-- Form Tambah (+) --}}
                                    <form method="POST" action="{{ route('cart.add', $item['menu']->id_menu) }}">
                                        @csrf
                                        <input type="hidden" name="qty" value="1">
                                        <button class="w-7 h-7 rounded-full border border-sultaf-maroon bg-sultaf-maroon text-white hover:bg-sultaf-maroon-dark flex items-center justify-center">+</button>
                                    </form>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-semibold text-sultaf-maroon">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</p>
                                {{-- Form Hapus --}}
                                <form method="POST" action="{{ route('cart.remove', $item['menu']->id_menu) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-sultaf-muted hover:text-sultaf-danger mt-1">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="p-10 text-center text-sultaf-muted">{{ __('Your cart is empty.') }}</p>
                    @endforelse
                </div>

                @if (count($items) > 0)
                    <div class="hidden lg:flex mt-6 rounded-2xl bg-sultaf-maroon-dark bg-sultaf-pattern-dark overflow-hidden items-end relative h-44">
                        <p class="relative z-10 font-serif text-xl text-white font-semibold p-6 leading-snug">
                            {{ __('Prepared with heritage, served with heart.') }}
                        </p>
                    </div>
                @endif
            </div>

            @if (count($items) > 0)
                <div class="w-full lg:w-80 xl:w-96 shrink-0 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-sultaf-border/70 p-5 space-y-3">
                        <p class="font-semibold text-sultaf-ink mb-1">{{ __('Order Summary') }}</p>
                        <div class="flex justify-between text-sm text-sultaf-muted">
                            <span>{{ __('Subtotal') }}</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-sultaf-muted">
                            <span>{{ __('Tax (10%)') }}</span><span>Rp {{ number_format($tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-sm {{ ($diskon ?? 0) > 0 ? 'text-sultaf-success font-semibold' : 'text-sultaf-muted' }}">
                            <span>{{ __('Potongan Harga') }}</span><span>-Rp {{ number_format($diskon ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="border-t border-dashed border-sultaf-border pt-3 flex justify-between items-center">
                            <span class="font-serif text-lg text-sultaf-ink">{{ __('Total') }}</span>
                            <span class="font-serif text-2xl font-bold text-sultaf-maroon">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <a href="{{ route('checkout.details') }}" class="btn-primary inline-block text-center mt-4 w-full">
                        {{ __('Continue to Details') }}
                    </a>

                    <a href="{{ route('menu.index') }}" class="block text-center text-sm text-sultaf-muted font-medium mt-3 py-1 hover:text-sultaf-maroon">
                        + {{ __('Add more items') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>