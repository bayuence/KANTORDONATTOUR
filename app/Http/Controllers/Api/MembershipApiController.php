<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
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

        $phone = trim((string) $request->query('phone', ''));
        if ($phone === '') {
            return response()->json(['ok' => false, 'error' => 'Parameter phone wajib diisi.'], 422);
        }

        $member = Member::withCount('transactions')
            ->withSum('transactions', 'amount')
            ->where('phone', $phone)
            ->first();

        if (!$member) {
            return response()->json(['ok' => false, 'error' => 'Member tidak ditemukan.'], 404);
        }

        $spent = (int) ($member->transactions_sum_amount ?? 0);

        return response()->json([
            'ok' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'total_visits' => (int) ($member->transactions_count ?? 0),
                'total_spent' => $spent,
            ],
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
}
