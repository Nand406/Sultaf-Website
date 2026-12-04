<?php

namespace App\Services;

use App\Models\TransaksiPenjualan;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct(protected MemberPointService $memberPoints)
    {
    }

    public function configure(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = filter_var(config('midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);
        Config::$isSanitized = filter_var(config('midtrans.is_sanitized'), FILTER_VALIDATE_BOOLEAN);
        Config::$is3ds = filter_var(config('midtrans.is_3ds'), FILTER_VALIDATE_BOOLEAN);

        Config::$curlOptions = [
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ];
    }

    /**
     * Buat Snap Token Midtrans untuk transaksi dan simpan snap_token ke database.
     *
     * @return array{snap_token: string, order_id: string}
     */
    public function createSnapToken(
        TransaksiPenjualan $transaksi,
        ?string $customerName = null,
        ?string $customerPhone = null
    ): array {
        $this->configure();

        $transaksi->loadMissing('detail_transaksi.menu');
        $itemDetails = [];

        foreach ($transaksi->detail_transaksi as $detail) {
            $itemDetails[] = [
                'id' => (string) $detail->id_menu,
                'price' => (int) $detail->harga_satuan,
                'quantity' => (int) $detail->jumlah,
                'name' => substr($detail->menu->nama_menu ?? 'Menu', 0, 50),
            ];
        }

        $subtotal = $transaksi->detail_transaksi->sum('subtotal');
        $tax = $transaksi->total_bayar - $subtotal + $transaksi->diskon;

        if ($tax > 0) {
            $itemDetails[] = [
                'id' => 'TAX',
                'price' => (int) $tax,
                'quantity' => 1,
                'name' => 'Pajak (10%)',
            ];
        }

        if ($transaksi->diskon > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'price' => -(int) $transaksi->diskon,
                'quantity' => 1,
                'name' => 'Diskon Member',
            ];
        }

        $orderId = 'SLT-' . $transaksi->id_transaksi . '-' . time();

        $customerDetails = [
            'first_name' => $customerName ?: 'Pelanggan',
        ];
        if (! empty($customerPhone)) {
            $customerDetails['phone'] = $customerPhone;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $transaksi->total_bayar,
            ],
            'customer_details' => $customerDetails,
            'item_details' => $itemDetails,
        ];

        $snapToken = Snap::getSnapToken($params);
        $transaksi->update(['snap_token' => $snapToken]);

        return [
            'snap_token' => $snapToken,
            'order_id' => $orderId,
        ];
    }

    /**
     * Verifikasi status transaksi langsung ke API Midtrans.
     * Jika sudah settlement/capture, langsung tandai terverifikasi & pending.
     *
     * @return array{verified: bool, message: ?string}
     */
    public function verifyPaymentWithMidtrans(TransaksiPenjualan $transaksi, string $orderId): array
    {
        $parts = explode('-', $orderId);
        if ((int) ($parts[1] ?? 0) !== (int) $transaksi->id_transaksi) {
            return ['verified' => false, 'message' => 'Order ID Midtrans tidak cocok dengan transaksi ini.'];
        }

        $transaksi->refresh();
        if (in_array($transaksi->status_pembayaran, MemberPointService::VERIFIED_PAYMENT_STATUSES, true)) {
            return ['verified' => true, 'message' => null];
        }

        $this->configure();
        $lastMessage = 'Pembayaran belum terverifikasi di Midtrans.';

        // Beri jeda singkat satu kali jika Midtrans sandbox baru saja memicu onSuccess
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $status = Transaction::status($orderId);
                $transactionStatus = is_array($status)
                    ? ($status['transaction_status'] ?? null)
                    : ($status->transaction_status ?? null);

                if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
                    $this->markTransaksiVerified($transaksi, 'System (Midtrans)');
                    return ['verified' => true, 'message' => null];
                }

                if ($transactionStatus !== 'pending') {
                    return [
                        'verified' => false,
                        'message' => "Status pembayaran di Midtrans: {$transactionStatus}.",
                    ];
                }

                $lastMessage = 'Pembayaran masih berstatus pending di Midtrans.';
            } catch (\Throwable $e) {
                \Log::warning('Cek status Midtrans gagal: ' . $e->getMessage());

                if ($e->getCode() === 403 || str_contains($e->getMessage(), 'HTTP status code: 403')) {
                    return [
                        'verified' => false,
                        'message' => 'Akses cek status API Midtrans ditolak (403 Access denied). Periksa izin Server Key di Midtrans Dashboard (Settings → Access Keys) atau pastikan webhook /midtrans/callback aktif.',
                    ];
                }

                $lastMessage = 'Gagal menghubungi API cek status Midtrans.';
            }

            if ($attempt === 0) {
                usleep(500000);
            }
        }

        return ['verified' => false, 'message' => $lastMessage];
    }

    public function markTransaksiVerified(TransaksiPenjualan $transaksi, string $verifiedBy = 'System (Midtrans)'): void
    {
        $wasVerified = in_array($transaksi->status_pembayaran, MemberPointService::VERIFIED_PAYMENT_STATUSES, true);

        $transaksi->update([
            'status_pembayaran' => 'terverifikasi',
            'status_pesanan' => $wasVerified ? $transaksi->status_pesanan : 'pending',
            'uang_bayar' => $transaksi->uang_bayar > 0 ? $transaksi->uang_bayar : $transaksi->total_bayar,
            'diverifikasi_oleh' => $verifiedBy,
        ]);

        if (! $wasVerified) {
            $this->memberPoints->awardFromTransaksi($transaksi);
        }
    }
}
