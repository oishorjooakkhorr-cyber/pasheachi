<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Errand;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F20: the admin's overview of the whole platform.
 *
 * Reads Errand, Payment and Dispute (and the runners in User) and only
 * counts and adds up; it changes nothing.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        // Errands by status; a status nobody has reached yet shows 0.
        $counts = Errand::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $errandsByStatus = collect(ErrandStatus::cases())
            ->mapWithKeys(fn (ErrandStatus $status) => [$status->value => [
                'status' => $status,
                'total' => (int) ($counts[$status->value] ?? 0),
            ]]);

        // Commission earned counts only RELEASED payments: money held in
        // escrow is not earned yet, and refunded money is given back.
        $commissionEarned = (float) Payment::query()
            ->where('status', PaymentStatus::Released)
            ->sum('commission');

        $commissionPending = (float) Payment::query()
            ->where('status', PaymentStatus::Held)
            ->sum('commission');

        // Active districts: where errands are actually being posted.
        $districts = DB::table('errands')
            ->join('family_members', 'family_members.id', '=', 'errands.family_member_id')
            ->select('family_members.district', DB::raw('count(*) as errands_count'))
            ->groupBy('family_members.district')
            ->orderByDesc('errands_count')
            ->orderBy('family_members.district')
            ->get();

        $runnersByDistrict = User::runners()
            ->where('verification_status', VerificationStatus::Approved)
            ->select('district', DB::raw('count(*) as total'))
            ->groupBy('district')
            ->pluck('total', 'district');

        // Dispute statistics.
        $disputeCounts = Dispute::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $disputes = collect(DisputeStatus::cases())
            ->mapWithKeys(fn (DisputeStatus $status) => [$status->value => [
                'status' => $status,
                'total' => (int) ($disputeCounts[$status->value] ?? 0),
            ]]);

        return view('admin.dashboard', [
            'errandsByStatus' => $errandsByStatus,
            'totalErrands' => $errandsByStatus->sum('total'),
            'urgentErrands' => Errand::where('is_urgent', true)->count(),
            'commissionEarned' => $commissionEarned,
            'commissionPending' => $commissionPending,
            'districts' => $districts,
            'runnersByDistrict' => $runnersByDistrict,
            'disputes' => $disputes,
            'totalDisputes' => $disputes->sum('total'),
            'totalRefunded' => (float) Dispute::where('status', DisputeStatus::Resolved)->sum('refund_amount'),
            'pendingRunners' => User::runners()->where('verification_status', VerificationStatus::Pending)->count(),
        ]);
    }
}
