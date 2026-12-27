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

class LiveVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $parts = [
            'admins' => Admin::count() . ':' . (Admin::max('updated_at') ?? ''),
            'files' => OfficeFile::count() . ':' . (OfficeFile::max('id') ?? ''),
        ];

        try {
            $parts['att'] = Attendance::count() . ':' . (Attendance::max('timestamp') ?? '');
            $parts['lv'] = LeaveRequest::count() . ':' . (LeaveRequest::max('requestDate') ?? '');
            $parts['ot'] = Overtime::count();
            $parts['kt'] = KontenRecord::count();
        } catch (\Throwable) {
            $parts['presensi'] = 'offline';
        }

        return response()->json([
            'version' => sha1(implode('|', $parts)),
        ]);
    }
}
