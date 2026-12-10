<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function getPaginated(?string $search = null, ?string $categoryId = null): LengthAwarePaginator
    {
        return Product::query()
            ->with('category') // Eager load to prevent N+1 queries
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->latest()
            ->paginate(10);
    }

    public function create(array $data): Product
    {
        // Force initial quantity to 0. Stock must be added via Stock Movements.
        $data['quantity'] = 0;
        
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        // Prevent quantity from being updated here. 
        unset($data['quantity']); 
        
        $product->update($data);
        return $product;
    }

    public function delete(Product $product): void
    {
        // Stock movements will be cascade deleted automatically by the database.
        $product->delete();
    }
}