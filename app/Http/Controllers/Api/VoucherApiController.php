<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherApiController extends Controller
{
    private function isAuthorized(Request $request): bool
    {
        $expected = (string) config('kantordonattour.deploy_hook_token', '');
        $provided = (string) $request->bearerToken();

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    private function validateVoucher(Voucher $voucher, string $unit, int $subtotal): ?string
    {
        if (!$voucher->is_active) {
            return 'Voucher sedang dinonaktifkan.';
        }

        $now = Carbon::now('Asia/Jakarta');
        $start = Carbon::parse($voucher->starts_at, 'Asia/Jakarta');
        $end = Carbon::parse($voucher->ends_at, 'Asia/Jakarta');

        if ($now->lt($start)) {
            return 'Voucher belum mulai berlaku (mulai ' . $start->format('d/m/Y H:i') . ' WIB).';
        }
        if ($now->gt($end)) {
            return 'Masa berlaku voucher sudah berakhir.';
        }
        if ($voucher->applicable_unit !== 'all' && $unit !== '' && $voucher->applicable_unit !== $unit) {
            return 'Voucher tidak berlaku untuk unit bisnis ini.';
        }
        if ($voucher->quota !== null && $voucher->used_count >= $voucher->quota) {
            return 'Kuota voucher sudah habis.';
        }
        if ($subtotal < $voucher->min_purchase) {
            return 'Minimal belanja Rp ' . number_format($voucher->min_purchase, 0, ',', '.') . ' untuk memakai voucher ini.';
        }

        return null;
    }

    private function computeDiscount(Voucher $voucher, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($voucher->discount_type === 'percent') {
            $discount = (int) floor($subtotal * ($voucher->discount_value / 100));
            if ($voucher->max_discount !== null && $voucher->max_discount > 0) {
                $discount = min($discount, $voucher->max_discount);
            }
        } else {
            $discount = (int) $voucher->discount_value;
        }

        return min($discount, $subtotal);
    }

    public function check(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        VoucherUsage::ensureTableExists();

        $code = strtoupper(trim((string) $request->input('code', '')));
        $unit = trim((string) $request->input('unit', ''));
        $subtotal = max(0, (int) $request->input('subtotal', 0));

        if ($code === '') {
            return response()->json(['ok' => false, 'error' => 'Kode voucher wajib diisi.'], 422);
        }

        $voucher = Voucher::where('code', $code)->first();
        if (!$voucher) {
            return response()->json(['ok' => false, 'error' => 'Kode voucher tidak ditemukan.'], 404);
        }

        if ($err = $this->validateVoucher($voucher, $unit, $subtotal)) {
            return response()->json(['ok' => false, 'error' => $err], 422);
        }

        $discountAmount = $this->computeDiscount($voucher, $subtotal);
        $finalTotal = max(0, $subtotal - $discountAmount);
        $remainingQuota = $voucher->quota !== null ? max(0, $voucher->quota - $voucher->used_count) : null;

        return response()->json([
            'ok' => true,
            'voucher' => [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'name' => $voucher->name,
                'discount_type' => $voucher->discount_type,
                'discount_value' => $voucher->discount_value,
                'max_discount' => $voucher->max_discount,
                'min_purchase' => $voucher->min_purchase,
                'applicable_unit' => $voucher->applicable_unit,
                'remaining_quota' => $remainingQuota,
                'ends_at' => Carbon::parse($voucher->ends_at, 'Asia/Jakarta')->toIso8601String(),
            ],
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal,
        ]);
    }

    public function redeem(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        VoucherUsage::ensureTableExists();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['nullable', 'string', 'max:80'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'member_phone' => ['nullable', 'string', 'max:30'],
            'subtotal' => ['required', 'integer', 'min:1'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $unit = $validated['business_unit'];
        $subtotal = (int) $validated['subtotal'];

        return DB::transaction(function () use ($code, $unit, $subtotal, $validated) {
            $voucher = Voucher::where('code', $code)->lockForUpdate()->first();
            if (!$voucher) {
                return response()->json(['ok' => false, 'error' => 'Kode voucher tidak ditemukan.'], 404);
            }

            if ($err = $this->validateVoucher($voucher, $unit, $subtotal)) {
                return response()->json(['ok' => false, 'error' => $err], 422);
            }

            $discountAmount = $this->computeDiscount($voucher, $subtotal);
            $finalTotal = max(0, $subtotal - $discountAmount);

            $voucher->increment('used_count');

            $usage = VoucherUsage::create([
                'voucher_id' => $voucher->id,
                'voucher_code' => $voucher->code,
                'business_unit' => $unit,
                'order_ref' => $validated['order_ref'] ?? null,
                'customer_name' => $validated['customer_name'] ?? null,
                'member_phone' => $validated['member_phone'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'final_total' => $finalTotal,
                'used_at' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            ]);

            $remainingQuota = $voucher->quota !== null
                ? max(0, $voucher->quota - $voucher->fresh()->used_count)
                : null;

            return response()->json([
                'ok' => true,
                'usage_id' => $usage->id,
                'voucher_code' => $voucher->code,
                'discount_amount' => $discountAmount,
                'final_total' => $finalTotal,
                'remaining_quota' => $remainingQuota,
            ], 201);
        });
    }

    public function cancelRedeem(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        VoucherUsage::ensureTableExists();

        $validated = $request->validate([
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['required', 'string', 'max:80'],
        ]);

        $unit = $validated['business_unit'];
        $orderRef = trim($validated['order_ref']);

        $deleted = DB::transaction(function () use ($unit, $orderRef) {
            $usages = VoucherUsage::where('business_unit', $unit)
                ->where('order_ref', $orderRef)
                ->get();

            if ($usages->isEmpty()) {
                return 0;
            }

            foreach ($usages->groupBy('voucher_id') as $voucherId => $group) {
                $voucher = Voucher::where('id', $voucherId)->lockForUpdate()->first();
                if ($voucher) {
                    $newUsed = max(0, (int) $voucher->used_count - $group->count());
                    $voucher->update(['used_count' => $newUsed]);
                }
            }

            return VoucherUsage::where('business_unit', $unit)
                ->where('order_ref', $orderRef)
                ->delete();
        });

        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
        ]);
    }
}
