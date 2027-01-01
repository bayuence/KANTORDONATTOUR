<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\FeeSettings;
use App\Models\KontenRecord;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\Overtime;
use App\Models\PresensiUser;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\ShiftChangeRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PresensiAdminSubmenusTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = Admin::where('name', 'ence')->firstOrFail();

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
        $schema->create('Location', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->double('latitude')->default(0);
            $table->double('longitude')->default(0);
            $table->integer('radius')->default(100);
            $table->timestamp('createdAt')->nullable();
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
        $schema->create('Shift', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('checkInTime');
            $table->string('checkOutTime');
            $table->string('divisionId')->nullable();
            $table->string('locationId')->nullable();
        });
        $schema->create('Schedule', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('shiftId');
            $table->string('date');
            $table->timestamp('createdAt')->nullable();
        });
        $schema->create('ShiftChangeRequest', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('currentShiftId')->nullable();
            $table->string('newShiftId');
            $table->string('requestDate');
            $table->text('reason')->nullable();
            $table->string('status')->default('pending');
            $table->text('adminNote')->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();
        });
        $schema->create('Attendance', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('type');
            $table->text('location')->nullable();
            $table->text('photo')->nullable();
            $table->timestamp('timestamp');
        });
        $schema->create('Overtime', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('date');
            $table->text('note')->nullable();
            $table->string('status')->default('pending');
            $table->integer('durationMinutes')->default(0);
            $table->string('checkOutTime')->nullable();
            $table->string('shiftCheckOut')->nullable();
            $table->timestamp('createdAt')->nullable();
        });
        $schema->create('LeaveRequest', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('requestDate');
            $table->text('reason')->nullable();
            $table->text('photo')->nullable();
            $table->string('status')->default('pending');
            $table->text('adminNote')->nullable();
            $table->string('type')->default('izin');
            $table->string('approvedBy')->nullable();
            $table->timestamp('createdAt')->nullable();
            $table->timestamp('updatedAt')->nullable();
        });
        $schema->create('KontenRecord', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('tanggal');
            $table->string('platform')->default('TikTok');
            $table->string('jenis')->default('VIDEO');
            $table->string('link')->nullable();
            $table->integer('feeKonten')->default(0);
            $table->boolean('isFyp')->default(false);
            $table->integer('views')->default(0);
            $table->integer('feeFyp')->default(0);
            $table->integer('totalFee')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamp('createdAt')->nullable();
        });
        $schema->create('FeeSettings', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('feeVideo')->default(15000);
            $table->integer('feeFoto')->default(5000);
            $table->integer('fypRatePerView')->default(50000);
            $table->integer('fypMinViews')->default(10000);
            $table->timestamp('updatedAt')->nullable();
        });
    }

    public function test_all_10_kehadiran_submenus_render_successfully(): void
    {
        $routes = [
            '/kantor/presensi',
            '/kantor/presensi/suntik',
            '/kantor/presensi/laporan-harian',
            '/kantor/presensi/rekap-bulanan',
            '/kantor/presensi/jadwal',
            '/kantor/presensi/izin',
            '/kantor/presensi/lembur',
            '/kantor/presensi/foto',
            '/kantor/presensi/konten',
            '/kantor/presensi/master',
            '/kantor/presensi/laporkan-kehadiran-kantor',
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->admin)->get($url)->assertStatus(200);
        }
    }

    public function test_suntik_presensi_creates_attendance_and_syncs_schedule(): void
    {
        Division::create(['id' => 'd1', 'name' => 'Produksi']);
        Location::create(['id' => 'l1', 'name' => 'Lodan', 'latitude' => -7.1, 'longitude' => 112.7, 'radius' => 100]);
        Shift::create(['id' => 's1', 'name' => 'Pagi', 'checkInTime' => '08:00', 'checkOutTime' => '17:00', 'divisionId' => 'd1', 'locationId' => 'l1']);
        PresensiUser::create(['id' => 'u1', 'name' => 'Eva', 'role' => 'employee', 'divisionId' => 'd1']);

        $this->actingAs($this->admin)->post('/kantor/presensi/suntik', [
            'user_id' => 'u1',
            'date' => '2026-12-28',
            'shift_id' => 's1',
            'mode' => 'both',
            'in_time' => '08:00:00',
            'out_time' => '17:00:00',
        ])->assertRedirect();

        $this->assertSame(2, Attendance::where('userId', 'u1')->count());
        $this->assertSame('s1', Schedule::where('userId', 'u1')->where('date', '2026-12-28')->value('shiftId'));
    }

    public function test_izin_overtime_jadwal_konten_foto_cleanup_and_master_actions(): void
    {
        Division::create(['id' => 'd1', 'name' => 'Kasir']);
        Shift::create(['id' => 's1', 'name' => 'Pagi', 'checkInTime' => '08:00', 'checkOutTime' => '17:00']);
        Shift::create(['id' => 's2', 'name' => 'Siang', 'checkInTime' => '13:00', 'checkOutTime' => '21:00']);
        PresensiUser::create(['id' => 'u1', 'name' => 'Cahyani', 'phone' => '081234567890', 'role' => 'employee', 'divisionId' => 'd1']);

        $this->actingAs($this->admin)->get('/kantor/presensi/master')->assertOk()->assertSee('081234567890');

        LeaveRequest::create(['id' => 'lv1', 'userId' => 'u1', 'requestDate' => '2026-12-28', 'type' => 'izin', 'status' => 'pending']);
        $this->actingAs($this->admin)->patch('/kantor/presensi/izin/lv1', ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', LeaveRequest::find('lv1')->status);

        Overtime::create(['id' => 'ot1', 'userId' => 'u1', 'date' => '2026-12-28', 'status' => 'pending', 'durationMinutes' => 90]);
        $this->actingAs($this->admin)->patch('/kantor/presensi/lembur/ot1', ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', Overtime::find('ot1')->status);

        ShiftChangeRequest::create(['id' => 'scr1', 'userId' => 'u1', 'currentShiftId' => 's1', 'newShiftId' => 's2', 'requestDate' => '2026-12-28', 'status' => 'pending']);
        $this->actingAs($this->admin)->patch('/kantor/presensi/jadwal/tukar/scr1', ['status' => 'approved'])->assertRedirect();
        $this->assertSame('s2', Schedule::where('userId', 'u1')->where('date', '2026-12-28')->value('shiftId'));

        Attendance::create(['id' => 'old-att', 'userId' => 'u1', 'type' => 'in', 'photo' => 'data:image/jpeg;base64,OLD', 'timestamp' => '2026-11-01 01:00:00']);
        $this->actingAs($this->admin)->post('/kantor/presensi/foto/cleanup', ['before_date' => '2026-12-01'])->assertRedirect();
        $this->assertNull(Attendance::find('old-att')->photo);

        $this->actingAs($this->admin)->put('/kantor/presensi/konten/settings', [
            'fee_video' => 20000,
            'fee_foto' => 8000,
            'fyp_rate' => 50000,
            'fyp_min_views' => 10000,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/kantor/presensi/konten', [
            'user_id' => 'u1',
            'tanggal' => '2026-12-28',
            'platform' => 'TikTok',
            'jenis' => 'VIDEO',
            'views' => 25000,
            'is_fyp' => 1,
        ])->assertRedirect();

        $rec = KontenRecord::firstOrFail();
        $this->assertSame(70000, $rec->totalFee);
    }

    public function test_laporkan_kehadiran_kantor_and_terima_laporan_workflow(): void
    {
        Division::create(['id' => 'd1', 'name' => 'Kasir']);
        PresensiUser::create(['id' => 'u1', 'name' => 'Cahyani', 'phone' => '081234567890', 'role' => 'employee', 'divisionId' => 'd1']);

        $this->actingAs($this->admin)->get('/kantor/presensi/master')->assertOk()->assertSee('081234567890');
        LeaveRequest::create([
            'id' => 'lv-sakit',
            'userId' => 'u1',
            'requestDate' => '2026-12-28',
            'type' => 'sakit',
            'reason' => 'Demam tinggi',
            'photo' => 'data:image/jpeg;base64,ABC',
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->get('/kantor/presensi/laporkan-kehadiran-kantor?start_date=2026-12-01&end_date=2026-12-28')
            ->assertOk()
            ->assertSee('Demam tinggi');

        $this->actingAs($this->admin)
            ->get('/kantor/terima-laporan/kehadiran')
            ->assertOk();

        $this->actingAs($this->admin)
            ->post('/kantor/presensi/laporkan-kehadiran-kantor', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-28',
                'notes' => 'Rekap kehadiran 1-28 Desember',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('kantor_reports', 1);

        $report = \App\Models\KantorReport::firstOrFail();
        $this->assertSame('pending', $report->status);
        $this->assertNotEmpty($report->payload['leave_rows'] ?? []);
        $this->assertSame('Demam tinggi', $report->payload['leave_rows'][0]['keterangan']);
        $this->assertTrue($report->payload['leave_rows'][0]['has_photo']);

        $this->actingAs($this->admin)
            ->get("/kantor/terima-laporan/kehadiran/{$report->id}")
            ->assertOk()
            ->assertSee('Demam tinggi')
            ->assertSee('Lihat Foto Bukti');

        $this->actingAs($this->admin)
            ->post("/kantor/terima-laporan/kehadiran/{$report->id}/receive", [
                'receipt_note' => 'Sudah dicek',
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame('received', $report->status);
        $this->assertSame('ence', $report->received_by);
        $this->assertSame('Sudah dicek', $report->receipt_note);

        // Archive report into hierarchical folder in File & Dokumen Kantor
        $folder = \App\Models\OfficeFolder::ensureDefaultLaporanHierarchy($this->admin->id);
        $this->actingAs($this->admin)
            ->post("/kantor/terima-laporan/kehadiran/{$report->id}/archive", [
                'folder_id' => $folder->id,
            ])
            ->assertRedirect();

        $archivedFile = \App\Models\OfficeFile::where('folder_id', $folder->id)->firstOrFail();
        $this->assertStringContainsString(
            'Demam tinggi',
            \Illuminate\Support\Facades\Storage::disk('local')->get($archivedFile->storage_path)
        );
        $this->actingAs($this->admin)
            ->get(route('admin.documents.preview', $archivedFile))
            ->assertOk();

        // Moving report removes it from Terima Laporan queue while preserving archived file
        $this->actingAs($this->admin)
            ->post("/kantor/terima-laporan/kehadiran/{$report->id}/archive", [
                'folder_id' => $folder->id,
                'move' => 1,
            ])
            ->assertRedirect(route('admin.terima-laporan.kehadiran'));

        $this->assertDatabaseMissing('kantor_reports', ['id' => $report->id]);
    }
}
