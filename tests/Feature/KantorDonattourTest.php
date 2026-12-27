<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\OfficeFolder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KantorDonattourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/kantor/dashboard')->assertRedirect('/login');
    }

    public function test_seeded_admin_can_login_with_name_and_dob(): void
    {
        Http::fake([
            'presensidonattour.vercel.app/api/login' => Http::response(['message' => 'Not found'], 404),
            'presensidonattour.vercel.app/api/reports/daily*' => Http::response([
                'success' => true,
                'date' => now()->format('Y-m-d'),
                'summary' => ['totalUsers' => 10, 'totalPresent' => 8, 'totalLate' => 1, 'totalOnTime' => 7, 'totalAbsent' => 2, 'totalOvertime' => 1],
                'items' => [],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'name' => 'ence',
            'dob' => '1995-01-01',
        ]);

        $response->assertRedirect('/kantor/dashboard');
        $this->assertAuthenticated();
        $this->get('/kantor/dashboard')->assertStatus(200)->assertSee('Executive Overview');
    }

    public function test_non_admin_employee_from_presensi_api_is_rejected_with_exact_message(): void
    {
        Http::fake([
            'presensidonattour.vercel.app/api/login' => Http::response([
                'user' => [
                    'id' => 'emp-123',
                    'name' => 'budi',
                    'role' => 'employee',
                ],
            ], 200),
        ]);

        $response = $this->from('/login')->post('/login', [
            'name' => 'budi',
            'dob' => '1998-05-10',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'name' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
        ]);
        $this->assertGuest();
    }

    public function test_local_non_admin_account_is_rejected_by_middleware_and_login(): void
    {
        Http::fake([
            'presensidonattour.vercel.app/api/login' => Http::response(['message' => 'Not found'], 404),
        ]);

        $employee = Admin::create([
            'name' => 'karyawan_biasa',
            'dob' => '1999-03-15',
            'role' => 'employee',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'name' => 'karyawan_biasa',
            'dob' => '1999-03-15',
        ])->assertSessionHasErrors([
            'name' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
        ]);

        $this->actingAs($employee)
            ->get('/kantor/dashboard')
            ->assertRedirect('/login');
    }

    public function test_public_cms_api_returns_overview_payload(): void
    {
        $this->getJson('/api/public/overview')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'profile',
                    'featured_products',
                    'outlets',
                    'promos',
                    'announcements',
                ],
            ]);
    }

    public function test_admin_can_upload_and_download_office_document(): void
    {
        Storage::fake('local');
        $admin = Admin::where('name', 'ence')->firstOrFail();
        $folder = OfficeFolder::firstOrFail();

        $file = UploadedFile::fake()->create('laporan-keuangan.pdf', 120, 'application/pdf');

        $this->actingAs($admin)
            ->post('/kantor/dokumen/upload', [
                'folder_id' => $folder->id,
                'file' => $file,
            ])
            ->assertRedirect(route('admin.documents.index', ['folder' => $folder->id]));

        $this->assertDatabaseHas('office_files', [
            'folder_id' => $folder->id,
            'original_name' => 'laporan-keuangan.pdf',
        ]);

        $this->assertDatabaseHas('office_file_logs', [
            'file_name' => 'laporan-keuangan.pdf',
            'admin_name' => 'ence',
            'action' => 'upload',
        ]);
    }

    public function test_direct_supabase_user_table_allows_admin_and_rejects_non_admin(): void
    {
        $mock = $this->mock(\App\Services\SupabaseAuthService::class);
        $mock->shouldReceive('attemptDirectLogin')
            ->with('superadmin_supabase', '1990-02-02')
            ->once()
            ->andReturn([
                'status' => 'ok',
                'user' => [
                    'external_id' => 'supa-uuid-1',
                    'name' => 'superadmin_supabase',
                    'dob' => '1990-02-02',
                    'role' => 'admin',
                    'division_name' => 'Head Office',
                    'photo_url' => null,
                ],
            ]);

        $mock->shouldReceive('attemptDirectLogin')
            ->with('staff_supabase', '1999-09-09')
            ->once()
            ->andReturn([
                'status' => 'forbidden',
                'message' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
            ]);

        $this->post('/login', [
            'name' => 'superadmin_supabase',
            'dob' => '1990-02-02',
        ])->assertRedirect('/kantor/dashboard');

        $this->assertDatabaseHas('admins', [
            'external_id' => 'supa-uuid-1',
            'name' => 'superadmin_supabase',
            'role' => 'admin',
        ]);

        $this->post('/logout');

        $this->from('/login')->post('/login', [
            'name' => 'staff_supabase',
            'dob' => '1999-09-09',
        ])->assertSessionHasErrors([
            'name' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
        ]);
    }

    public function test_login_accepts_three_column_dob_and_suggests_admin_names(): void
    {
        $this->getJson('/login/suggest?q=en')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'ence', 'division' => 'IT']);

        Http::fake([
            'presensidonattour.vercel.app/api/login' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->post('/login', [
            'name' => 'ence',
            'dob_day' => '1',
            'dob_month' => '1',
            'dob_year' => '1995',
        ])->assertRedirect('/kantor/dashboard');

        $this->assertAuthenticated();
    }

    public function test_admin_user_crud_works_end_to_end(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        $this->actingAs($admin)->post('/kantor/akun', [
            'name' => 'admin_baru',
            'dob' => '1997-04-12',
            'division_name' => 'Finance',
        ])->assertRedirect();

        $created = Admin::where('name', 'admin_baru')->firstOrFail();

        $this->actingAs($admin)->put("/kantor/akun/{$created->id}", [
            'name' => 'admin_updated',
            'dob' => '1997-04-15',
            'division_name' => 'Operasional',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('admins', [
            'id' => $created->id,
            'name' => 'admin_updated',
            'division_name' => 'Operasional',
        ]);

        $this->actingAs($admin)->delete("/kantor/akun/{$created->id}")->assertRedirect();
        $this->assertDatabaseMissing('admins', ['id' => $created->id]);
    }
}
