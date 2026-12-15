<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Cart\CouponService;
use App\Services\Storefront\ProductMetrics;
use App\Services\Storefront\StorefrontPageData;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\StoreSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class VitrineController extends Controller
{
    public function __construct(
        private readonly StorefrontThemeService $themes,
        private readonly StoreSettingsService $settings,
        private readonly StorefrontPageData $page,
    ) {}

    public function index(): View
    {
        $query = request()->query('q');

        return view('vitrine.index', $this->storefrontData() + [
            'searchQuery' => is_string($query) ? mb_substr(trim($query), 0, 120) : '',
        ]);
    }

    public function coupons(): View
    {
        return view('vitrine.coupons', $this->page->shared() + [
            'coupons' => app(CouponService::class)->activeList(),
        ]);
    }

    public function recordProductView(string $productId, ProductMetrics $metrics): Response
    {
        $id = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $product = Product::query()->where('is_active', true)->findOrFail($id);
        $metrics->recordDetailView($product);

        return response()->noContent();
    }

    public function preview(Request $request, string $token): Response
    {
        abort_unless(tenancy()->initialized && $request->user()?->can(StorefrontThemeService::PERMISSION), 403);
        $theme = $this->themes->readPreview($token, (int) $request->user()->getKey());

        return response()->view('vitrine.index', $this->storefrontData($theme, preview: true), headers: [
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "frame-ancestors 'self'; script-src 'none'; form-action 'none'",
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function storefrontData(?array $theme = null, bool $preview = false): array
    {
        $products = Product::query()
            ->with(['image', 'category'])
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get();

        $productsWithPhotos = $products->filter(fn (Product $product): bool => filled($product->image?->path));
        $categoryPhotos = $productsWithPhotos
            ->whereNotNull('category_id')
            ->unique('category_id')
            ->mapWithKeys(fn (Product $product): array => [$product->category_id => $product->image->url]);

        $promotionalProducts = Product::query()
            ->with(['image', 'category'])
            ->where('is_active', true)
            ->onPromotion()
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $categories = Category::query()
            ->where('status', true)
            ->whereHas('products', function ($query): void {
                $query->where('is_active', true);
            })
            ->withCount([
                'products as active_products_count' => function ($query): void {
                    $query->where('is_active', true);
                },
            ])
            ->orderBy('order')
            ->orderBy('name')
            ->get(array_values(array_filter([
                'id',
                'name',
                Schema::hasColumn('categories', 'image_path') ? 'image_path' : null,
            ])));

        return $this->page->shared($theme, $promotionalProducts->isNotEmpty()) + [
            'banners' => $this->settings->activeBanners(),
            'categories' => $categories,
            'categoryPhotos' => $categoryPhotos,
            'featuredProduct' => $productsWithPhotos->first(fn (Product $product): bool => $product->stock > 0),
            'products' => $products,
            'promotionalProducts' => $promotionalProducts,
            'preview' => $preview,
            'isCatalog' => true,
        ];
    }
}
