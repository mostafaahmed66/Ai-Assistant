<?php

namespace App\Services;

use App\Models\Product;
//use App\Models\Category;

class ProductSearchService
{
    // فانكشن دي بنروملايز الكلام  ل داخل
    private function normalize(string $value): string
    {
        return str_replace('-', '', strtolower($value));
    }

    public function search(array $filters)
    {
        $query = Product::query()->where('is_active', true);


        if (!empty($filters['category'])) {
            $normalized = $this->normalize($filters['category']);
            $query->whereHas('category', function ($q) use ($normalized) {
                $q->whereRaw("REPLACE(REPLACE(LOWER(slug), '-', ''), ' ', '') LIKE ?", ["%{$normalized}%"]);
            });
        }

        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (!empty($filters['style'])) {
            $query->whereRaw('LOWER(style) = ?', [strtolower($filters['style'])]);
        }

        if (!empty($filters['color'])) {
            $query->whereRaw('LOWER(color) = ?', [strtolower($filters['color'])]);
        }

        // بجيب كل الداتا ال بتماتش
        $allProducts = $query
            ->orderByDesc('rating')
            ->orderByDesc('sales_count')
            ->take(10)
            ->get();


        $inStock = $allProducts->where('stock', '>', 0);
        $outOfStock = $allProducts->where('stock', '<=', 0);

        return [
            'products' => $inStock->values(),
            'total_found' => $allProducts->count(),
            'in_stock_count' => $inStock->count(),
            'out_of_stock_count' => $outOfStock->count(),
            'has_results' => $allProducts->count() > 0,
            'all_out_of_stock' => $allProducts->count() > 0 && $inStock->count() === 0
        ];
    }
}
