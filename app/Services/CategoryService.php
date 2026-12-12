<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as PaginatorResult;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function getAllWithPaths(): Collection
    {
        $categoriesById = Category::query()->get()->keyBy('id');

        $categoriesById->each(static function (Category $category) use ($categoriesById): void {
            $category->setRelation('parent', $categoriesById->get($category->parent_id));
        });

        return $categoriesById->sortBy('full_path');
    }

    public function getDescendantIdsFromMap(Collection $categories, int|string $categoryId): array
    {
        $childrenByParent = [];

        foreach ($categories as $category) {
            if ($category->parent_id !== null) {
                $childrenByParent[(string) $category->parent_id][] = $category->getKey();
            }
        }

        $descendantIds = [];
        $frontier = [$categoryId];
        $visited = [(string) $categoryId => true];

        while ($frontier !== []) {
            $nextFrontier = [];

            foreach ($frontier as $parentId) {
                foreach ($childrenByParent[(string) $parentId] ?? [] as $childId) {
                    $childKey = (string) $childId;

                    if (isset($visited[$childKey])) {
                        continue;
                    }

                    $visited[$childKey] = true;
                    $descendantIds[] = $childId;
                    $nextFrontier[] = $childId;
                }
            }

            $frontier = $nextFrontier;
        }

        return $descendantIds;
    }

    public function getPaginated(Collection $categories): LengthAwarePaginator
    {
        $perPage = 10;
        $currentPage = Paginator::resolveCurrentPage();

        return new PaginatorResult(
            $categories->forPage($currentPage, $perPage)->values(),
            $categories->count(),
            $perPage,
            $currentPage,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );
    }

    public function setProductCategoryRelations(Collection|LengthAwarePaginator $products, Collection $categories): void
    {
        $productCollection = $products instanceof LengthAwarePaginator
            ? $products->getCollection()
            : $products;

        $productCollection->each(static function (Product $product) use ($categories): void {
            $product->setRelation('category', $categories->get($product->category_id));
        });
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            $invalidParentIds = array_map(
                'strval',
                [$category->getKey(), ...$category->descendantIds()]
            );

            if (in_array((string) $parentId, $invalidParentIds, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent or moved under one of its sub-categories.',
                ]);
            }
        }

        $category->update($data);

        return $category->refresh();
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $lockedCategory = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->getKey());
            $categoryIds = [$lockedCategory->getKey(), ...$lockedCategory->descendantIds()];

            if (Product::withTrashed()->whereIn('category_id', $categoryIds)->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'This category tree cannot be deleted while it contains active or recycled products. Move or permanently remove those products first.',
                ]);
            }

            $categories = Category::query()
                ->whereKey($categoryIds)
                ->get()
                ->keyBy('id');

            foreach (array_reverse($categoryIds) as $categoryId) {
                $categories->get($categoryId)->delete();
            }
        });
    }
}
