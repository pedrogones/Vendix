<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class VitrineController extends Controller
{
    public function index(): View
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

        return view('vitrine.index', [
            'categories' => $categories,
            'company' => $company,
            'products' => $products,
            'promotionalProducts' => $promotionalProducts,
        ]);
    }
}
