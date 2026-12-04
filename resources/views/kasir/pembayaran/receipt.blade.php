<x-layouts.kasir title="Struk Verifikasi - Kasir Sultaf" pageTitle="Verifikasi Berhasil">

    <style>
        @media print {
            body * { visibility: hidden; }
            #receiptPrintArea, #receiptPrintArea * { visibility: visible; }
            #receiptPrintArea {
                position: absolute; left: 0; right: 0; top: 0;
                width: 100%; max-width: 380px; margin: 0 auto; padding: 16px;
                border: none !important; box-shadow: none !important;
            }
        }
    </style>

    <div class="max-w-md mx-auto">

        @if (session('success'))
            <div class="mb-6 bg-sultaf-success-soft border border-sultaf-success/20 text-sultaf-success text-sm rounded-xl px-4 py-3 text-center">
                ✓ {{ session('success') }}
            </div>
        @endif

        @php
            $subtotal = $transaksi->detail_transaksi->sum('subtotal');
            $pajak = $subtotal * 0.10;
            $diskon = $transaksi->diskon ?? 0;
            $totalQty = $transaksi->detail_transaksi->sum('jumlah');
        @endphp

        <div id="receiptPrintArea" class="bg-white rounded-2xl border-2 border-sultaf-maroon/20 shadow-sm p-6 text-sultaf-ink">
            {{-- KOP USAHA --}}
            <x-receipt-header subtitle="Verified Payment" subtitleClass="text-sultaf-success" />

            @if ($transaksi->user)
                <div class="bg-sultaf-success-soft border border-sultaf-success/20 rounded-xl px-3.5 py-2.5 my-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-sultaf-success shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 21l5-2.5L17 21l-1.5-8"/></svg>
                    <p class="text-xs text-sultaf-success">
                        Member: <strong>{{ $transaksi->user->username }}</strong> — Total poin sekarang: <strong>{{ $transaksi->user->member->total_poin ?? 0 }}</strong>
                    </p>
                </div>
            @endif

            {{-- INFORMASI TRANSAKSI --}}
            <div class="py-3.5 border-b border-dashed border-sultaf-border text-xs space-y-1.5">
                <div class="flex justify-between gap-4">
                    <span class="text-sultaf-muted">No. Transaksi</span>
                    <span class="font-semibold text-sultaf-ink">#SLT-{{ str_pad($transaksi->id_transaksi, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-sultaf-muted">Tanggal</span>
                    <span class="text-sultaf-ink">{{ $transaksi->created_at->format('d M Y H:i') }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-sultaf-muted">Kasir</span>
                    <span class="text-sultaf-ink">{{ auth()->user()->username }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-sultaf-muted">Tipe Pesanan</span>
                    <span class="capitalize text-sultaf-ink font-semibold">
                        @if($transaksi->tipe_pesanan === 'dine_in')
                            Dine In (Meja {{ $transaksi->no_meja ?? '-' }})
                        @else
                            Takeaway
                        @endif
                    </span>
                </div>
            </div>

            {{-- RINCIAN ITEM --}}
            <div class="py-3.5 border-b border-dashed border-sultaf-border space-y-2.5 text-xs sm:text-sm">
                @foreach ($transaksi->detail_transaksi as $item)
                    <div>
                        <p class="font-semibold text-sultaf-ink">
                            {{ $loop->iteration }}. {{ $item->menu->nama_menu ?? 'Menu Dihapus' }}
                        </p>
                        <div class="flex justify-between text-xs text-sultaf-muted pl-4 mt-0.5 tabular-nums">
                            <span>{{ $item->jumlah }} x Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</span>
                            <span class="font-medium text-sultaf-ink">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- TOTAL & PEMBAYARAN --}}
            <div class="pt-3.5 space-y-1.5 text-xs sm:text-sm tabular-nums">
                <p class="text-xs font-medium text-sultaf-ink pb-2">Total QTY : {{ $totalQty }}</p>

                <div class="flex justify-between text-sultaf-muted">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sultaf-muted">
                    <span>Tax (10%)</span>
                    <span>Rp {{ number_format($pajak, 0, ',', '.') }}</span>
                </div>

                @if ($diskon > 0)
                    <div class="flex justify-between text-sultaf-success font-medium">
                        <span>Diskon</span>
                        <span>-Rp {{ number_format($diskon, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between items-center pt-2 mt-1 border-t border-dashed border-sultaf-border">
                    <span class="font-bold text-sultaf-ink text-sm sm:text-base">Total</span>
                    <span class="font-serif text-lg font-bold text-sultaf-maroon">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</span>
                </div>

                {{-- UANG DITERIMA & KEMBALIAN --}}
                @if($transaksi->uang_bayar)
                    <div class="flex justify-between text-sultaf-ink pt-2 mt-2 border-t border-dashed border-sultaf-border text-xs">
                        <span class="font-medium">Uang Diterima</span>
                        <span class="font-semibold">Rp {{ number_format($transaksi->uang_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-sultaf-success font-bold text-xs">
                        <span>Kembalian</span>
                        <span>Rp {{ number_format($transaksi->uang_bayar - $transaksi->total_bayar, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between text-sultaf-muted text-xs pt-2 mt-2 border-t border-dashed border-sultaf-border">
                    <span>Metode Bayar</span>
                    <span class="uppercase font-bold text-sultaf-ink">{{ str_replace('_', ' ', $transaksi->metode_pembayaran ?? '-') }}</span>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-dashed border-sultaf-border text-center text-xs text-sultaf-muted space-y-0.5">
                <p class="font-medium text-sultaf-ink">Terima Kasih Atas Kunjungan Anda</p>
                <p>Selamat Menikmati Hidangan Kami</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 mt-5">
            <button onclick="window.print()" class="border border-sultaf-border rounded-xl py-3 text-sm font-semibold text-sultaf-ink hover:bg-white flex items-center justify-center gap-2">
                🖨️ Cetak
            </button>
            {{-- TOMBOL KHUSUS VERIFIKASI: Kembali ke daftar verifikasi --}}
            <a href="{{ route('kasir.pembayaran') }}" class="bg-sultaf-maroon hover:bg-sultaf-maroon-dark text-white rounded-xl py-3 text-sm font-semibold text-center transition-colors">
                Kembali</a>
        </div>
    </div>
</x-layouts.kasir>
