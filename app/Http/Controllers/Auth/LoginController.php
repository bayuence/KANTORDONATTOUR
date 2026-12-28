<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\Admin;
use App\Services\PresensiDatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiDb)
    {
    }

    public function suggestNames(Request $request): JsonResponse
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));

        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $localNames = Admin::where('is_active', true)
            ->whereRaw('LOWER(role) = ?', ['admin'])
            ->whereRaw('LOWER(name) LIKE ?', ["%{$q}%"])
            ->orderBy('name')
            ->limit(6)
            ->get(['name', 'division_name'])
            ->map(fn ($a) => [
                'name' => $a->name,
                'division' => $a->division_name ?: 'IT',
            ])
            ->all();

        $supabaseNames = $this->presensiDb->suggestAdminNames($q);

        $merged = collect(array_merge($supabaseNames, $localNames))
            ->unique(fn ($item) => mb_strtolower($item['name']))
            ->values()
            ->take(6)
            ->all();

        return response()->json($merged);
    }

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $name = trim($request->validated('name'));
        $dob = $request->validated('dob');

        // 1. Fast-path: check local admins table first (<5ms)
        $localAdmin = Admin::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->whereDate('dob', $dob)
            ->first();

        if ($localAdmin) {
            if (strtolower((string) $localAdmin->role) !== 'admin') {
                return $this->rejectWithMessage($request, 'Akses ditolak. Web Kantor hanya untuk akun Admin.');
            }

            if (!$localAdmin->is_active) {
                return $this->rejectWithMessage($request, 'Akun Admin Anda sedang dinonaktifkan. Hubungi Head Office.');
            }

            $localAdmin->update(['last_login_at' => now()]);
            Auth::login($localAdmin, true);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        // 2. Direct verification against Supabase "User" table via Eloquent ORM
        $dbResult = $this->presensiDb->attemptLogin($name, $dob);
        if ($dbResult['status'] === 'forbidden') {
            return $this->rejectWithMessage($request, $dbResult['message']);
        }
        if ($dbResult['status'] === 'ok') {
            return $this->loginAndSyncAdmin($dbResult['user'], $dob, $request);
        }

        return $this->rejectWithMessage(
            $request,
            'Nama lengkap atau tanggal lahir tidak valid, atau akun belum terdaftar sebagai Admin.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        Auth::logout();

        if ($userId && config('session.driver') === 'database') {
            try {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $userId)
                    ->delete();
            } catch (\Throwable) {
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari Web Kantor.');
    }

    private function loginAndSyncAdmin(array $userData, string $dob, Request $request): RedirectResponse
    {
        $admin = Admin::updateOrCreate(
            ['name' => $userData['name']],
            [
                'external_id' => $userData['external_id'] ?? null,
                'dob' => $dob,
                'role' => 'admin',
                'division_name' => $userData['division_name'] ?? 'IT',
                'photo_url' => $userData['photo_url'] ?? null,
                'is_active' => true,
                'last_login_at' => now(),
            ]
        );

        Auth::login($admin, true);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    private function rejectWithMessage(AdminLoginRequest $request, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only('name', 'dob', 'dob_day', 'dob_month', 'dob_year'))
            ->withErrors(['name' => $message]);
    }
}
