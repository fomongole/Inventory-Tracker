<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
                $category = Category::find($categoryId);
                $categoryIds = $category
                    ? [$category->getKey(), ...$category->descendantIds()]
                    : [$categoryId];

                $query->whereIn('category_id', $categoryIds);
            })
            ->latest()
            ->paginate(10);
    }

    public function getArchivedPaginated(?string $search = null): LengthAwarePaginator
    {
        return Product::onlyTrashed()
            ->with('category')
            ->withCount('stockMovements')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->latest('deleted_at')
            ->paginate(10);
    }

    public function getArchivedCount(): int
    {
        return Product::onlyTrashed()->count();
    }

    public function create(array $data): Product
    {
        // Force initial quantity to 0. Stock must be added via Stock Movements.
        $data['quantity'] = 0;

        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        // Prevent quantity from being updated.
        unset($data['quantity']);

        $product->update($data);

        return $product;
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $lockedProduct = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->getKey());

            if ($lockedProduct->quantity > 0) {
                throw ValidationException::withMessages([
                    'delete' => 'Products with stock cannot be deleted. Record the stock movement that brings the quantity to zero first.',
                ]);
            }

            $lockedProduct->delete();
        });
    }

    public function restore(Product $product): Product
    {
        $product->restore();

        return $product;
    }

    public function restoreAll(): int
    {
        return DB::transaction(function (): int {
            $restoredCount = 0;

            Product::onlyTrashed()->chunkById(100, function ($products) use (&$restoredCount): void {
                foreach ($products as $product) {
                    $product->restore();
                    $restoredCount++;
                }
            });

            return $restoredCount;
        });
    }

    public function canBePermanentlyDeleted(Product $product): bool
    {
        return $product->trashed()
            && $product->quantity === 0
            && ! $product->stockMovements()->exists();
    }

    public function permanentlyDelete(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $archivedProduct = Product::onlyTrashed()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->canBePermanentlyDeleted($archivedProduct)) {
                throw ValidationException::withMessages([
                    'delete' => 'Only archived products with zero stock and no stock movement history can be permanently deleted.',
                ]);
            }

            $archivedProduct->forceDelete();
        });
    }
}
