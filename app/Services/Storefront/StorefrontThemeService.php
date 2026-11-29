<?php

namespace App\Services\Storefront;

use App\Models\StorefrontTheme;
use App\Models\StorefrontThemeVersion;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StorefrontThemeService
{
    public const PERMISSION = 'manage-storefront-theme';

    public function state(): StorefrontTheme
    {
        $this->requireTenant();

        return StorefrontTheme::query()->with('publishedVersion')->find(StorefrontTheme::RECORD_ID)
            ?? new StorefrontTheme(['revision' => 0]);
    }

    public function published(): array
    {
        return $this->state()->publishedVersion?->settings ?? ThemeSettings::DEFAULTS;
    }

    public function saveDraft(array $settings, int $revision): StorefrontTheme
    {
        $settings = ThemeSettings::validated($settings);

        return $this->change($revision, fn (StorefrontTheme $theme) => $theme->fill(['draft' => $settings]));
    }

    public function publish(array $settings, int $revision, int $userId): StorefrontTheme
    {
        $settings = ThemeSettings::validated($settings);

        return $this->change($revision, fn (StorefrontTheme $theme) => $this->publishVersion($theme, $settings, $userId));
    }

    public function restore(int $versionId, int $revision, int $userId): StorefrontTheme
    {
        return $this->change($revision, function (StorefrontTheme $theme) use ($versionId, $userId): void {
            $version = StorefrontThemeVersion::query()->findOrFail($versionId);
            $this->publishVersion($theme, ThemeSettings::validated($version->settings), $userId, $version->id);
        });
    }

    public function createPreview(array $settings, int $userId): string
    {
        $this->requireTenant();
        $token = Str::random(48);

        Cache::put('storefront-preview:'.$token, [
            'tenant' => tenant('id'),
            'user' => $userId,
            'settings' => ThemeSettings::validated($settings),
        ], now()->addMinutes(60));

        return route('storefront.theme.preview', ['token' => $token], absolute: false);
    }

    public function readPreview(string $token, int $userId): array
    {
        $this->requireTenant();
        $preview = Cache::get('storefront-preview:'.$token);

        abort_unless($preview && $preview['tenant'] === tenant('id') && $preview['user'] === $userId, 404);

        return $preview['settings'];
    }

    private function change(int $revision, Closure $update): StorefrontTheme
    {
        $this->requireTenant();

        return DB::transaction(function () use ($revision, $update): StorefrontTheme {
            DB::table('storefront_themes')->insertOrIgnore([
                'id' => StorefrontTheme::RECORD_ID, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $theme = StorefrontTheme::query()->lockForUpdate()->findOrFail(StorefrontTheme::RECORD_ID);
            if ($theme->revision !== $revision) {
                throw ValidationException::withMessages([
                    'themeState' => 'A vitrine foi alterada em outra sessão. Recarregue o rascunho antes de salvar ou publicar.',
                ]);
            }

            $update($theme);
            $theme->revision++;
            $theme->save();

            return $theme->load('publishedVersion');
        }, attempts: 3);
    }

    private function publishVersion(StorefrontTheme $theme, array $settings, int $userId, ?int $restoredFrom = null): void
    {
        $version = StorefrontThemeVersion::query()->create([
            'settings' => $settings,
            'published_by' => $userId,
            'restored_from_id' => $restoredFrom,
        ]);

        $theme->fill(['draft' => $settings, 'published_version_id' => $version->id]);
    }

    private function requireTenant(): void
    {
        abort_unless(tenancy()->initialized, 404);
    }
}
