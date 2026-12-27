<?php

namespace App\Services;

use App\Models\CmsAnnouncement;
use App\Models\CmsCompanyProfile;
use App\Models\CmsOutlet;
use App\Models\CmsProduct;
use App\Models\CmsPromo;
use Illuminate\Support\Str;

class CmsService
{
    public function getWebStatusSummary(): array
    {
        $profile = CmsCompanyProfile::first();

        return [
            'company_name' => $profile?->company_name ?? 'Donattour Indonesia',
            'is_maintenance' => (bool) ($profile?->is_maintenance ?? false),
            'active_products' => CmsProduct::where('is_active', true)->count(),
            'active_outlets' => CmsOutlet::where('is_active', true)->count(),
            'active_promos' => CmsPromo::where('is_active', true)->count(),
            'active_announcements' => CmsAnnouncement::where('is_active', true)->count(),
        ];
    }

    public function updateProfile(array $data): CmsCompanyProfile
    {
        $profile = CmsCompanyProfile::first() ?? new CmsCompanyProfile();
        $data['is_maintenance'] = (bool) ($data['is_maintenance'] ?? false);
        $profile->fill($data);
        $profile->save();

        return $profile;
    }

    public function createProduct(array $data): CmsProduct
    {
        $data['slug'] = $this->uniqueSlug(CmsProduct::class, $data['name']);
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return CmsProduct::create($data);
    }

    public function createOutlet(array $data): CmsOutlet
    {
        $data['slug'] = $this->uniqueSlug(CmsOutlet::class, $data['name']);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return CmsOutlet::create($data);
    }

    public function createPromo(array $data): CmsPromo
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        return CmsPromo::create($data);
    }

    public function createAnnouncement(array $data): CmsAnnouncement
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $data['published_at'] = $data['published_at'] ?? now();
        return CmsAnnouncement::create($data);
    }

    public function getPublicOverviewPayload(): array
    {
        return [
            'profile' => CmsCompanyProfile::first(),
            'featured_products' => CmsProduct::where('is_active', true)
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->get(),
            'outlets' => CmsOutlet::where('is_active', true)->orderBy('city')->get(),
            'promos' => CmsPromo::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                })
                ->latest()
                ->get(),
            'announcements' => CmsAnnouncement::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                })
                ->latest('published_at')
                ->get(),
        ];
    }

    private function uniqueSlug(string $modelClass, string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while ($modelClass::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
