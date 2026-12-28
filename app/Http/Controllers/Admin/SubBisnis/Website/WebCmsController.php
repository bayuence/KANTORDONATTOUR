<?php

namespace App\Http\Controllers\Admin\SubBisnis\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCmsAnnouncementRequest;
use App\Http\Requests\Admin\StoreCmsOutletRequest;
use App\Http\Requests\Admin\StoreCmsProductRequest;
use App\Http\Requests\Admin\StoreCmsPromoRequest;
use App\Http\Requests\Admin\UpdateCmsProfileRequest;
use App\Models\CmsAnnouncement;
use App\Models\CmsCompanyProfile;
use App\Models\CmsOutlet;
use App\Models\CmsProduct;
use App\Models\CmsPromo;
use App\Services\CmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class WebCmsController extends Controller
{
    public function __construct(private readonly CmsService $cmsService)
    {
    }

    public function previewSite(): Response
    {
        $url = rtrim(config('kantordonattour.main_website_url', 'https://donattour.com'), '/');

        try {
            $response = Http::timeout(10)->get($url);
            $html = $response->body();

            // Inject <base> so relative CSS/JS/images resolve to donattour.com
            if (stripos($html, '<head>') !== false) {
                $html = preg_replace('/<head>/i', '<head><base href="' . e($url) . '/">', $html, 1);
            } else {
                $html = '<base href="' . e($url) . '/">' . $html;
            }

            return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        } catch (\Throwable) {
            return response(
                '<div style="font-family:sans-serif;padding:40px;text-align:center;color:#52525b;">Gagal memuat preview dari ' . e($url) . '</div>',
                200,
                ['Content-Type' => 'text/html; charset=UTF-8']
            );
        }
    }

    public function index(): View
    {
        return view('admin.sub-bisnis.website.index', [
            'liveSite' => $this->cmsService->checkLiveWebsiteStatus(),
            'profile' => CmsCompanyProfile::first(),
            'products' => CmsProduct::orderBy('sort_order')->latest()->get(),
            'outlets' => CmsOutlet::orderBy('city')->get(),
            'promos' => CmsPromo::latest()->get(),
            'announcements' => CmsAnnouncement::latest()->get(),
        ]);
    }

    public function updateProfile(UpdateCmsProfileRequest $request): RedirectResponse
    {
        $this->cmsService->updateProfile($request->validated());
        return back()->with('success', 'Profil perusahaan donattour.com berhasil diperbarui.');
    }

    public function storeProduct(StoreCmsProductRequest $request): RedirectResponse
    {
        $this->cmsService->createProduct($request->validated());
        return back()->with('success', 'Produk baru berhasil ditambahkan ke katalog website.');
    }

    public function destroyProduct(CmsProduct $product): RedirectResponse
    {
        $product->delete();
        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function storeOutlet(StoreCmsOutletRequest $request): RedirectResponse
    {
        $this->cmsService->createOutlet($request->validated());
        return back()->with('success', 'Outlet baru berhasil ditambahkan ke website.');
    }

    public function destroyOutlet(CmsOutlet $outlet): RedirectResponse
    {
        $outlet->delete();
        return back()->with('success', 'Outlet berhasil dihapus.');
    }

    public function storePromo(StoreCmsPromoRequest $request): RedirectResponse
    {
        $this->cmsService->createPromo($request->validated());
        return back()->with('success', 'Promo baru berhasil dipublikasikan.');
    }

    public function destroyPromo(CmsPromo $promo): RedirectResponse
    {
        $promo->delete();
        return back()->with('success', 'Promo berhasil dihapus.');
    }

    public function storeAnnouncement(StoreCmsAnnouncementRequest $request): RedirectResponse
    {
        $this->cmsService->createAnnouncement($request->validated());
        return back()->with('success', 'Pengumuman website berhasil ditambahkan.');
    }

    public function destroyAnnouncement(CmsAnnouncement $announcement): RedirectResponse
    {
        $announcement->delete();
        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
