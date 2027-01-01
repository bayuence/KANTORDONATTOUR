<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Location;
use App\Models\PresensiUser;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(): View
    {
        $users = PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name', 'dob', 'phone', 'role', 'divisionId']);

        $divisions = Division::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $shifts = Shift::with(['division', 'location'])->orderBy('name')->get();

        return view('admin.sub-bisnis.kehadiran.master', [
            'users' => $users,
            'divisions' => $divisions,
            'locations' => $locations,
            'shifts' => $shifts,
        ]);
    }

    public function storeDivision(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        Division::create(['id' => (string) Str::uuid(), 'name' => trim($data['name'])]);

        return back()->with('success', "Divisi {$data['name']} berhasil ditambahkan.");
    }

    public function updateDivision(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        Division::findOrFail($id)->update(['name' => trim($data['name'])]);

        return back()->with('success', 'Data divisi berhasil diperbarui.');
    }

    public function destroyDivision(string $id): RedirectResponse
    {
        Division::where('id', $id)->delete();

        return back()->with('success', 'Divisi berhasil dihapus.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'radius' => ['required', 'integer', 'min:10', 'max:50000'],
        ]);

        Location::create([
            'id' => (string) Str::uuid(),
            'name' => trim($data['name']),
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'radius' => (int) $data['radius'],
            'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        return back()->with('success', "Lokasi {$data['name']} berhasil ditambahkan.");
    }

    public function updateLocation(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'radius' => ['required', 'integer', 'min:10', 'max:50000'],
        ]);

        Location::findOrFail($id)->update([
            'name' => trim($data['name']),
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'radius' => (int) $data['radius'],
        ]);

        return back()->with('success', 'Data lokasi berhasil diperbarui.');
    }

    public function destroyLocation(string $id): RedirectResponse
    {
        Location::where('id', $id)->delete();

        return back()->with('success', 'Lokasi berhasil dihapus.');
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'check_in_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'check_out_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'division_id' => ['nullable', 'string'],
            'location_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Shift::create([
            'id' => (string) Str::uuid(),
            'name' => trim($data['name']),
            'checkInTime' => $data['check_in_time'],
            'checkOutTime' => $data['check_out_time'],
            'divisionId' => $data['division_id'] ?: null,
            'locationId' => $data['location_id'] ?: null,
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Shift {$data['name']} berhasil ditambahkan.");
    }

    public function updateShift(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'check_in_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'check_out_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'division_id' => ['nullable', 'string'],
            'location_id' => ['nullable', 'string'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Shift::findOrFail($id)->update([
            'name' => trim($data['name']),
            'checkInTime' => $data['check_in_time'],
            'checkOutTime' => $data['check_out_time'],
            'divisionId' => $data['division_id'] ?: null,
            'locationId' => $data['location_id'] ?: null,
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Data shift berhasil diperbarui.');
    }

    public function destroyShift(string $id): RedirectResponse
    {
        Shift::where('id', $id)->delete();

        return back()->with('success', 'Shift berhasil dihapus.');
    }
}
