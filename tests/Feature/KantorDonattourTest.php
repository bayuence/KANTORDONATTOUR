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
            $table->string('phone')->nullable();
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
            'name' => 'Karyawan Gagal',
            'dob' => '2000-07-20',
            'phone' => '0211234567',
            'role' => 'employee',
            'division_id' => 'div-prod',
        ])->assertSessionHasErrors('phone');

        $this->actingAs($admin)->post('/kantor/akun/karyawan', [
            'name' => 'Karyawan Baru',
            'dob' => '2000-07-20',
            'phone' => '081234567890',
            'role' => 'employee',
            'division_id' => 'div-prod',
        ])->assertRedirect();

        $created = PresensiUser::where('name', 'Karyawan Baru')->firstOrFail();
        $this->assertSame('employee', $created->role);
        $this->assertSame('081234567890', $created->phone);

        $this->actingAs($admin)->put("/kantor/akun/karyawan/{$created->id}", [
            'name' => 'Karyawan Edited',
            'dob' => '2000-07-21',
            'phone' => '089876543210',
            'role' => 'admin',
            'division_id' => 'div-prod',
        ])->assertRedirect();

        $created->refresh();
        $this->assertSame('Karyawan Edited', $created->name);
        $this->assertSame('admin', $created->role);
        $this->assertSame('089876543210', $created->phone);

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

        // Record purchase via Riwayat Transaksi (Rp 50.000 -> 5 poin)
        $this->actingAs($admin)->get('/kantor/membership/riwayat')->assertOk();
        $this->actingAs($admin)->post('/kantor/membership/riwayat', [
            'member_id' => $member->id,
            'business_unit' => 'donattour',
            'order_ref' => '#INV-001',
            'amount' => 50000,
            'notes' => '2 Box Donat',
        ])->assertRedirect();

        $this->actingAs($admin)->get('/kantor/membership')
            ->assertOk()
            ->assertSee('Rp 50.000');

        // API lookup & transaction recording for Kasir apps
        config()->set('kantordonattour.deploy_hook_token', 'test-kasir-token');
        $this->withToken('test-kasir-token')
            ->getJson('/api/membership/lookup?phone=081299998888')
            ->assertOk()
            ->assertJsonPath('member.total_visits', 1)
            ->assertJsonPath('member.total_spent', 50000);

        $this->withToken('test-kasir-token')
            ->postJson('/api/membership/transactions', [
                'phone' => '081299998888',
                'business_unit' => 'ayam-goreng-bawang-putih',
                'amount' => 30000,
                'order_ref' => '#AYAM-09',
            ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true);

        $this->actingAs($admin)->delete("/kantor/membership/{$member->id}")->assertRedirect();
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_voucher_crud_and_schedule_works_end_to_end(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        $this->actingAs($admin)->get('/kantor/voucher')->assertOk();

        $this->actingAs($admin)->post('/kantor/voucher', [
            'code' => 'akhirtahun2026',
            'name' => 'Promo Akhir Tahun',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'max_discount' => 50000,
            'min_purchase' => 100000,
            'quota' => 200,
            'applicable_unit' => 'all',
            'starts_at' => '2026-12-29T00:00',
            'ends_at' => '2026-12-31T23:59',
            'is_active' => 1,
            'description' => 'Diskon khusus akhir tahun',
        ])->assertRedirect();

        $voucher = \App\Models\Voucher::where('code', 'AKHIRTAHUN2026')->firstOrFail();
        $this->assertSame('Promo Akhir Tahun', $voucher->name);
        $this->assertSame(20, $voucher->discount_value);

        $this->actingAs($admin)->patch("/kantor/voucher/{$voucher->id}/toggle")->assertRedirect();
        $this->assertFalse($voucher->fresh()->is_active);

        $this->actingAs($admin)->put("/kantor/voucher/{$voucher->id}", [
            'code' => 'AKHIRTAHUN2026',
            'name' => 'Promo Akhir Tahun Updated',
            'discount_type' => 'fixed',
            'discount_value' => 15000,
            'min_purchase' => 50000,
            'applicable_unit' => 'donattour',
            'starts_at' => '2026-12-29T08:00',
            'ends_at' => '2027-01-02T22:00',
            'is_active' => 1,
        ])->assertRedirect();

        $voucher->refresh();
        $this->assertSame('Promo Akhir Tahun Updated', $voucher->name);
        $this->assertSame('fixed', $voucher->discount_type);
        $this->assertSame(15000, $voucher->discount_value);

        $this->actingAs($admin)->delete("/kantor/voucher/{$voucher->id}")->assertRedirect();
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_serba_baking_15_admin_submenus_render_embed_iframe(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        foreach (\App\Http\Controllers\Admin\SubBisnis\SerbaBaking\SerbaBakingController::TABS as $tab => $label) {
            $this->actingAs($admin)
                ->get("/kantor/serba-baking/{$tab}")
                ->assertOk()
                ->assertSee($label)
                ->assertSee("tab={$tab}")
                ->assertSee('sso_name=ence')
                ->assertSee('sso_role=admin');
        }
    }

    public function test_member_reward_crud_and_toggle_works(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        $this->actingAs($admin)
            ->get('/kantor/membership/reward')
            ->assertOk()
            ->assertSee('Atur Reward Member');

        $this->actingAs($admin)->post('/kantor/membership/reward', [
            'min_transactions' => 5,
            'min_spent' => 250000,
            'reward_items' => ['Gratis 1 Box Donat Isi 6', 'Gratis Es Teh Manis'],
            'business_unit' => 'donattour',
            'is_active' => 1,
        ])->assertRedirect();

        $reward = \App\Models\MemberReward::where('reward_name', 'Gratis 1 Box Donat Isi 6 + Gratis Es Teh Manis')->firstOrFail();
        $this->assertSame(5, $reward->min_transactions);
        $this->assertSame(250000, $reward->min_spent);
        $this->assertSame(['Gratis 1 Box Donat Isi 6', 'Gratis Es Teh Manis'], $reward->reward_items);
        $this->assertTrue($reward->is_active);

        $this->actingAs($admin)->patch("/kantor/membership/reward/{$reward->id}/toggle")->assertRedirect();
        $this->assertFalse($reward->fresh()->is_active);

        $this->actingAs($admin)->put("/kantor/membership/reward/{$reward->id}", [
            'min_transactions' => 10,
            'min_spent' => 500000,
            'reward_items' => ['Gratis 1 Box Donat Isi 12'],
            'business_unit' => 'all',
            'is_active' => 1,
        ])->assertRedirect();

        $reward->refresh();
        $this->assertSame(10, $reward->min_transactions);
        $this->assertSame(500000, $reward->min_spent);
        $this->assertSame(['Gratis 1 Box Donat Isi 12'], $reward->reward_items);
        $this->assertSame('Gratis 1 Box Donat Isi 12', $reward->reward_name);
        $this->assertTrue($reward->is_active);

        $this->actingAs($admin)->delete("/kantor/membership/reward/{$reward->id}")->assertRedirect();
        $this->assertDatabaseMissing('member_rewards', ['id' => $reward->id]);
    }

    public function test_voucher_aktif_riwayat_and_kasir_apis_work(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();

        $voucher = \App\Models\Voucher::create([
            'code' => 'MITARASA10',
            'name' => 'Diskon Ayam 10%',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 20000,
            'min_purchase' => 25000,
            'quota' => 50,
            'applicable_unit' => 'ayam-goreng-bawang-putih',
            'starts_at' => now('Asia/Jakarta')->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d H:i:s'),
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/kantor/voucher/aktif')
            ->assertOk()
            ->assertSee('MITARASA10')
            ->assertSee('Diskon Ayam 10%');

        $token = 'test-bridge-secret';
        config([
            'kantordonattour.deploy_hook_token' => $token,
            'kantordonattour.presensi_bridge_secret' => $token,
        ]);

        $this->withToken($token)
            ->getJson('/api/voucher/check?code=MITARASA10&unit=ayam-goreng-bawang-putih&subtotal=50000')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('discount_amount', 5000)
            ->assertJsonPath('final_total', 45000);

        $this->withToken($token)
            ->postJson('/api/voucher/redeem', [
                'code' => 'MITARASA10',
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-001',
                'customer_name' => 'Budi',
                'subtotal' => 50000,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('discount_amount', 5000)
            ->assertJsonPath('remaining_quota', 49);

        $this->assertSame(1, $voucher->fresh()->used_count);

        $this->actingAs($admin)
            ->get('/kantor/voucher/riwayat')
            ->assertOk()
            ->assertSee('MITARASA10')
            ->assertSee('AGM-001')
            ->assertSee('Budi');

        $this->withToken($token)
            ->postJson('/api/membership/transactions', [
                'phone' => '081234567899',
                'name' => 'Budi',
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-001',
                'amount' => 45000,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('member_transactions', ['order_ref' => 'AGM-001']);

        $this->withToken($token)
            ->deleteJson('/api/membership/transactions', [
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-001',
            ])
            ->assertOk()
            ->assertJsonPath('deleted', 1);

        $this->assertDatabaseMissing('member_transactions', ['order_ref' => 'AGM-001']);

        $this->withToken($token)
            ->deleteJson('/api/voucher/redeem', [
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-001',
            ])
            ->assertOk()
            ->assertJsonPath('deleted', 1);

        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertDatabaseMissing('voucher_usages', ['order_ref' => 'AGM-001']);
    }

    public function test_kantor_bridge_requires_bearer_token_and_executes_query(): void
    {
        $token = 'test-bridge-secret';
        config(['kantordonattour.presensi_bridge_secret' => $token]);

        $this->getJson('/api/kantor-bridge/health')->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/kantor-bridge/health')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($token)
            ->postJson('/api/kantor-bridge/query', [
                'sql' => 'SELECT name FROM admins WHERE name = ?',
                'params' => ['ence'],
                'mode' => 'select',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('rows.0.name', 'ence');
    }

    public function test_employee_discount_crud_and_kasir_apis_work(): void
    {
        $admin = Admin::where('name', 'ence')->firstOrFail();
        Division::create(['id' => 'div-kasir', 'name' => 'Kasir']);
        PresensiUser::create([
            'id' => 'emp-pegawai-1',
            'name' => 'Siti Pegawai',
            'phone' => '081234567890',
            'role' => 'employee',
            'divisionId' => 'div-kasir',
        ]);

        $this->actingAs($admin)
            ->get('/kantor/voucher/diskon-pegawai')
            ->assertOk()
            ->assertSee('Tambah Diskon Pegawai');

        $this->actingAs($admin)->post('/kantor/voucher/diskon-pegawai', [
            'name' => 'Diskon Pegawai 20%',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'applicable_unit' => 'ayam-goreng-bawang-putih',
            'is_active' => 1,
        ])->assertRedirect();

        $rule = \App\Models\EmployeeDiscount::where('name', 'Diskon Pegawai 20%')->firstOrFail();
        $this->assertTrue($rule->is_active);

        $token = 'test-bridge-secret';
        config([
            'kantordonattour.deploy_hook_token' => $token,
            'kantordonattour.presensi_bridge_secret' => $token,
        ]);

        $this->withToken($token)
            ->getJson('/api/employee-discount/check?phone=089999999999&unit=ayam-goreng-bawang-putih&subtotal=50000')
            ->assertNotFound();

        $this->withToken($token)
            ->getJson('/api/employee-discount/check?phone=081234567890&unit=ayam-goreng-bawang-putih&subtotal=50000')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('employee.name', 'Siti Pegawai')
            ->assertJsonPath('discount_amount', 10000)
            ->assertJsonPath('final_total', 40000);

        $this->withToken($token)
            ->postJson('/api/employee-discount/redeem', [
                'phone' => '081234567890',
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-PEG-001',
                'subtotal' => 50000,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('discount_amount', 10000);

        $this->actingAs($admin)
            ->get('/kantor/voucher/riwayat-diskon-pegawai')
            ->assertOk()
            ->assertSee('Siti Pegawai')
            ->assertSee('AGM-PEG-001');

        $this->withToken($token)
            ->deleteJson('/api/employee-discount/redeem', [
                'business_unit' => 'ayam-goreng-bawang-putih',
                'order_ref' => 'AGM-PEG-001',
            ])
            ->assertOk()
            ->assertJsonPath('deleted', 1);

        $this->assertDatabaseMissing('employee_discount_usages', ['order_ref' => 'AGM-PEG-001']);
    }
}
