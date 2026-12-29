<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\Membership;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberReward;
use App\Models\MemberTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public const UNITS = [
        'donattour' => 'Donattour',
        'serba-baking' => 'Serba Baking',
        'ayam-goreng-bawang-putih' => 'Ayam Goreng Bawang Putih',
    ];

    public function index(Request $request): View
    {
        MemberTransaction::ensureTableExists();

        $search = trim($request->string('q')->toString());

        $query = Member::query()
            ->withCount('transactions')
            ->withSum('transactions', 'amount')
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return view('admin.kantor-tata-kelola.membership.index', [
            'members' => $query->get(),
            'totalMembers' => Member::count(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Member::ensureTableExists();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'unique:members,phone'],
        ], [
            'phone.unique' => 'Nomor HP ini sudah terdaftar sebagai member.',
        ]);

        Member::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ]);

        return back()->with('status', 'Member baru berhasil ditambahkan.');
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        Member::ensureTableExists();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('members', 'phone')->ignore($member->id)],
        ], [
            'phone.unique' => 'Nomor HP ini sudah dipakai member lain.',
        ]);

        $member->update([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ]);

        return back()->with('status', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        Member::ensureTableExists();
        $member->delete();

        return back()->with('status', 'Member berhasil dihapus.');
    }

    public function riwayat(Request $request): View
    {
        MemberTransaction::ensureTableExists();

        $memberId = $request->integer('member_id') ?: null;
        $unit = (string) $request->input('unit', 'all');
        $startDate = (string) $request->input('start_date', '');
        $endDate = (string) $request->input('end_date', '');

        $query = MemberTransaction::with('member')->latest('transacted_at');

        if ($memberId) {
            $query->where('member_id', $memberId);
        }
        if (isset(self::UNITS[$unit])) {
            $query->where('business_unit', $unit);
        }
        if ($startDate !== '') {
            $query->where('transacted_at', '>=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('transacted_at', '<=', $endDate . ' 23:59:59');
        }

        $transactions = $query->limit(250)->get();

        return view('admin.kantor-tata-kelola.membership.riwayat', [
            'transactions' => $transactions,
            'members' => Member::orderBy('name')->get(),
            'units' => self::UNITS,
            'memberId' => $memberId,
            'unit' => $unit,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalSpent' => $transactions->sum('amount'),
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        MemberTransaction::ensureTableExists();

        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'business_unit' => ['required', 'in:' . implode(',', array_keys(self::UNITS))],
            'order_ref' => ['nullable', 'string', 'max:80'],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:300'],
            'transacted_at' => ['nullable', 'date'],
        ]);

        $amount = (int) $validated['amount'];

        MemberTransaction::create([
            'member_id' => (int) $validated['member_id'],
            'business_unit' => $validated['business_unit'],
            'order_ref' => trim((string) ($validated['order_ref'] ?? '')) ?: null,
            'amount' => $amount,
            'points_earned' => 0,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'transacted_at' => !empty($validated['transacted_at'])
                ? Carbon::parse($validated['transacted_at'], 'Asia/Jakarta')->format('Y-m-d H:i:s')
                : Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        return back()->with('status', 'Transaksi member berhasil dicatat.');
    }

    public function destroyTransaction(MemberTransaction $transaction): RedirectResponse
    {
        MemberTransaction::ensureTableExists();
        $transaction->delete();

        return back()->with('status', 'Riwayat transaksi member berhasil dihapus.');
    }

    public function reward(): View
    {
        MemberReward::ensureTableExists();

        $rewards = MemberReward::query()
            ->orderByDesc('is_active')
            ->orderBy('min_transactions')
            ->orderBy('min_spent')
            ->get();

        return view('admin.kantor-tata-kelola.membership.reward', [
            'rewards' => $rewards,
            'units' => self::UNITS,
        ]);
    }

    private function extractRewardItems(Request $request): array
    {
        $items = collect($request->input('reward_items', []))
            ->map(fn ($item) => is_string($item) ? trim($item) : '')
            ->filter(fn ($item) => $item !== '')
            ->values()
            ->all();

        if (count($items) === 0 && filled($request->input('reward_name'))) {
            $items = [trim((string) $request->input('reward_name'))];
        }

        return $items;
    }

    public function storeReward(Request $request): RedirectResponse
    {
        MemberReward::ensureTableExists();

        $validated = $request->validate([
            'min_transactions' => ['nullable', 'integer', 'min:0'],
            'min_spent' => ['nullable', 'integer', 'min:0'],
            'reward_name' => ['nullable', 'string', 'max:150'],
            'reward_items' => ['nullable', 'array'],
            'reward_items.*' => ['nullable', 'string', 'max:150'],
            'business_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $minTx = (int) ($validated['min_transactions'] ?? 0);
        $minSpent = (int) ($validated['min_spent'] ?? 0);
        $items = $this->extractRewardItems($request);

        if ($minTx <= 0 && $minSpent <= 0) {
            return back()->withErrors(['min_transactions' => 'Isi minimal transaksi atau minimal total belanja lebih dari 0.'])->withInput();
        }

        if (count($items) === 0) {
            return back()->withErrors(['reward_items' => 'Minimal isi 1 menu hadiah.'])->withInput();
        }

        MemberReward::create([
            'min_transactions' => $minTx,
            'min_spent' => $minSpent,
            'reward_name' => mb_strimwidth(implode(' + ', $items), 0, 150, '...'),
            'reward_items' => $items,
            'business_unit' => $validated['business_unit'],
            'description' => null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Aturan reward member berhasil ditambahkan.');
    }

    public function updateReward(Request $request, MemberReward $reward): RedirectResponse
    {
        MemberReward::ensureTableExists();

        $validated = $request->validate([
            'min_transactions' => ['nullable', 'integer', 'min:0'],
            'min_spent' => ['nullable', 'integer', 'min:0'],
            'reward_name' => ['nullable', 'string', 'max:150'],
            'reward_items' => ['nullable', 'array'],
            'reward_items.*' => ['nullable', 'string', 'max:150'],
            'business_unit' => ['required', 'in:all,donattour,serba-baking,ayam-goreng-bawang-putih'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $minTx = (int) ($validated['min_transactions'] ?? 0);
        $minSpent = (int) ($validated['min_spent'] ?? 0);
        $items = $this->extractRewardItems($request);

        if ($minTx <= 0 && $minSpent <= 0) {
            return back()->withErrors(['min_transactions' => 'Isi minimal transaksi atau minimal total belanja lebih dari 0.'])->withInput();
        }

        if (count($items) === 0) {
            return back()->withErrors(['reward_items' => 'Minimal isi 1 menu hadiah.'])->withInput();
        }

        $reward->update([
            'min_transactions' => $minTx,
            'min_spent' => $minSpent,
            'reward_name' => mb_strimwidth(implode(' + ', $items), 0, 150, '...'),
            'reward_items' => $items,
            'business_unit' => $validated['business_unit'],
            'description' => null,
            'is_active' => $request->boolean('is_active', false),
        ]);

        return back()->with('status', 'Aturan reward member berhasil diperbarui.');
    }

    public function toggleReward(MemberReward $reward): RedirectResponse
    {
        MemberReward::ensureTableExists();
        $reward->update(['is_active' => !$reward->is_active]);

        return back()->with('status', 'Status aturan reward berhasil diperbarui.');
    }

    public function destroyReward(MemberReward $reward): RedirectResponse
    {
        MemberReward::ensureTableExists();
        $reward->delete();

        return back()->with('status', 'Aturan reward member berhasil dihapus.');
    }
}
