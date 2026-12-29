<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\Voucher;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    private const UNITS = [
        'all' => 'Semua Unit Bisnis',
        'donattour' => 'Donattour',
        'serba-baking' => 'Serba Baking',
        'ayam-goreng-bawang-putih' => 'Ayam Goreng Bawang Putih',
    ];

    public function index(Request $request): View
    {
        Voucher::ensureTableExists();

        $search = trim($request->string('q')->toString());
        $statusFilter = $request->input('status', 'all');

        $query = Voucher::query()->latest();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $all = $query->get();
        $vouchers = $statusFilter === 'all'
            ? $all
            : $all->filter(fn (Voucher $v) => $v->runtimeStatus() === $statusFilter)->values();

        return view('admin.kantor-tata-kelola.voucher.index', [
            'vouchers' => $vouchers,
            'totalVouchers' => Voucher::count(),
            'units' => self::UNITS,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Voucher::ensureTableExists();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'applicable_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'code.unique' => 'Kode voucher ini sudah digunakan.',
            'ends_at.after' => 'Waktu berakhir harus lebih besar dari waktu mulai berlaku.',
        ]);

        if ($validated['discount_type'] === 'percent' && (int) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persen maksimal 100%.'])->withInput();
        }

        Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount' => isset($validated['max_discount']) ? (int) $validated['max_discount'] : null,
            'min_purchase' => (int) ($validated['min_purchase'] ?? 0),
            'quota' => isset($validated['quota']) ? (int) $validated['quota'] : null,
            'applicable_unit' => $validated['applicable_unit'],
            'starts_at' => Carbon::parse($validated['starts_at'], 'Asia/Jakarta')->format('Y-m-d H:i:s'),
            'ends_at' => Carbon::parse($validated['ends_at'], 'Asia/Jakarta')->format('Y-m-d H:i:s'),
            'is_active' => $request->boolean('is_active', true),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
        ]);

        return back()->with('status', 'Voucher berhasil dibuat.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        Voucher::ensureTableExists();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('vouchers', 'code')->ignore($voucher->id)],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'applicable_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'code.unique' => 'Kode voucher ini sudah digunakan voucher lain.',
            'ends_at.after' => 'Waktu berakhir harus lebih besar dari waktu mulai berlaku.',
        ]);

        if ($validated['discount_type'] === 'percent' && (int) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persen maksimal 100%.']);
        }

        $voucher->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount' => isset($validated['max_discount']) ? (int) $validated['max_discount'] : null,
            'min_purchase' => (int) ($validated['min_purchase'] ?? 0),
            'quota' => isset($validated['quota']) ? (int) $validated['quota'] : null,
            'applicable_unit' => $validated['applicable_unit'],
            'starts_at' => Carbon::parse($validated['starts_at'], 'Asia/Jakarta')->format('Y-m-d H:i:s'),
            'ends_at' => Carbon::parse($validated['ends_at'], 'Asia/Jakarta')->format('Y-m-d H:i:s'),
            'is_active' => $request->boolean('is_active'),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
        ]);

        return back()->with('status', 'Voucher berhasil diperbarui.');
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        Voucher::ensureTableExists();
        $voucher->update(['is_active' => !$voucher->is_active]);

        return back()->with('status', 'Status voucher berhasil diubah.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        Voucher::ensureTableExists();
        $voucher->delete();

        return back()->with('status', 'Voucher berhasil dihapus.');
    }
}
