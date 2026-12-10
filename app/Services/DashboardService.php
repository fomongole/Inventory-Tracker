<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class DashboardService
{
    public function getStats(): array
    {
        return [
            'total_products' => Product::count(),
            'total_categories' => Category::count(),
            'total_stock' => Product::sum('quantity'),
            'low_stock_count' => Product::whereColumn('quantity', '<=', 'low_stock_threshold')->count(),
        ];
    }

    public function getLowStockProducts(): Collection
    {
        return Product::with('category')
            ->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->orderBy('quantity', 'asc')
            ->get();
    }
}