<?php

namespace App\Services\Storefront;

use App\Models\Product;
use App\Services\StorefrontAgent\StorePublicProfile;
use App\Support\BrMasks;

class StorefrontPageData
{
    public function __construct(
        private readonly StorefrontThemeService $themes,
        private readonly StoreSettingsService $settings,
        private readonly StorePublicProfile $profile,
    ) {}

    public function shared(?array $theme = null, ?bool $hasOffers = null): array
    {
        $isTenant = tenancy()->initialized;
        $theme ??= $isTenant ? $this->themes->published() : ThemeSettings::DEFAULTS;
        $setting = $isTenant ? $this->settings->current() : null;
        $company = $this->profile->toArray();
        $phone = BrMasks::digits($company['phone']);
        $whatsappNumber = match (strlen($phone)) {
            10, 11 => '55'.$phone,
            12, 13 => str_starts_with($phone, '55') ? $phone : null,
            default => null,
        };

        return [
            'theme' => $theme,
            'setting' => $setting,
            'company' => $company,
            'heroColor' => $setting?->hero_fallback ?: $theme['primary'],
            'faviconUrl' => $setting?->faviconUrl() ?: asset_('assets/favicon-32x32.png'),
            'logoUrl' => $setting?->logoUrl() ?: asset_('assets/brand/logo-c.png'),
            'storefrontUrl' => route($isTenant ? 'initial-page' : 'vitrine.preview'),
            'whatsappUrl' => $whatsappNumber ? 'https://wa.me/'.$whatsappNumber : null,
            'hasOffers' => $hasOffers ?? Product::query()->where('is_active', true)->onPromotion()->exists(),
        ];
    }
}
