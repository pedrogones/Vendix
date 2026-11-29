<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Storefront\StorefrontThemeService;
use App\Services\Storefront\ThemeSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VitrineController extends Controller
{
    public function __construct(private readonly StorefrontThemeService $themes) {}

    public function index(): View
    {
        $theme = tenancy()->initialized ? $this->themes->published() : ThemeSettings::DEFAULTS;

        return view('vitrine.index', $this->storefrontData($theme));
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

    private function storefrontData(array $theme, bool $preview = false): array
    {
        $products = Product::query()
            ->with(['image', 'category'])
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get();

        $promotionalProducts = Product::query()
            ->with('image')
            ->where('is_active', true)
            ->onPromotion()
            ->orderByDesc('created_at')
            ->limit(6)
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
            ->get(['id', 'name']);

        $company = [
            'name' => config('app.company.name') ?? config('app.name', 'Vendix'),
            'cnpj' => config('app.company.cnpj') ?? 'CNPJ nao informado',
            'phone' => config('app.company.phone') ?? 'Telefone nao informado',
            'address' => config('app.company.address') ?? 'Endereco nao informado',
        ];

        return [
            'categories' => $categories,
            'company' => $company,
            'products' => $products,
            'promotionalProducts' => $promotionalProducts,
            'theme' => $theme,
            'preview' => $preview,
        ];
    }
}
