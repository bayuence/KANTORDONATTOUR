<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDiscount;
use App\Models\EmployeeDiscountUsage;
use App\Models\PresensiUser;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeDiscountApiController extends Controller
{
    private function isAuthorized(Request $request): bool
    {
        $expected = (string) config('kantordonattour.deploy_hook_token', '');
        $provided = (string) $request->bearerToken();

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    private function findActiveEmployee(string $phone): ?PresensiUser
    {
        return PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->where('phone', $phone)
            ->first(['id', 'name', 'phone', 'role', 'divisionId']);
    }

    private function computeDiscount(EmployeeDiscount $rule, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($rule->discount_type === 'percent') {
            $discount = (int) floor($subtotal * ($rule->discount_value / 100));
            if ($rule->max_discount !== null && $rule->max_discount > 0) {
                $discount = min($discount, $rule->max_discount);
            }
        } else {
            $discount = (int) $rule->discount_value;
        }

        return min($discount, $subtotal);
    }

    private function resolveBestRule(PresensiUser $employee, string $unit, int $subtotal, ?int $preferredId = null): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $monthStart = $now->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $monthEnd = $now->copy()->endOfMonth()->format('Y-m-d H:i:s');

        $rules = EmployeeDiscount::query()
            ->where('is_active', true)
            ->when($preferredId !== null, fn ($q) => $q->where('id', $preferredId))
            ->get();

        if ($rules->isEmpty()) {
            return [null, 0, 'Belum ada promo diskon pegawai yang aktif saat ini.'];
        }

        $bestRule = null;
        $bestDiscount = 0;
        $lastReason = 'Belanja belum memenuhi syarat minimal diskon pegawai.';

        foreach ($rules as $rule) {
            if ($rule->applicable_unit !== 'all' && $unit !== '' && $rule->applicable_unit !== $unit) {
                $lastReason = 'Diskon pegawai tidak berlaku untuk unit bisnis ini.';
                continue;
            }
            if ($subtotal < $rule->min_purchase) {
                $lastReason = 'Minimal belanja Rp ' . number_format($rule->min_purchase, 0, ',', '.') . ' untuk diskon pegawai.';
                continue;
            }
            if ($rule->monthly_limit !== null) {
                $usedCount = EmployeeDiscountUsage::where('employee_discount_id', $rule->id)
                    ->where('employee_phone', $employee->phone)
                    ->whereBetween('used_at', [$monthStart, $monthEnd])
                    ->count();

                if ($usedCount >= $rule->monthly_limit) {
                    $lastReason = 'Batas pemakaian diskon pegawai bulan ini sudah habis.';
                    continue;
                }
            }

            $discountAmount = $this->computeDiscount($rule, $subtotal);
            if ($bestRule === null || $discountAmount > $bestDiscount) {
                $bestRule = $rule;
                $bestDiscount = $discountAmount;
            }
        }

        if (!$bestRule) {
            return [null, 0, $lastReason];
        }

        return [$bestRule, $bestDiscount, null];
    }

    public function check(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        EmployeeDiscountUsage::ensureTableExists();

        $phone = trim((string) $request->input('phone', ''));
        $unit = trim((string) $request->input('unit', ''));
        $subtotal = max(0, (int) $request->input('subtotal', 0));

        if ($phone === '') {
            return response()->json(['ok' => false, 'error' => 'Nomor HP pegawai wajib diisi.'], 422);
        }

        $employee = $this->findActiveEmployee($phone);
        if (!$employee) {
            return response()->json(['ok' => false, 'error' => 'Nomor HP tidak terdaftar sebagai pegawai aktif.'], 404);
        }

        [$rule, $discountAmount, $err] = $this->resolveBestRule($employee, $unit, $subtotal);
        if ($err !== null || !$rule) {
            return response()->json(['ok' => false, 'error' => $err ?? 'Diskon pegawai tidak tersedia.'], 422);
        }

        $finalTotal = max(0, $subtotal - $discountAmount);

        return response()->json([
            'ok' => true,
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'phone' => $employee->phone,
                'division' => $employee->division?->name ?? 'Tanpa Divisi',
            ],
            'discount_rule' => [
                'id' => $rule->id,
                'name' => $rule->name,
                'discount_type' => $rule->discount_type,
                'discount_value' => $rule->discount_value,
                'max_discount' => $rule->max_discount,
                'min_purchase' => $rule->min_purchase,
                'monthly_limit' => $rule->monthly_limit,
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

        EmployeeDiscountUsage::ensureTableExists();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['nullable', 'string', 'max:80'],
            'subtotal' => ['required', 'integer', 'min:1'],
            'employee_discount_id' => ['nullable', 'integer'],
        ]);

        $phone = trim($validated['phone']);
        $unit = $validated['business_unit'];
        $subtotal = (int) $validated['subtotal'];
        $preferredId = isset($validated['employee_discount_id']) ? (int) $validated['employee_discount_id'] : null;

        $employee = $this->findActiveEmployee($phone);
        if (!$employee) {
            return response()->json(['ok' => false, 'error' => 'Nomor HP tidak terdaftar sebagai pegawai aktif.'], 404);
        }

        [$rule, $discountAmount, $err] = $this->resolveBestRule($employee, $unit, $subtotal, $preferredId);
        if ($err !== null || !$rule) {
            return response()->json(['ok' => false, 'error' => $err ?? 'Diskon pegawai tidak tersedia.'], 422);
        }

        $finalTotal = max(0, $subtotal - $discountAmount);

        $usage = EmployeeDiscountUsage::create([
            'employee_discount_id' => $rule->id,
            'discount_name' => $rule->name,
            'employee_id' => $employee->id,
            'employee_name' => $employee->name,
            'employee_phone' => $employee->phone,
            'business_unit' => $unit,
            'order_ref' => $validated['order_ref'] ?? null,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal,
            'used_at' => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        return response()->json([
            'ok' => true,
            'usage_id' => $usage->id,
            'employee_name' => $employee->name,
            'discount_name' => $rule->name,
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal,
        ], 201);
    }

    public function cancelRedeem(Request $request): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        EmployeeDiscountUsage::ensureTableExists();

        $validated = $request->validate([
            'business_unit' => ['required', 'in:donattour,serba-baking,ayam-goreng-bawang-putih'],
            'order_ref' => ['required', 'string', 'max:80'],
        ]);

        $deleted = EmployeeDiscountUsage::where('business_unit', $validated['business_unit'])
            ->where('order_ref', trim($validated['order_ref']))
            ->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
        ]);
    }
}
