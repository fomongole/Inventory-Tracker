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
    // Returns ALL categories, each ready to show its full path, sorted A-Z by path.
    // Uses only ONE database query.
    public function getAllWithPaths(): Collection
    {
        // Load everything, then index it by id so we can look up any category instantly
        $categoriesById = Category::query()->get()->keyBy('id');

        // Attach each category's parent from memory (no query), so full_path doesn't hit the database
        $categoriesById->each(static function (Category $category) use ($categoriesById): void {
            $category->setRelation('parent', $categoriesById->get($category->parent_id));
        });

        // Sorts using the full_path accessor, e.g. "Drinks › Soft Drinks › Soda"
        return $categoriesById->sortBy('full_path');
    }

    // Finds all children, grandchildren, etc. of one category, using a collection already in memory.
    // Same job as Category::descendantIds(), but with zero queries.
    public function getDescendantIdsFromMap(Collection $categories, int|string $categoryId): array
    {
        // Build a lookup of "parent id => list of its direct children's ids"
        // Example: ['1' => [3], '3' => [4]]
        $childrenByParent = [];

        foreach ($categories as $category) {
            if ($category->parent_id !== null) {
                $childrenByParent[(string) $category->parent_id][] = $category->getKey();
            }
        }

        // Walk down the tree one level at a time
        $descendantIds = [];                           // the answer we collect
        $frontier = [$categoryId];                     // categories whose children we look up in this round
        $visited = [(string) $categoryId => true];     // Never process the same id twice (avoids infinite loops)

        while ($frontier !== []) {
            $nextFrontier = [];                        // the children found in this round, used in the next round

            foreach ($frontier as $parentId) {
                // Get this parent's direct children (or an empty list if it has none)
                foreach ($childrenByParent[(string) $parentId] ?? [] as $childId) {
                    $childKey = (string) $childId;

                    if (isset($visited[$childKey])) {
                        continue;                      // already seen, skip
                    }

                    $visited[$childKey] = true;
                    $descendantIds[] = $childId;       // add to the answer
                    $nextFrontier[] = $childId;        // look up ITS children in the next round
                }
            }

            $frontier = $nextFrontier;                 // move down one level; loop ends when no children are left
        }

        return $descendantIds;
    }

    // Splits an in-memory collection into pages (10 per page) and wraps it in a paginator.
    // Needed because ->paginate() only works on database queries, not on collections.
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

    // Attaches each product's category from memory, so showing $product->category runs no queries.
    // Accepts either a plain collection or a paginator.
    public function setProductCategoryRelations(Collection|LengthAwarePaginator $products, Collection $categories): void
    {
        // A paginator wraps a collection, so unwrap it. A collection is used as is.
        $productCollection = $products instanceof LengthAwarePaginator
            ? $products->getCollection()
            : $products;

        // $categories is keyed by id, so get() is an instant lookup
        $productCollection->each(static function (Product $product) use ($categories): void {
            $product->setRelation('category', $categories->get($product->category_id));
        });
    }

    // Creates a category. Only fields listed in #[Fillable] are saved.
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    // Updates a category, but first blocks moves that would create a loop in the tree.
    public function update(Category $category, array $data): Category
    {
        $parentId = $data['parent_id'] ?? null;   // the new parent being requested (null = top level)

        if ($parentId !== null) {
            // A category can't be moved under itself or under any of its own descendants.
            // Build that "forbidden parents" list as strings so "3" and 3 compare equal.
            $invalidParentIds = array_map(
                'strval',
                [$category->getKey(), ...$category->descendantIds()]
            );

            // If the requested parent is in the forbidden list, stop and return a validation error (422)
            if (in_array((string) $parentId, $invalidParentIds, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent or moved under one of its sub-categories.',
                ]);
            }
        }

        $category->update($data);

        return $category->refresh();   // reload from the database to pick up generated values like root_name
    }

    // Deletes a category AND all its sub-categories, but only if no products use any of them.
    public function delete(Category $category): void
    {
       
        DB::transaction(function () use ($category): void {
            // Re-fetch with a lock so nobody else can change this row while we work
            $lockedCategory = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->getKey());

            // The category itself + all of its descendants, e.g. [1, 3, 4]
            $categoryIds = [$lockedCategory->getKey(), ...$lockedCategory->descendantIds()];

            // Refuse if ANY product (including soft-deleted ones in the recycle bin) belongs to these categories
            if (Product::withTrashed()->whereIn('category_id', $categoryIds)->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'This category tree cannot be deleted while it contains active or recycled products. Move or permanently remove those products first.',
                ]);
            }

            // Load all the categories to delete in one query, indexed by id
            $categories = Category::query()
                ->whereKey($categoryIds)
                ->get()
                ->keyBy('id');

            // Delete from the deepest level up (children before parents).
            // The database uses restrictOnDelete, so a parent can't be deleted while children still exist.
            // $categoryIds is ordered top-down, so reversing it gives bottom-up.
            foreach (array_reverse($categoryIds) as $categoryId) {
                $categories->get($categoryId)->delete();
            }
        });
    }
}