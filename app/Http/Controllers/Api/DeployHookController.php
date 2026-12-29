<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class DeployHookController extends Controller
{
    public function migrate(Request $request): JsonResponse
    {
        $expected = (string) config('kantordonattour.deploy_hook_token', '');
        $provided = (string) $request->bearerToken();

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = trim(Artisan::output());

        Artisan::call('optimize:clear');
        $optimizeOutput = trim(Artisan::output());

        return response()->json([
            'ok' => true,
            'migrate' => $migrateOutput,
            'optimize_clear' => $optimizeOutput,
        ]);
    }
}
