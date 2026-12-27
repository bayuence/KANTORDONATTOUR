<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\Admin;
use App\Services\PresensiApiService;
use App\Services\SupabaseAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly SupabaseAuthService $supabaseAuth,
        private readonly PresensiApiService $presensiApi
    ) {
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
                'division' => $a->division_name ?: 'Head Office',
            ])
            ->all();

        $supabaseNames = $this->supabaseAuth->suggestAdminNames($q);

        $presensiDaily = $this->presensiApi->getDailyReport();
        $presensiNames = collect($presensiDaily['items'] ?? [])
            ->filter(function ($item) use ($q) {
                $role = strtolower((string) ($item['user']['role'] ?? ''));
                $name = mb_strtolower((string) ($item['user']['name'] ?? ''));

                return $role === 'admin' && str_contains($name, $q);
            })
            ->map(fn ($item) => [
                'name' => (string) $item['user']['name'],
                'division' => (string) ($item['user']['division']['name'] ?? 'Head Office'),
            ])
            ->all();

        $merged = collect(array_merge($supabaseNames, $presensiNames, $localNames))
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

        // 1. Direct verification against Supabase public."User" table (when on PostgreSQL)
        $supabaseResult = $this->supabaseAuth->attemptDirectLogin($name, $dob);
        if ($supabaseResult['status'] === 'forbidden') {
            return $this->rejectWithMessage($request, $supabaseResult['message']);
        }
        if ($supabaseResult['status'] === 'ok') {
            return $this->loginAndSyncAdmin($supabaseResult['user'], $dob, $request);
        }

        // 2. Fallback verification against Presensi API
        $apiResult = $this->presensiApi->attemptLogin($name, $dob);
        if ($apiResult['status'] === 'forbidden') {
            return $this->rejectWithMessage($request, $apiResult['message']);
        }
        if ($apiResult['status'] === 'ok') {
            return $this->loginAndSyncAdmin($apiResult['user'], $dob, $request);
        }

        // 3. Fallback verification against local admins table (kantor.admins)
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

        return $this->rejectWithMessage(
            $request,
            'Nama lengkap atau tanggal lahir tidak valid, atau akun belum terdaftar sebagai Admin.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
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
                'division_name' => $userData['division_name'] ?? 'Head Office',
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
