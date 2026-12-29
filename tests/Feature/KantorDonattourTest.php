<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Division;
use App\Models\OfficeFolder;
use App\Models\PresensiUser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KantorDonattourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config([
            'kantordonattour.presensi_db_connection' => 'pgsql',
            'database.connections.pgsql' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('pgsql');

        $schema = Schema::connection('pgsql');
        $schema->create('Division', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
        });
        $schema->create('User', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('role')->default('employee');
            $table->string('dob')->nullable();
            $table->text('photo')->nullable();
            $table->string('divisionId')->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();
        });
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/kantor/dashboard')->assertRedirect('/login');
    }

    public function test_seeded_admin_can_login_with_name_and_dob(): void
    {
        $response = $this->post('/login', [
            'name' => 'ence',
            'dob' => '1995-01-01',
        ]);

        $response->assertRedirect('/kantor/dashboard');
        $this->assertAuthenticated();
        $this->get('/kantor/dashboard')->assertStatus(200)->assertSee('Executive Overview');
    }

    public function test_non_admin_employee_from_supabase_is_rejected_with_exact_message(): void
    {
        PresensiUser::create([
            'id' => 'emp-123',
            'name' => 'budi',
            'role' => 'employee',
            'dob' => '1998-05-10',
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
        Division::create([
            'id' => 'div-ho',
            'name' => 'Head Office',
        ]);

        PresensiUser::create([
            'id' => 'supa-uuid-1',
            'name' => 'superadmin_supabase',
            'dob' => '1990-02-02',
            'role' => 'admin',
            'divisionId' => 'div-ho',
        ]);

        PresensiUser::create([
            'id' => 'supa-uuid-2',
            'name' => 'staff_supabase',
            'dob' => '1999-09-09',
            'role' => 'employee',
            'divisionId' => 'div-ho',
        ]);

        $this->post('/login', [
            'name' => 'superadmin_supabase',
            'dob' => '1990-02-02',
        ])->assertRedirect('/kantor/dashboard');

        $this->assertDatabaseHas('admins', [
            'external_id' => 'supa-uuid-1',
            'name' => 'superadmin_supabase',
            'role' => 'admin',
            'division_name' => 'Head Office',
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
            ->assertJsonFragment(['name' => 'ence', 'division' => config('kantordonattour.default_admin.division')]);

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

    public function test_employee_crud_works_end_to_end(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();
        Division::create(['id' => 'div-prod', 'name' => 'Produksi']);

        $this->actingAs($admin)->post('/kantor/akun/karyawan', [
            'name' => 'Karyawan Baru',
            'dob' => '2000-07-20',
            'role' => 'employee',
            'division_id' => 'div-prod',
        ])->assertRedirect();

        $created = PresensiUser::where('name', 'Karyawan Baru')->firstOrFail();
        $this->assertSame('employee', $created->role);

        $this->actingAs($admin)->put("/kantor/akun/karyawan/{$created->id}", [
            'name' => 'Karyawan Edited',
            'dob' => '2000-07-21',
            'role' => 'admin',
            'division_id' => 'div-prod',
        ])->assertRedirect();

        $created->refresh();
        $this->assertSame('Karyawan Edited', $created->name);
        $this->assertSame('admin', $created->role);

        $this->actingAs($admin)->delete("/kantor/akun/karyawan/{$created->id}")->assertRedirect();
        $this->assertSame('DELETED', $created->fresh()->role);
    }

    public function test_membership_crud_works_end_to_end(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        $this->actingAs($admin)->get('/kantor/membership')->assertOk();

        $this->actingAs($admin)->post('/kantor/membership', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ])->assertRedirect();

        $member = \App\Models\Member::where('phone', '081234567890')->firstOrFail();
        $this->assertSame('Budi Santoso', $member->name);

        $this->actingAs($admin)->get('/kantor/membership?q=Budi')
            ->assertOk()
            ->assertSee('081234567890');

        $this->actingAs($admin)->put("/kantor/membership/{$member->id}", [
            'name' => 'Budi Updated',
            'phone' => '081299998888',
        ])->assertRedirect();

        $member->refresh();
        $this->assertSame('Budi Updated', $member->name);
        $this->assertSame('081299998888', $member->phone);

        $this->actingAs($admin)->delete("/kantor/membership/{$member->id}")->assertRedirect();
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }
}
