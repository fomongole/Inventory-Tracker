<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'parent_id'])]
class Category extends Model
{
    use HasFactory;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected function fullPath(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $names = [];
                $visited = [];
                $category = $this;

                while ($category !== null && ! isset($visited[$category->getKey()])) {
                    $visited[$category->getKey()] = true;
                    $names[] = $category->name;
                    $category = $category->parent;
                }

                return implode(' › ', array_reverse($names));
            },
        );
    }

    public function descendantIds(): array
    {
        $categoryId = $this->getKey();

        if ($categoryId === null) {
            return [];
        }

        $descendantIds = [];
        $frontier = [$categoryId];
        $visited = [(string) $categoryId => true];

        while ($frontier !== []) {
            $childIds = self::query()
                ->whereIn('parent_id', $frontier)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $frontier = [];

            foreach ($childIds as $childId) {
                $key = (string) $childId;

                if (isset($visited[$key])) {
                    continue;
                }

                $visited[$key] = true;
                $frontier[] = $childId;
                $descendantIds[] = $childId;
            }
        }

        return $descendantIds;
    }
}