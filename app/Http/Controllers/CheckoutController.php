<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\DetailTransaksi;
use App\Models\TransaksiPenjualan;
use App\Services\MemberPointService;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        protected MemberPointService $memberPoints,
        protected MidtransService $midtrans
    ) {
    }

    public function details(): View
    {
        $this->ensureCartNotEmpty();
        return view('checkout.details');
    }

    public function storeDetails(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tipe_pesanan' => ['required', 'in:dine_in,takeaway'],
            'nomor_meja' => ['required_if:tipe_pesanan,dine_in', 'nullable', 'integer', 'min:1', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        session(['checkout.details' => $validated]);
        return redirect()->route('checkout.payment');
    }

    public function payment(): View
    {
        $this->ensureCartNotEmpty();

        [$items, $subtotal, $tax, $diskon, $total, $promoId] = $this->calculateTotals();

        $pointsEarned = floor($total / 1000);
        return view('checkout.payment', compact('subtotal', 'tax', 'diskon', 'total', 'pointsEarned'));
    }

    public function storePayment(Request $request): JsonResponse
    {
        $this->ensureCartNotEmpty();

        $validated = $request->validate([
            'metode_pembayaran' => ['required', 'in:non_tunai,cash'],
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'no_telepon' => ['required', 'numeric', 'digits_between:11,13'],
        ]);

        session(['checkout.payment' => $validated]);

        try {
            $transaksi = $this->createTransaksi();
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        // Jika metode pembayaran QRIS, generate token Midtrans
        if ($validated['metode_pembayaran'] === 'non_tunai') {
            try {
                $snap = $this->midtrans->createSnapToken(
                    $transaksi,
                    $validated['nama_pelanggan'],
                    $validated['no_telepon']
                );

                return response()->json([
                    'snap_token' => $snap['snap_token'],
                    'redirect_url' => route('checkout.finish', $transaksi->id_transaksi)
                ]);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        // Jika Cash, langsung kembalikan redirect URL (tanpa Midtrans)
        return response()->json([
            'redirect_url' => route('checkout.finish', $transaksi->id_transaksi)
        ]);
    }

    protected function createTransaksi(): TransaksiPenjualan
    {
        [$items, $subtotal, $tax, $diskon, $total, $promoId] = $this->calculateTotals();

        if ($items->isEmpty() || $total <= 0) {
            throw new \Exception('Keranjang kosong atau total tidak valid.');
        }

        $details = session('checkout.details', []);
        $payment = session('checkout.payment', []);

        $transaksi = TransaksiPenjualan::create([
            'id_user' => Auth::id(),
            'id_promo' => $promoId,
            'tipe_pesanan' => $details['tipe_pesanan'] ?? 'takeaway',
            'no_meja' => $details['nomor_meja'] ?? null,
            'total_harga' => $subtotal + $tax, // <--- TAMBAHKAN INI (Sebelum diskon)
            'total_bayar' => $total,           // (Setelah diskon)
            'diskon' => $diskon,
            'status_pesanan' => 'pending',
            'status_pembayaran' => 'menunggu',
            'metode_pembayaran' => $payment['metode_pembayaran'] ?? null,
        ]);

        foreach ($items as $item) {
            DetailTransaksi::create([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_menu' => $item['menu']->id_menu,
                'jumlah' => $item['qty'],
                'subtotal' => $item['menu']->harga * $item['qty'],
                'harga_satuan' => $item['menu']->harga,
            ]);
        }

        session()->forget(['cart', 'checkout.details', 'checkout.payment']);

        return $transaksi;
    }

    public function finish(TransaksiPenjualan $transaksi): View
    {
        $transaksi->load('detail_transaksi.menu');
        return view('checkout.finish', compact('transaksi'));
    }

    public function callback(Request $request): JsonResponse
    {
        \Log::info('=== WEBHOOK MIDTRANS MASUK ===');
        \Log::info('Data Payload: ', $request->all());

        // =====================================================================
        // PENGECEKAN SIGNATURE DIMATIKAN SEMENTARA UNTUK TESTING/DEBUGGING
        // =====================================================================
        // $serverKey = config('midtrans.server_key');
        // $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
        // if ($hashed == $request->signature_key) {

        $orderIdParts = explode('-', $request->order_id);
        $id_transaksi = $orderIdParts[1] ?? null;

        \Log::info('ID Transaksi yang diekstrak: ' . $id_transaksi);

        if ($id_transaksi) {
            $transaksi = TransaksiPenjualan::find($id_transaksi);

            if ($transaksi) {
                \Log::info('Status dari Midtrans: ' . $request->transaction_status);

                if ($request->transaction_status == 'capture' || $request->transaction_status == 'settlement') {
                    $this->midtrans->markTransaksiVerified($transaksi, 'System (Midtrans)');

                    \Log::info('SUKSES: Transaksi #' . $id_transaksi . ' terverifikasi dan masuk pending.');

                } elseif (in_array($request->transaction_status, ['deny', 'expire', 'cancel'])) {
                    $transaksi->update([
                        'status_pembayaran' => 'ditolak',
                        'status_pesanan' => 'dibatalkan'
                    ]);
                    \Log::info('BATAL: Transaksi #' . $id_transaksi . ' ditolak.');
                } else {
                    \Log::info('PENDING: Status tidak memicu update.');
                }
            } else {
                \Log::error('GAGAL: Transaksi dengan ID ' . $id_transaksi . ' TIDAK DITEMUKAN di database.');
            }
        } else {
            \Log::error('GAGAL: Format Order ID tidak dikenali -> ' . $request->order_id);
        }

        // } else {
        //     \Log::error('GAGAL: SIGNATURE KEY TIDAK COCOK! Cek Server Key di .env');
        // }
        // =====================================================================

        return response()->json(['message' => 'Callback received']);
    }

    protected function calculateTotals(): array
    {
        $cart = session('cart', []);
        $menus = Menu::whereIn('id_menu', array_keys($cart))->get()->keyBy('id_menu');

        $items = collect($cart)->map(function ($qty, $menuId) use ($menus) {
            $menu = $menus->get($menuId);
            if (!$menu)
                return null;
            return ['menu' => $menu, 'qty' => $qty];
        })->filter()->values();

        $subtotal = $items->sum(fn($i) => $i['qty'] * (float) $i['menu']->harga);
        $tax = round($subtotal * 0.10);

        $diskon = 0;
        $promoId = null;

        if (Auth::check()) {
            $promo = $this->memberPoints->getPromoEligibility((int) Auth::id())['activePromo'];

            if ($promo) {
                $diskon = $promo->potongan_harga;
                $promoId = $promo->id_promo;
            }
        }

        $total = max(0, $subtotal + $tax - $diskon);

        return [$items, $subtotal, $tax, $diskon, $total, $promoId];
    }

    protected function ensureCartNotEmpty(): void
    {
        if (empty(session('cart', []))) {
            abort(redirect()->route('menu.index')->with('error', 'Keranjang kamu masih kosong.'));
        }
    }
}