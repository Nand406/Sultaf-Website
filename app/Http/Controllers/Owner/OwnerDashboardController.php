<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\TransaksiPenjualan;
use Carbon\Carbon;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        /* ==================== REVENUE ==================== */
        $todayTransactions = $this->verifiedQuery()
            ->whereDate('created_at', $today)
            ->get(['created_at', 'total_bayar']);

        $revenueToday = $todayTransactions->sum('total_bayar');
        $revenueYesterday = $this->verifiedQuery()->whereDate('created_at', $yesterday)->sum('total_bayar');

        $revenueGrowth = $revenueYesterday > 0
            ? round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1)
            : ($revenueToday > 0 ? 100 : 0);

        /* ==================== ORDERS ==================== */
        $totalOrdersToday = $todayTransactions->count();
        $totalOrdersYesterday = $this->verifiedQuery()->whereDate('created_at', $yesterday)->count();

        $ordersGrowth = $totalOrdersYesterday > 0
            ? round((($totalOrdersToday - $totalOrdersYesterday) / $totalOrdersYesterday) * 100, 1)
            : ($totalOrdersToday > 0 ? 100 : 0);

        $avgOrderValue = $totalOrdersToday > 0 ? round($revenueToday / $totalOrdersToday) : 0;

        /* ==================== PROFIT, CUSTOMERS, PEAK HOUR ==================== */
        // Karena tidak ada kolom harga_modal di ERD baru, profit = revenue
        $profitToday = $revenueToday;
        $customersServed = $totalOrdersToday;

        $groupedByHour = $todayTransactions
            ->filter(fn ($trx) => $trx->created_at !== null)
            ->groupBy(fn ($trx) => $trx->created_at->hour);

        $peakHour = $groupedByHour
            ->map(fn ($group, $hour) => ['hour' => $hour, 'total' => $group->count()])
            ->sortByDesc('total')
            ->first();

        $peakHourLabel = $peakHour
            ? str_pad((string) $peakHour['hour'], 2, '0', STR_PAD_LEFT) . ':00'
            : '-';

        /* ==================== WEEKLY GROWTH ==================== */
        $revenueThisWeek = $this->verifiedQuery()
            ->whereBetween('created_at', [$today->copy()->subDays(7), $today])
            ->sum('total_bayar');

        $revenueLastWeek = $this->verifiedQuery()
            ->whereBetween('created_at', [$today->copy()->subDays(14), $today->copy()->subDays(7)])
            ->sum('total_bayar');

        $weeklyGrowth = $revenueLastWeek > 0
            ? round((($revenueThisWeek - $revenueLastWeek) / $revenueLastWeek) * 100, 1)
            : ($revenueThisWeek > 0 ? 100 : 0);

        /* ==================== RATING ==================== */
        // Tidak ada kolom rating di ERD baru
        $averageRating = 0;
        $totalMenuRated = 0;

        /* ==================== RECENT ORDERS ==================== */
        $recentOrders = TransaksiPenjualan::with('user')
            ->latest()
            ->limit(10)
            ->get();

        /* ==================== KITCHEN LOAD ==================== */
        $activeTickets = TransaksiPenjualan::whereIn('status_pesanan', ['pending', 'cooking'])->count();
        // Hitung load sebagai persentase dari kapasitas maksimum (misal 20 = penuh)
        $mainKitchenLoad = min(100, round(($activeTickets / 20) * 100));
        $avgPrepMinutes = 15; // Default estimasi (tidak ada kolom waktu prep)

        /* ==================== PRIORITY ORDER ==================== */
        $priorityOrder = TransaksiPenjualan::with(['user', 'detail_transaksi.menu'])
            ->whereIn('status_pesanan', ['pending', 'cooking'])
            ->oldest()
            ->first();

        /* ==================== REVENUE BY HOUR (CHART) ==================== */
        $revenueByHour = collect();
        $profitByHour = collect();

        // Looping dari jam 00:00 sampai 23:00 agar semua transaksi masuk (kompatibel PostgreSQL/MySQL/SQLite)
        for ($h = 0; $h <= 23; $h++) {
            $hourTotal = (float) ($groupedByHour->get($h)?->sum('total_bayar') ?? 0);
            $revenueByHour->push([
                'label' => str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00',
                'value' => $hourTotal,
            ]);
            $profitByHour->push([
                'value' => $hourTotal,
            ]);
        }

        return view('owner.dashboard', compact(
            'revenueToday', 'revenueGrowth',
            'profitToday', 'customersServed', 'peakHourLabel',
            'weeklyGrowth', 'averageRating', 'totalMenuRated',
            'totalOrdersToday', 'ordersGrowth', 'avgOrderValue',
            'recentOrders', 'activeTickets', 'mainKitchenLoad', 'avgPrepMinutes',
            'priorityOrder', 'revenueByHour', 'profitByHour'
        ));
    }

    protected function verifiedQuery()
    {
        // DIUBAH: Menambahkan 'lunas' dan 'Lunas' agar data dummy lama ikut terhitung
        return TransaksiPenjualan::whereIn('status_pembayaran', ['terverifikasi', 'lunas', 'Lunas']);
    }
}