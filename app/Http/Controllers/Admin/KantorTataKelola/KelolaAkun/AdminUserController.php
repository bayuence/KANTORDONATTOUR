<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\KelolaAkun;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Models\Admin;
use App\Models\Division;
use App\Models\PresensiUser;
use App\Services\PresensiDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        try {
            $photosById = PresensiUser::whereNotNull('photo')->pluck('photo', 'id');
            $divisionOptions = Division::orderBy('name')->get(['id', 'name']);
        } catch (\Throwable) {
            $photosById = collect();
            $divisionOptions = collect();
        }

        $allEmployees = collect($presensiDaily['items'] ?? [])
            ->map(function ($item) use ($localByName, $photosById) {
                $user = $item['user'] ?? [];
                $name = (string) ($user['name'] ?? '-');
                $id = $user['id'] ?? null;
                $localMatch = $localByName->get(mb_strtolower($name));
                $dob = $user['dob'] ?? ($localMatch?->dob?->format('Y-m-d'));

                return [
                    'id' => $id,
                    'name' => $name,
                    'dob' => $dob,
                    'role' => strtoupper((string) ($user['role'] ?? 'EMPLOYEE')),
                    'division' => $user['division']['name'] ?? 'Tanpa Divisi',
                    'division_id' => $user['division']['id'] ?? null,
                    'photo' => $user['photo'] ?? ($id ? $photosById->get($id) : null),
                    'present_today' => !empty($item['inRecord']),
                ];
            })
            ->sortBy(fn ($e) => mb_strtolower((string) $e['name']), SORT_NATURAL)
            ->values();

        $divisions = $allEmployees->pluck('division')->unique()->sort()->values();

        $employees = $allEmployees->filter(function ($emp) use ($search, $divisionFilter) {
            $matchSearch = $search === '' || str_contains(mb_strtolower($emp['name']), mb_strtolower($search));
            $matchDiv = $divisionFilter === '' || $emp['division'] === $divisionFilter;
            return $matchSearch && $matchDiv;
        })->values();

        return view('admin.kantor-tata-kelola.kelola-akun.index', [
            'admins' => $admins,
            'employees' => $employees,
            'totalEmployees' => $allEmployees->count(),
            'divisions' => $divisions,
            'divisionOptions' => $divisionOptions,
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

    public function storeEmployee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'dob' => ['required', 'date_format:Y-m-d'],
            'role' => ['required', 'in:employee,admin'],
            'division_id' => ['nullable', 'string', 'max:191'],
        ]);

        PresensiUser::create([
            'id' => (string) Str::uuid(),
            'name' => trim($data['name']),
            'dob' => $data['dob'],
            'role' => $data['role'],
            'divisionId' => $data['division_id'] ?: null,
            'createdAt' => now('UTC'),
        ]);

        return back()->with('success', "Akun karyawan {$data['name']} berhasil ditambahkan.");
    }

    public function updateEmployee(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'dob' => ['required', 'date_format:Y-m-d'],
            'role' => ['required', 'in:employee,admin'],
            'division_id' => ['nullable', 'string', 'max:191'],
        ]);

        $user = PresensiUser::findOrFail($id);
        $user->update([
            'name' => trim($data['name']),
            'dob' => $data['dob'],
            'role' => $data['role'],
            'divisionId' => $data['division_id'] ?: null,
        ]);

        $divisionName = $data['division_id'] ? Division::find($data['division_id'])?->name : null;
        Admin::where('external_id', $user->id)->update(array_filter([
            'name' => trim($data['name']),
            'dob' => $data['dob'],
            'role' => $data['role'],
            'division_name' => $divisionName,
        ], fn ($v) => $v !== null));

        return back()->with('success', "Data karyawan {$user->name} berhasil diperbarui.");
    }

    public function destroyEmployee(string $id, Request $request): RedirectResponse
    {
        if ($request->user()->external_id === $id) {
            return back()->with('warning', 'Tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $user = PresensiUser::findOrFail($id);
        $user->update(['role' => 'DELETED']);

        return back()->with('success', "Akun {$user->name} berhasil dihapus dari daftar aktif.");
    }
}
