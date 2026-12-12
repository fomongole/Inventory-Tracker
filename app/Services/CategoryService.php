<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function getPaginated(): LengthAwarePaginator
    {
        return Category::latest()->paginate(10);
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    public function delete(Category $category): void
    {
        // A category cannot be deleted while it has associated products.
        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'delete' => 'This category cannot be deleted because it has products attached to it.',
            ]);
        }

        $category->delete();
    }
}
