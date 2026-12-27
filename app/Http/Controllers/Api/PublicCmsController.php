<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CmsAnnouncement;
use App\Models\CmsCompanyProfile;
use App\Models\CmsOutlet;
use App\Models\CmsProduct;
use App\Models\CmsPromo;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;

class PublicCmsController extends Controller
{
    public function __construct(private readonly CmsService $cmsService)
    {
    }

    public function overview(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->cmsService->getPublicOverviewPayload(),
        ]);
    }

    public function profile(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CmsCompanyProfile::first(),
        ]);
    }

    public function products(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CmsProduct::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function outlets(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CmsOutlet::where('is_active', true)->orderBy('city')->get(),
        ]);
    }

    public function promos(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CmsPromo::where('is_active', true)->latest()->get(),
        ]);
    }

    public function announcements(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CmsAnnouncement::where('is_active', true)->latest('published_at')->get(),
        ]);
    }
}
