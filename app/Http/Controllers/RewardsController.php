<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use App\Services\MemberPointService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RewardsController extends Controller
{
    public function __construct(protected MemberPointService $memberPoints)
    {
    }

    public function index(): View
    {
        $user = Auth::user();
        $member = $user->member ?? null;

        $eligibility = $this->memberPoints->getPromoEligibility($user->id_user);
        $verifiedTransactions = $eligibility['verifiedTransactions'];
        $totalPoin = $eligibility['totalPoin'];
        $usedPromoIds = $eligibility['usedPromoIds'];
        $activeDiscountBenefit = $eligibility['activePromo'];

        // Ambil daftar Promo yang BELUM pernah dipakai user ini pada transaksi terverifikasi
        $benefits = Promo::whereNotIn('id_promo', $usedPromoIds)
            ->orderBy('minimal_poin')
            ->get();

        // Riwayat Poin (Ambil 10 terakhir)
        $pointsHistory = $verifiedTransactions->take(10)->map(function ($trx) {
            return [
                'transaksi' => $trx,
                'poin'      => MemberPointService::calculatePoints((float) $trx->total_bayar),
            ];
        });

        // Logika Promo & Benefit
        $claimablePromos = $benefits->filter(fn ($p) => $totalPoin >= $p->minimal_poin);
        $nextBenefit = $benefits->first(fn ($p) => $totalPoin < $p->minimal_poin);

        return view('rewards.index', compact(
            'user', 'member', 'totalPoin',
            'benefits', 'claimablePromos', 'nextBenefit',
            'activeDiscountBenefit', 'pointsHistory'
        ));
    }
}