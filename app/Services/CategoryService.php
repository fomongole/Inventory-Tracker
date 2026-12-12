<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function getPaginated(): LengthAwarePaginator
    {
        return Category::with('parent')->latest()->paginate(10);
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
