<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\KontenRecord;
use App\Models\LeaveRequest;
use App\Models\OfficeFile;
use App\Models\Overtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LiveVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $parts = [
            'admins' => Admin::count() . ':' . (Admin::max('updated_at') ?? ''),
            'files' => OfficeFile::count() . ':' . (OfficeFile::max('id') ?? ''),
        ];

        try {
            if (config('session.driver') === 'database') {
                $parts['sessions'] = DB::table(config('session.table', 'sessions'))
                    ->whereNotNull('user_id')
                    ->count();
            }
        } catch (\Throwable) {
        }

        $connName = (string) config('kantordonattour.presensi_db_connection', 'pgsql');
        $ttl = in_array($connName, ['pgsql', 'presensi_bridge'], true) ? 30 : 4;

        $parts['presensi'] = Cache::remember("kantor:live_version:{$connName}", $ttl, function () use ($connName) {
            try {
                $attTable = (new Attendance())->getTable();
                $lvTable = (new LeaveRequest())->getTable();
                $otTable = (new Overtime())->getTable();
                $ktTable = (new KontenRecord())->getTable();
                $q = config("database.connections.{$connName}.driver") === 'pgsql' ? '"' : '`';

                $row = DB::connection($connName)->selectOne("
                    SELECT
                        (SELECT COUNT(*) FROM {$q}{$attTable}{$q}) AS att_c,
                        (SELECT MAX({$q}timestamp{$q}) FROM {$q}{$attTable}{$q}) AS att_m,
                        (SELECT COUNT(*) FROM {$q}{$lvTable}{$q}) AS lv_c,
                        (SELECT COUNT(*) FROM {$q}{$otTable}{$q}) AS ot_c,
                        (SELECT COUNT(*) FROM {$q}{$ktTable}{$q}) AS kt_c
                ");

                return $row ? "{$row->att_c}:{$row->att_m}|{$row->lv_c}|{$row->ot_c}|{$row->kt_c}" : 'empty';
            } catch (\Throwable) {
                return 'offline';
            }
        });

        return response()->json([
            'version' => sha1(implode('|', $parts)),
        ]);
    }
}
