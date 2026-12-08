<?php

namespace App\Services\Storefront;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductMetrics
{
    public function recordDetailView(Product $product): void
    {
        $this->increment($product, 'detail_views');
    }

    public function recordCartAddition(Product $product): void
    {
        $this->increment($product, 'cart_additions');
    }

    private function increment(Product $product, string $counter): void
    {
        $product->getConnection()->table('storefront_product_metrics')->upsert([
            'product_id' => $product->getKey(),
            'day' => now(config('app.business_timezone'))->toDateString(),
            $counter => 1,
        ], ['product_id', 'day'], [
            $counter => DB::raw("storefront_product_metrics.{$counter} + 1"),
        ]);
    }
}
