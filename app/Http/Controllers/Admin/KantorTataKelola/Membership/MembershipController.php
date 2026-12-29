<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\Membership;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        Member::ensureTableExists();

        $search = trim($request->string('q')->toString());

        $query = Member::query()->orderBy('name');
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
}
