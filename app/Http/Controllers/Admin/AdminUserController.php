<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'admins' => Admin::orderBy('name')->get(),
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Admin::create([
            'name' => $data['name'],
            'dob' => $data['dob'],
            'role' => 'admin',
            'division_name' => $data['division_name'] ?? 'Head Office',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Akun Admin baru berhasil ditambahkan.');
    }

    public function toggleStatus(Admin $admin, Request $request): RedirectResponse
    {
        if ($admin->id === $request->user()->id) {
            return back()->with('warning', 'Tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.');
        }

        $admin->update(['is_active' => !$admin->is_active]);

        return back()->with('success', "Status akun {$admin->name} berhasil diperbarui.");
    }
}
