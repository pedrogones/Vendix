<?php

namespace App\Services\Storefront;

use App\Models\Store;
use App\Models\StorefrontBanner;
use App\Models\StoreSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreSettingsService
{
    public const PERMISSION = 'manage-store-settings';

    public function current(): StoreSetting
    {
        $row = StoreSetting::query()->find(1);
        if ($row) {
            return $row;
        }

        $company = is_array(config('app.company')) ? config('app.company') : [];

        return StoreSetting::query()->create([
            'id' => 1,
            'trade_name' => filled($company['name'] ?? null) ? $company['name'] : (string) config('app.name', 'Vendix'),
            'cnpj' => $company['cnpj'] ?? null,
            'phone' => $company['phone'] ?? null,
            'address' => $company['address'] ?? null,
            'pickup_enabled' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function overlay(): array
    {
        if (! Schema::hasTable('store_settings')) {
            return [];
        }

        $row = StoreSetting::query()->find(1);

        return $row ? array_filter($row->toCompany(), fn ($value) => $value !== null && $value !== '') : [];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(array $input, ?UploadedFile $logo = null, ?UploadedFile $favicon = null): StoreSetting
    {
        foreach (['legal_name', 'cnpj', 'phone', 'address', 'city', 'hours', 'delivery_text', 'instagram', 'facebook', 'legal_notice', 'hero_fallback'] as $field) {
            if (($input[$field] ?? null) === '') {
                $input[$field] = null;
            }
        }

        $validated = Validator::make($input, [
            'trade_name' => 'required|string|max:80',
            'legal_name' => 'nullable|string|max:120',
            'cnpj' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:32',
            'address' => 'nullable|string|max:180',
            'city' => 'nullable|string|max:80',
            'hours' => 'nullable|string|max:120',
            'pickup_enabled' => 'boolean',
            'delivery_text' => 'nullable|string|max:240',
            'instagram' => 'nullable|url|max:180',
            'facebook' => 'nullable|url|max:180',
            'legal_notice' => 'nullable|string|max:500',
            'hero_fallback' => ['nullable', 'string', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
        ])->validate();

        $row = $this->current();
        $row->fill($validated);
        if ($logo) {
            $row->logo_path = $this->storeImage($logo, 'logo');
        }
        if ($favicon) {
            $row->favicon_path = $this->storeImage($favicon, 'favicon');
        }
        $row->save();
        $this->syncCentral($row);
        $this->applyConfig($row);

        return $row;
    }

    public function renameTradeName(string $name): StoreSetting
    {
        $name = trim($name);
        $row = $this->current();
        $previous = $row->trade_name;
        $payload = $row->only([
            'trade_name', 'legal_name', 'cnpj', 'phone', 'address', 'city', 'hours',
            'pickup_enabled', 'delivery_text', 'instagram', 'facebook', 'legal_notice', 'hero_fallback',
        ]);
        $payload['trade_name'] = $name;
        $saved = $this->save($payload);
        if (filled($previous) && $previous !== $name) {
            StorefrontBanner::query()->where('title', $previous)->update(['title' => $name]);
        }

        return $saved;
    }

    public function addBanner(UploadedFile $image, array $input): StorefrontBanner
    {
        if (StorefrontBanner::query()->count() >= 5) {
            throw ValidationException::withMessages(['banner_image' => 'A vitrine admite no máximo 5 banners.']);
        }

        $validated = $this->bannerDetails($input);
        $sort = (int) StorefrontBanner::query()->max('sort') + 1;

        return StorefrontBanner::query()->create([
            ...$validated,
            'image_path' => $this->storeImage($image, 'banner'),
            'sort' => $sort,
            'is_active' => true,
        ]);
    }

    public function updateBanner(int $id, array $input): void
    {
        StorefrontBanner::query()->findOrFail($id)->update($this->bannerDetails($input));
    }

    public function deleteBanner(int $id): void
    {
        $banner = StorefrontBanner::query()->findOrFail($id);
        Storage::disk('public')->delete($banner->image_path);
        $banner->delete();
    }

    /**
     * @return \Illuminate\Support\Collection<int, StorefrontBanner>
     */
    public function activeBanners()
    {
        if (! Schema::hasTable('storefront_banners')) {
            return collect();
        }

        return StorefrontBanner::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->filter(fn (StorefrontBanner $banner) => Storage::disk('public')->exists($banner->image_path))
            ->values();
    }

    private function storeImage(UploadedFile $file, string $name): string
    {
        Validator::make(['file' => $file], [
            'file' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048',
        ])->validate();

        return $file->storeAs('storefront', $name.'-'.uniqid().'.'.$file->guessExtension(), 'public');
    }

    private function bannerDetails(array $input): array
    {
        return Validator::make($input, [
            'title' => 'nullable|string|max:80',
            'show_title' => 'sometimes|boolean',
            'subtitle' => 'nullable|string|max:180',
            'link' => 'nullable|string|max:240',
        ])->validate();
    }

    private function syncCentral(StoreSetting $row): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        /** @var Store $store */
        $store = tenant();
        $store->name = $row->trade_name;
        $store->cnpj = $row->cnpj;
        $store->phone = $row->phone;
        $store->address = $row->address;
        $store->save();
    }

    private function applyConfig(StoreSetting $row): void
    {
        config(['app.company' => array_replace((array) config('app.company', []), $row->toCompany())]);
    }
}
