<?php

namespace Tests\Feature;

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
use App\Services\PresensiDatabaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PresensiDatabaseServiceTest extends TestCase
{
    private PresensiDatabaseService $service;

    protected function setUp(): void
    {
        parent::setUp();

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
        });

        $schema->create('LeaveRequest', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('userId');
            $table->string('requestDate');
            $table->text('reason')->nullable();
            $table->text('photo')->nullable();
            $table->string('status')->default('pending');
            $table->string('type')->default('izin');
            $table->string('approvedBy')->nullable();
            $table->timestamp('createdAt')->nullable();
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
        });

        $schema->create('FeeSettings', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('feeVideo')->default(10000);
            $table->integer('feeFoto')->default(5000);
            $table->integer('fypRatePerView')->default(50000);
            $table->integer('fypMinViews')->default(10000);
        });

        $this->service = new PresensiDatabaseService();
    }

    public function test_attempt_login_allows_admin_rejects_employee_and_ignores_deleted(): void
    {
        Division::create(['id' => 'd1', 'name' => 'IT']);

        PresensiUser::create([
            'id' => 'u-admin',
            'name' => 'Ence',
            'role' => 'admin',
            'dob' => '1995-01-01',
            'divisionId' => 'd1',
        ]);

        PresensiUser::create([
            'id' => 'u-emp',
            'name' => 'Budi',
            'role' => 'employee',
            'dob' => '1998-05-10',
            'divisionId' => 'd1',
        ]);

        PresensiUser::create([
            'id' => 'u-del',
            'name' => 'DeletedAdmin',
            'role' => 'DELETED',
            'dob' => '1990-01-01',
            'divisionId' => 'd1',
        ]);

        $ok = $this->service->attemptLogin('ence', '1995-01-01');
        $this->assertSame('ok', $ok['status']);
        $this->assertSame('IT', $ok['user']['division_name']);

        $forbidden = $this->service->attemptLogin('budi', '1998-05-10');
        $this->assertSame('forbidden', $forbidden['status']);
        $this->assertSame('Akses ditolak. Web Kantor hanya untuk akun Admin.', $forbidden['message']);

        $deleted = $this->service->attemptLogin('DeletedAdmin', '1990-01-01');
        $this->assertSame('invalid', $deleted['status']);
    }

    public function test_daily_and_monthly_reports_convert_utc_to_wib_exclude_photo_and_filter_overtime(): void
    {
        Division::create(['id' => 'd1', 'name' => 'Operasional']);
        Location::create(['id' => 'l1', 'name' => 'Kantor Pusat', 'latitude' => -6.2, 'longitude' => 106.8, 'radius' => 100]);

        PresensiUser::create(['id' => 'u1', 'name' => 'Andi', 'role' => 'employee', 'divisionId' => 'd1']);
        Shift::create([
            'id' => 's1',
            'name' => 'Pagi',
            'checkInTime' => '08:00',
            'checkOutTime' => '17:00',
            'divisionId' => 'd1',
            'locationId' => 'l1',
        ]);

        Schedule::create(['id' => 'sch1', 'userId' => 'u1', 'shiftId' => 's1', 'date' => '2026-12-10']);

        // 2026-12-10 00:50:00 UTC == 2026-12-10 07:50:00 WIB (on time for 08:00 shift)
        Attendance::create([
            'id' => 'att1',
            'userId' => 'u1',
            'type' => 'in',
            'location' => json_encode(['lat' => -6.2, 'lng' => 106.8]),
            'photo' => 'data:image/jpeg;base64,HUGE_BASE64_SHOULD_NOT_BE_SELECTED',
            'timestamp' => '2026-12-10 00:50:00',
        ]);

        Overtime::create([
            'id' => 'ot-approved',
            'userId' => 'u1',
            'date' => '2026-12-10',
            'status' => 'approved',
            'durationMinutes' => 90,
        ]);

        Overtime::create([
            'id' => 'ot-pending',
            'userId' => 'u1',
            'date' => '2026-12-11',
            'status' => 'pending',
            'durationMinutes' => 120,
        ]);

        LeaveRequest::create([
            'id' => 'lv1',
            'userId' => 'u1',
            'requestDate' => '2026-12-12',
            'reason' => 'Demam',
            'photo' => 'data:image/jpeg;base64,SURAT_DOKTER',
            'status' => 'approved',
            'type' => 'sakit',
        ]);

        LeaveRequest::create([
            'id' => 'lv2',
            'userId' => 'u1',
            'requestDate' => '2026-12-13',
            'reason' => 'Keperluan keluarga',
            'photo' => 'data:image/jpeg;base64,BUKTI_IZIN',
            'status' => 'approved',
            'type' => 'izin',
        ]);

        DB::connection('pgsql')->enableQueryLog();
        $daily = $this->service->getDailyReport('2026-12-10');
        $leaves = $this->service->getLeaveRequests();
        $queries = DB::connection('pgsql')->getQueryLog();
        DB::connection('pgsql')->disableQueryLog();

        // Ensure "photo" column is never selected in Attendance or LeaveRequest list queries
        foreach ($queries as $q) {
            if (str_contains($q['query'], '"Attendance"') || str_contains($q['query'], '"LeaveRequest"')) {
                $this->assertStringNotContainsString('photo', strtolower($q['query']));
            }
        }

        $this->assertTrue($daily['ok']);
        $this->assertSame(1, $daily['summary']['totalPresent']);
        $this->assertSame(1, $daily['summary']['totalOnTime']);
        $this->assertSame(0, $daily['summary']['totalLate']);
        $this->assertSame(1, $daily['summary']['totalOvertime']);
        $this->assertNull($daily['items'][0]['user']['photo']);
        $this->assertSame('07:50:00', \App\Support\DateId::jam($daily['items'][0]['inRecord']['timestamp']));

        $this->assertTrue($leaves['ok']);
        $this->assertCount(2, $leaves['items']);

        $monthly = $this->service->getMonthlyDetail('2026-12');
        $this->assertTrue($monthly['ok']);
        $userRow = $monthly['users'][0];
        $this->assertSame(1, $userRow['summary']['totalOvertimeDays']); // Only approved overtime counted
        $this->assertSame(1, $userRow['summary']['totalSakit']);
        $this->assertSame(1, $userRow['summary']['totalIzin']);
    }

    public function test_konten_rekap_applies_flat_1x_fyp_bonus_when_views_meet_minimum(): void
    {
        Division::create(['id' => 'd2', 'name' => 'Konten']);
        PresensiUser::create(['id' => 'u2', 'name' => 'Sari', 'role' => 'employee', 'divisionId' => 'd2']);

        FeeSettings::create([
            'id' => 'default',
            'feeVideo' => 15000,
            'feeFoto' => 5000,
            'fypRatePerView' => 50000,
            'fypMinViews' => 10000,
        ]);

        // Qualifies for 1x flat FYP bonus (25000 views >= 10000)
        KontenRecord::create([
            'id' => 'k1',
            'userId' => 'u2',
            'tanggal' => '2026-12-05',
            'platform' => 'TikTok',
            'jenis' => 'VIDEO',
            'feeKonten' => 15000,
            'isFyp' => true,
            'views' => 25000,
            'feeFyp' => 50000,
            'totalFee' => 65000,
        ]);

        // Does NOT qualify for FYP bonus (5000 views < 10000)
        KontenRecord::create([
            'id' => 'k2',
            'userId' => 'u2',
            'tanggal' => '2026-12-06',
            'platform' => 'Instagram',
            'jenis' => 'FOTO',
            'feeKonten' => 5000,
            'isFyp' => false,
            'views' => 5000,
            'feeFyp' => 0,
            'totalFee' => 5000,
        ]);

        $rekap = $this->service->getKontenRekap('2026-12');
        $this->assertTrue($rekap['ok']);
        $rows = $rekap['data']['data'];
        $this->assertCount(1, $rows);

        $summary = $rows[0];
        $this->assertSame(2, $summary['totalKonten']);
        $this->assertSame(1, $summary['totalFyp']);
        $this->assertSame(20000, $summary['totalFeeKonten']);
        $this->assertSame(50000, $summary['totalFeeFyp']);
        $this->assertSame(70000, $summary['totalFee']);
    }

    public function test_mysql_presensi_connection_resolves_lowercase_table_names(): void
    {
        config(['kantordonattour.presensi_db_connection' => 'mysql_presensi']);

        $this->assertSame('mysql_presensi', (new PresensiUser())->getConnectionName());
        $this->assertSame('user', (new PresensiUser())->getTable());
        $this->assertSame('attendance', (new Attendance())->getTable());
        $this->assertSame('kontenrecord', (new KontenRecord())->getTable());
        $this->assertSame('leaverequest', (new LeaveRequest())->getTable());
        $this->assertSame('feesettings', (new FeeSettings())->getTable());

        config(['kantordonattour.presensi_db_connection' => 'presensi_bridge']);
        $this->assertSame('presensi_bridge', (new PresensiUser())->getConnectionName());
        $this->assertSame('user', (new PresensiUser())->getTable());
        $bridgeConn = DB::connection('presensi_bridge');
        $this->assertInstanceOf(\App\Database\PresensiBridgeConnection::class, $bridgeConn);
    }

    public function test_presensi_bridge_requires_bearer_token_and_executes_parameterized_query(): void
    {
        Division::create(['id' => 'd-bridge', 'name' => 'Produksi']);

        config(['kantordonattour.presensi_bridge_secret' => 'secret-bridge-123']);

        $this->postJson('/api/presensi-bridge/query', ['sql' => 'SELECT id, name FROM "Division"'])
            ->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer secret-bridge-123')
            ->getJson('/api/presensi-bridge/health')
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $this->withHeader('Authorization', 'Bearer secret-bridge-123')
            ->postJson('/api/presensi-bridge/query', [
                'sql' => 'SELECT id, name FROM "Division" WHERE id = ?',
                'params' => ['d-bridge'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('rows.0.name', 'Produksi');

        $this->withHeader('Authorization', 'Bearer secret-bridge-123')
            ->postJson('/api/presensi-bridge/query', [
                'sql_b64' => base64_encode('SELECT id, name FROM "Division" WHERE id = ?'),
                'params' => ['d-bridge'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('rows.0.name', 'Produksi');
    }
}
