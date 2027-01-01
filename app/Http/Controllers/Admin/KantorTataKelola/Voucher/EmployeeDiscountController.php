<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\Voucher;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDiscount;
use App\Models\EmployeeDiscountUsage;
use App\Models\PresensiUser;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class EmployeeDiscountController extends Controller
{
    private const UNITS = [
        'all' => 'Semua Unit Bisnis',
        'donattour' => 'Donattour',
        'serba-baking' => 'Serba Baking',
        'ayam-goreng-bawang-putih' => 'Ayam Goreng Bawang Putih',
    ];

    public function index(Request $request): View
    {
        EmployeeDiscountUsage::ensureTableExists();

        $search = trim($request->string('q')->toString());
        $statusFilter = $request->input('status', 'all');

        $query = EmployeeDiscount::withCount('usages')->latest();
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $all = $query->get();
        $discounts = $statusFilter === 'all'
            ? $all
            : $all->filter(fn (EmployeeDiscount $d) => $d->runtimeStatus() === $statusFilter)->values();

        $totalDiscounts = $search === '' ? $all->count() : EmployeeDiscount::count();

        try {
            $employeesWithPhone = Cache::store('file')->remember('presensi:employees_with_phone_count', 300, function () {
                return PresensiUser::whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
                    ->whereNotNull('phone')
                    ->where('phone', '!=', '')
                    ->count();
            });
        } catch (\Throwable) {
            $employeesWithPhone = 0;
        }

        return view('admin.kantor-tata-kelola.voucher.diskon-pegawai', [
            'discounts' => $discounts,
            'totalDiscounts' => $totalDiscounts,
            'employeesWithPhone' => $employeesWithPhone,
            'units' => self::UNITS,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        EmployeeDiscount::ensureTableExists();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'applicable_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['discount_type'] === 'percent' && (int) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persen maksimal 100%.'])->withInput();
        }

        EmployeeDiscount::create([
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount' => null,
            'min_purchase' => 0,
            'monthly_limit' => null,
            'applicable_unit' => $validated['applicable_unit'],
            'starts_at' => '2020-01-01 00:00:00',
            'ends_at' => '2099-12-31 23:59:59',
            'is_active' => $request->boolean('is_active', true),
            'description' => null,
        ]);

        return back()->with('status', 'Aturan diskon pegawai berhasil dibuat.');
    }

    public function update(Request $request, EmployeeDiscount $discount): RedirectResponse
    {
        EmployeeDiscount::ensureTableExists();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'applicable_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['discount_type'] === 'percent' && (int) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persen maksimal 100%.'])->withInput();
        }

        $discount->update([
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'applicable_unit' => $validated['applicable_unit'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Aturan diskon pegawai berhasil diperbarui.');
    }

    public function toggle(EmployeeDiscount $discount): RedirectResponse
    {
        EmployeeDiscount::ensureTableExists();
        $discount->update(['is_active' => !$discount->is_active]);

        return back()->with('status', 'Status diskon pegawai berhasil diubah.');
    }

    public function destroy(EmployeeDiscount $discount): RedirectResponse
    {
        EmployeeDiscount::ensureTableExists();
        $discount->delete();

        return back()->with('status', 'Aturan diskon pegawai berhasil dihapus.');
    }

    public function riwayat(Request $request): View
    {
        EmployeeDiscountUsage::ensureTableExists();

        $search = trim($request->string('q')->toString());
        $unitFilter = $request->input('unit', 'all');
        $from = $request->input('from');
        $to = $request->input('to');

        $query = EmployeeDiscountUsage::with('employeeDiscount')->latest('used_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('employee_name', 'like', "%{$search}%")
                  ->orWhere('employee_phone', 'like', "%{$search}%")
                  ->orWhere('discount_name', 'like', "%{$search}%")
                  ->orWhere('order_ref', 'like', "%{$search}%");
            });
        }
        if ($unitFilter !== 'all') {
            $query->where('business_unit', $unitFilter);
        }
        if ($from) {
            $query->where('used_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $query->where('used_at', '<=', $to . ' 23:59:59');
        }

        $agg = (clone $query)
            ->reorder()
            ->selectRaw('COUNT(*) as total_usages, COALESCE(SUM(discount_amount), 0) as total_discount, COALESCE(SUM(final_total), 0) as total_final')
            ->first();

        $totalUsages = (int) ($agg->total_usages ?? 0);
        $totalDiscount = (int) ($agg->total_discount ?? 0);
        $totalFinal = (int) ($agg->total_final ?? 0);
        $usages = $query->paginate(30)->withQueryString();

        return view('admin.kantor-tata-kelola.voucher.riwayat-diskon-pegawai', [
            'usages' => $usages,
            'units' => self::UNITS,
            'search' => $search,
            'unitFilter' => $unitFilter,
            'from' => $from,
            'to' => $to,
            'totalUsages' => $totalUsages,
            'totalDiscount' => $totalDiscount,
            'totalFinal' => $totalFinal,
        ]);
    }
}
