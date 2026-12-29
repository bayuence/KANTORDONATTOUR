<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberReward;
use App\Models\MemberTransaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipApiController extends Controller
{
    private function isAuthorized(Request $request): bool
    {
        $expected = (string) config('kantordonattour.deploy_hook_token', '');
        $provided = (string) $request->bearerToken();

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    public function lookup(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        MemberTransaction::ensureTableExists();
        MemberReward::ensureTableExists();

        $phone = trim((string) $request->query('phone', ''));
        $queryStr = trim((string) $request->query('q', $phone));
        $unit = trim((string) $request->query('unit', ''));

        if ($queryStr === '') {
            return response()->json(['ok' => false, 'error' => 'Parameter phone atau q wajib diisi.'], 422);
        }

        $member = Member::withCount('transactions')
            ->withSum('transactions', 'amount')
            ->where('phone', $queryStr)
            ->orWhere('name', 'like', "%{$queryStr}%")
            ->first();

        if (!$member) {
            return response()->json(['ok' => false, 'error' => 'Member tidak ditemukan.'], 404);
        }

        $visits = (int) ($member->transactions_count ?? 0);
        $spent = (int) ($member->transactions_sum_amount ?? 0);

        $rewards = MemberReward::query()
            ->where('is_active', true)
            ->when($unit !== '', function ($q) use ($unit) {
                $q->whereIn('business_unit', ['all', $unit]);
            })
            ->orderBy('min_transactions')
            ->orderBy('min_spent')
            ->get()
            ->map(function (MemberReward $rw) use ($visits, $spent) {
                $meetsTx = $rw->min_transactions <= 0 || $visits >= $rw->min_transactions;
                $meetsSpent = $rw->min_spent <= 0 || $spent >= $rw->min_spent;

                return [
                    'id' => $rw->id,
                    'reward_name' => $rw->reward_name,
                    'items' => $rw->rewardItemsList(),
                    'min_transactions' => $rw->min_transactions,
                    'min_spent' => $rw->min_spent,
                    'business_unit' => $rw->business_unit,
                    'eligible' => $meetsTx && $meetsSpent,
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'total_visits' => $visits,
                'total_spent' => $spent,
            ],
            'rewards' => $rewards,
        ]);
    }

    public function recordTransaction(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        MemberTransaction::ensureTableExists();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:150'],
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['nullable', 'string', 'max:80'],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $member = Member::where('phone', trim($validated['phone']))->first();
        if (!$member) {
            if (empty($validated['name'])) {
                return response()->json(['ok' => false, 'error' => 'Member belum terdaftar, kirimkan nama untuk daftar otomatis.'], 404);
            }
            $member = Member::create([
                'name' => trim($validated['name']),
                'phone' => trim($validated['phone']),
            ]);
        }

        $amount = (int) $validated['amount'];

        $trx = MemberTransaction::create([
            'member_id' => $member->id,
            'business_unit' => $validated['business_unit'],
            'order_ref' => $validated['order_ref'] ?? null,
            'amount' => $amount,
            'points_earned' => 0,
            'notes' => $validated['notes'] ?? null,
            'transacted_at' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        return response()->json([
            'ok' => true,
            'transaction_id' => $trx->id,
            'member_id' => $member->id,
        ], 201);
    }

    public function deleteTransaction(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        MemberTransaction::ensureTableExists();

        $validated = $request->validate([
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['required', 'string', 'max:80'],
        ]);

        $deleted = MemberTransaction::where('business_unit', $validated['business_unit'])
            ->where('order_ref', trim($validated['order_ref']))
            ->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
        ]);
    }
}
