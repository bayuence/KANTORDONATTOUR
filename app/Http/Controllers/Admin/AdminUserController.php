<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Models\Admin;
use App\Services\PresensiDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiApi)
    {
    }

    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $divisionFilter = trim($request->string('division')->toString());

        $admins = Admin::orderBy('name')->get();
        $localByName = $admins->keyBy(fn ($a) => mb_strtolower($a->name));

        $presensiDaily = $this->presensiApi->getDailyReport();
        $allEmployees = collect($presensiDaily['items'] ?? [])
            ->map(function ($item) use ($localByName) {
                $user = $item['user'] ?? [];
                $name = (string) ($user['name'] ?? '-');
                $localMatch = $localByName->get(mb_strtolower($name));
                $dob = $user['dob'] ?? ($localMatch?->dob?->format('Y-m-d'));

                return [
                    'id' => $user['id'] ?? null,
                    'name' => $name,
                    'dob' => $dob,
                    'role' => strtoupper((string) ($user['role'] ?? 'EMPLOYEE')),
                    'division' => $user['division']['name'] ?? 'Tanpa Divisi',
                    'photo' => $user['photo'] ?? null,
                    'present_today' => !empty($item['inRecord']),
                ];
            })
            ->sortBy('name')
            ->values();

        $divisions = $allEmployees->pluck('division')->unique()->sort()->values();

        $employees = $allEmployees->filter(function ($emp) use ($search, $divisionFilter) {
            $matchSearch = $search === '' || str_contains(mb_strtolower($emp['name']), mb_strtolower($search));
            $matchDiv = $divisionFilter === '' || $emp['division'] === $divisionFilter;
            return $matchSearch && $matchDiv;
        })->values();

        return view('admin.users.index', [
            'admins' => $admins,
            'employees' => $employees,
            'totalEmployees' => $allEmployees->count(),
            'divisions' => $divisions,
            'search' => $search,
            'selectedDivision' => $divisionFilter,
            'presensiOnline' => $presensiDaily['ok'] ?? false,
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Admin::create([
            'name' => $data['name'],
            'dob' => $data['dob'],
            'role' => 'admin',
            'division_name' => $data['division_name'] ?? 'IT',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Akun Admin baru berhasil ditambahkan.');
    }

    public function update(UpdateAdminUserRequest $request, Admin $admin): RedirectResponse
    {
        $data = $request->validated();
        $admin->update([
            'name' => $data['name'],
            'dob' => $data['dob'],
            'division_name' => $data['division_name'] ?? $admin->division_name,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', "Data akun {$admin->name} berhasil diperbarui.");
    }

    public function toggleStatus(Admin $admin, Request $request): RedirectResponse
    {
        if ($admin->id === $request->user()->id) {
            return back()->with('warning', 'Tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.');
        }

        $admin->update(['is_active' => !$admin->is_active]);

        return back()->with('success', "Status akun {$admin->name} berhasil diperbarui.");
    }

    public function destroy(Admin $admin, Request $request): RedirectResponse
    {
        if ($admin->id === $request->user()->id) {
            return back()->with('warning', 'Tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $name = $admin->name;
        $admin->delete();

        return back()->with('success', "Akun {$name} berhasil dihapus.");
    }
}
