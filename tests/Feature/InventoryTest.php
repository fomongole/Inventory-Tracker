<?php

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\StockMovementService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

describe('Category Management', function () {
    it('prevents deleting a category with products', function () {
        $category = Category::create(['name' => 'Electronics']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop',
            'sku' => 'LAP-1',
            'cost_price' => 100,
            'selling_price' => 150,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $service = app(CategoryService::class);

        expect(fn () => $service->delete($category))
            ->toThrow(ValidationException::class);
    });

    it('prevents deleting a category with recycled products', function () {
        $category = Category::create(['name' => 'Archived Products']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Recycled Product',
            'sku' => 'RECYCLED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        expect(fn () => app(CategoryService::class)->delete($category))
            ->toThrow(ValidationException::class);
        expect(Category::find($category->id))->not->toBeNull();
    });

    it('creates nested categories and displays their full path', function () {
        $electronics = Category::create(['name' => 'Electronics']);
        $computers = Category::create([
            'name' => 'Computers',
            'parent_id' => $electronics->id,
        ]);

        Livewire::test('pages::⚡manage-categories')
            ->call('openModal')
            ->assertSee('Electronics › Computers')
            ->set('name', 'Laptops')
            ->set('parent_id', (string) $computers->id)
            ->call('save')
            ->assertSee('Electronics › Computers › Laptops');

        $laptops = Category::where('name', 'Laptops')->firstOrFail();

        expect($laptops->parent_id)->toBe($computers->id)
            ->and($laptops->full_path)->toBe('Electronics › Computers › Laptops')
            ->and($electronics->descendantIds())->toContain($computers->id, $laptops->id);
    });

    it('scopes category name uniqueness to the parent category', function () {
        $electronics = Category::create(['name' => 'Electronics']);
        $stationery = Category::create(['name' => 'Stationery']);

        $component = Livewire::test('pages::⚡manage-categories')
            ->call('openModal')
            ->set('name', 'Accessories')
            ->set('parent_id', (string) $electronics->id)
            ->call('save')
            ->assertSee('Electronics › Accessories')
            ->call('openModal')
            ->set('name', 'Accessories')
            ->set('parent_id', (string) $stationery->id)
            ->call('save')
            ->assertSee('Stationery › Accessories');

        $component->call('openModal')
            ->set('name', 'Accessories')
            ->set('parent_id', (string) $electronics->id)
            ->call('save')
            ->assertHasErrors(['name' => 'unique']);

        $component->call('openModal')
            ->set('name', 'Electronics')
            ->call('save')
            ->assertHasErrors(['name' => 'unique']);

        expect(fn () => Category::create([
            'name' => 'Accessories',
            'parent_id' => $electronics->id,
        ]))->toThrow(QueryException::class);

        expect(fn () => Category::create(['name' => 'Electronics']))
            ->toThrow(QueryException::class);
    });

    it('does not report success when a category edit has no changes', function () {
        $category = Category::create([
            'name' => 'Office',
            'description' => 'Office supplies',
        ]);

        Livewire::test('pages::⚡manage-categories')
            ->call('edit', $category->id)
            ->call('save')
            ->assertSet('showModal', true)
            ->assertDontSee('Category updated successfully.')
            ->set('name', 'Office Supplies')
            ->call('save')
            ->assertSee('Category updated successfully.')
            ->assertSet('showModal', false);

        expect($category->fresh()->name)->toBe('Office Supplies');
    });

    it('prevents assigning a category to itself or one of its descendants', function () {
        $category = Category::create(['name' => 'Electronics']);
        $child = $category->children()->create(['name' => 'Computers']);
        $grandchild = $child->children()->create(['name' => 'Laptops']);

        $component = Livewire::test('pages::⚡manage-categories')
            ->call('edit', $category->id)
            ->set('parent_id', (string) $category->id)
            ->call('save')
            ->assertHasErrors(['parent_id' => 'not_in'])
            ->assertSee('A category cannot be its own parent');

        $component->set('parent_id', (string) $grandchild->id)
            ->call('save')
            ->assertHasErrors(['parent_id' => 'not_in']);

        expect(fn () => app(CategoryService::class)->update($category, [
            'parent_id' => $grandchild->id,
        ]))->toThrow(ValidationException::class);

        expect($category->fresh()->parent_id)->toBeNull();
    });

    it('returns descendants from a loaded category map without querying', function () {
        $electronics = Category::create(['name' => 'Electronics']);
        $computers = $electronics->children()->create(['name' => 'Computers']);
        $laptops = $computers->children()->create(['name' => 'Laptops']);
        $gamingLaptops = $laptops->children()->create(['name' => 'Gaming Laptops']);
        $service = app(CategoryService::class);
        $categories = $service->getAllWithPaths();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $descendantIds = $service->getDescendantIdsFromMap($categories, $electronics->id);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($descendantIds)->toBe([$computers->id, $laptops->id, $gamingLaptops->id])
            ->and($queryCount)->toBe(0);
    });

    it('blocks deleting a category tree when a descendant has a product', function () {
        $category = Category::create(['name' => 'Electronics']);
        $child = $category->children()->create(['name' => 'Computers']);
        $grandchild = $child->children()->create(['name' => 'Laptops']);
        $product = Product::create([
            'category_id' => $grandchild->id,
            'name' => 'Laptop',
            'sku' => 'TREE-ACTIVE-1',
            'cost_price' => 100,
            'selling_price' => 150,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        expect(fn () => app(CategoryService::class)->delete($category))
            ->toThrow(ValidationException::class);

        expect(Category::count())->toBe(3)
            ->and(Product::find($product->id))->not->toBeNull();
    });

    it('blocks deleting a category tree when a descendant has a recycled product', function () {
        $category = Category::create(['name' => 'Electronics']);
        $child = $category->children()->create(['name' => 'Computers']);
        $product = Product::create([
            'category_id' => $child->id,
            'name' => 'Archived Computer',
            'sku' => 'TREE-ARCHIVED-1',
            'cost_price' => 100,
            'selling_price' => 150,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        expect(fn () => app(CategoryService::class)->delete($category))
            ->toThrow(ValidationException::class);

        expect(Category::count())->toBe(2)
            ->and(Product::withTrashed()->find($product->id))->not->toBeNull();
    });

    it('deletes an empty category tree and confirms how many descendants will be deleted', function () {
        $category = Category::create(['name' => 'Electronics']);
        $child = $category->children()->create(['name' => 'Computers']);
        $child->children()->create(['name' => 'Laptops']);

        Livewire::test('pages::⚡manage-categories')
            ->call('confirmDelete', $category->id)
            ->assertSee('Deleting this category will also delete 2 sub-categories.')
            ->call('delete')
            ->assertSee('Category deleted successfully.');

        expect(Category::count())->toBe(0);
    });
});

describe('Product Management', function () {
    it('defaults quantity to zero on creation', function () {
        $category = Category::create(['name' => 'Test']);
        $service = app(ProductService::class);

        $product = $service->create([
            'category_id' => $category->id,
            'name' => 'Test Product',
            'sku' => 'TEST-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'low_stock_threshold' => 5,
        ]);

        expect($product->quantity)->toBe(0);
    });

    it('explains that a recycled product is using the requested SKU', function () {
        $category = Category::create(['name' => 'SKU Validation']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Recycled Product',
            'sku' => 'RECYCLED-SKU',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        Livewire::test('pages::⚡manage-products')
            ->call('openModal')
            ->set('name', 'New Product')
            ->set('sku', 'RECYCLED-SKU')
            ->set('category_id', $category->id)
            ->set('cost_price', '10')
            ->set('selling_price', '20')
            ->set('low_stock_threshold', 5)
            ->call('save')
            ->assertHasErrors(['sku' => 'unique'])
            ->assertSee('This SKU is already in use by an active or recycled product.');

        expect(Product::withTrashed()->count())->toBe(1);
    });

    it('does not report success when a product edit has no changes', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Unchanged Product'])->id,
            'name' => 'Original Product',
            'sku' => 'UNCHANGED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        Livewire::test('pages::⚡manage-products')
            ->call('edit', $product->id)
            ->set('cost_price', '10')
            ->call('save')
            ->assertSet('showModal', true)
            ->assertDontSee('Product updated successfully.')
            ->set('name', 'Updated Product')
            ->call('save')
            ->assertSee('Product updated successfully.')
            ->assertSet('showModal', false);

        expect($product->fresh()->name)->toBe('Updated Product');
    });

    it('requires money values to have at most two decimal places', function () {
        $category = Category::create(['name' => 'Money Precision']);

        Livewire::test('pages::⚡manage-products')
            ->call('openModal')
            ->set('name', 'Precise Product')
            ->set('sku', 'PRECISE-1')
            ->set('category_id', $category->id)
            ->set('cost_price', '1.239')
            ->set('selling_price', '2.999')
            ->set('low_stock_threshold', 5)
            ->call('save')
            ->assertHasErrors([
                'cost_price' => 'decimal',
                'selling_price' => 'decimal',
            ]);

        expect(Product::count())->toBe(0);
    });

    it('assigns products to nested categories and filters by all descendants', function () {
        $electronics = Category::create(['name' => 'Electronics']);
        $computers = $electronics->children()->create(['name' => 'Computers']);
        $laptops = $computers->children()->create(['name' => 'Laptops']);
        $stationery = Category::create(['name' => 'Stationery']);

        Livewire::test('pages::⚡manage-products')
            ->call('openModal')
            ->assertSee('Electronics › Computers › Laptops')
            ->set('name', 'Laptop')
            ->set('sku', 'NESTED-LAPTOP-1')
            ->set('category_id', (string) $laptops->id)
            ->set('cost_price', '100')
            ->set('selling_price', '150')
            ->set('low_stock_threshold', 5)
            ->call('save')
            ->assertSee('Electronics › Computers › Laptops');

        Livewire::test('pages::⚡dashboard')
            ->assertSee('Electronics › Computers › Laptops');

        Product::create([
            'category_id' => $computers->id,
            'name' => 'Desktop',
            'sku' => 'NESTED-DESKTOP-1',
            'cost_price' => 100,
            'selling_price' => 150,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        Product::create([
            'category_id' => $stationery->id,
            'name' => 'Pen',
            'sku' => 'OTHER-CATEGORY-1',
            'cost_price' => 1,
            'selling_price' => 2,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        Livewire::test('pages::⚡manage-products')
            ->set('filterCategory', (string) $electronics->id)
            ->assertSee('SKU: NESTED-LAPTOP-1')
            ->assertSee('SKU: NESTED-DESKTOP-1')
            ->assertSee('Electronics › Computers › Laptops')
            ->assertDontSee('SKU: OTHER-CATEGORY-1');
    });

    it('renders full paths without query growth as categories and products are added', function () {
        $electronics = Category::create(['name' => 'Electronics']);
        $computers = $electronics->children()->create(['name' => 'Computers']);
        $laptops = $computers->children()->create(['name' => 'Laptops']);
        $gamingLaptops = $laptops->children()->create(['name' => 'Gaming Laptops']);
        $expectedPath = 'Electronics › Computers › Laptops › Gaming Laptops';

        $createProduct = function (Category $category, string $sku): Product {
            return Product::create([
                'category_id' => $category->id,
                'name' => $sku,
                'sku' => $sku,
                'cost_price' => 100,
                'selling_price' => 150,
                'quantity' => 0,
                'low_stock_threshold' => 5,
            ]);
        };

        $createProduct($gamingLaptops, 'PATH-ACTIVE-1');
        $createProduct($gamingLaptops, 'PATH-ARCHIVED-1')->delete();

        $measureQueryCount = function (callable $render): int {
            DB::flushQueryLog();
            $render();

            return count(DB::getQueryLog());
        };

        $renderPages = function () use ($measureQueryCount, $expectedPath): array {
            return [
                'products' => $measureQueryCount(
                    fn () => Livewire::test('pages::⚡manage-products')
                        ->call('openModal')
                        ->assertSee($expectedPath)
                ),
                'recycleBin' => $measureQueryCount(
                    fn () => Livewire::test('pages::⚡manage-products')
                        ->call('setViewMode', 'archive')
                        ->assertSee($expectedPath)
                ),
                'categories' => $measureQueryCount(
                    fn () => Livewire::test('pages::⚡manage-categories')
                        ->call('openModal')
                        ->assertSee($expectedPath)
                ),
                'dashboard' => $measureQueryCount(
                    fn () => Livewire::test('pages::⚡dashboard')->assertSee($expectedPath)
                ),
            ];
        };

        DB::enableQueryLog();
        $initialQueryCounts = $renderPages();

        foreach (range(1, 12) as $index) {
            $category = $gamingLaptops->children()->create([
                'name' => "Accessories {$index}",
            ]);
            $product = $createProduct($category, sprintf('PATH-NESTED-%02d', $index));

            if ($index === 1) {
                $product->delete();
            }
        }

        $expandedQueryCounts = $renderPages();
        DB::disableQueryLog();

        expect($expandedQueryCounts)->toBe($initialQueryCounts);

        Livewire::test('pages::⚡manage-categories')
            ->assertDontSee('Accessories 4')
            ->call('gotoPage', 2)
            ->assertSee('Accessories 4');
    });

    it('archives a product without deleting its stock history', function () {
        $category = Category::create(['name' => 'Test']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Archived Product',
            'sku' => 'ARCHIVE-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 2,
        ]);

        app(StockMovementService::class)->recordMovement($product, [
            'type' => StockMovementType::IN->value,
            'quantity' => 5,
        ]);
        app(StockMovementService::class)->recordMovement($product, [
            'type' => StockMovementType::OUT->value,
            'quantity' => 5,
        ]);

        $productService = app(ProductService::class);
        Livewire::test('pages::⚡manage-products')
            ->call('confirmDelete', $product->id)
            ->assertSee('Delete Product?')
            ->call('delete')
            ->assertSee('Product moved to the recycle bin.');

        expect(Product::find($product->id))->toBeNull()
            ->and(Product::withTrashed()->find($product->id))->not->toBeNull()
            ->and(StockMovement::count())->toBe(2);

        $productService->restore($product);

        expect(Product::find($product->id))->not->toBeNull();
    });

    it('prevents deleting products with remaining stock', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Stocked Products'])->id,
            'name' => 'Stocked Product',
            'sku' => 'STOCKED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 3,
            'low_stock_threshold' => 5,
        ]);

        Livewire::test('pages::⚡manage-products')
            ->call('confirmDelete', $product->id)
            ->call('delete')
            ->assertSet('confirmingDeletionId', null)
            ->assertDontSee('Delete Product?')
            ->assertSee('Products with stock cannot be deleted.');

        expect(Product::find($product->id))->not->toBeNull()
            ->and(Product::onlyTrashed()->count())->toBe(0);
    });

    it('restores all archived products without changing active products', function () {
        $category = Category::create(['name' => 'Restore']);
        foreach (['RESTORE-1', 'RESTORE-2'] as $sku) {
            Product::create([
                'category_id' => $category->id,
                'name' => $sku,
                'sku' => $sku,
                'cost_price' => 10,
                'selling_price' => 20,
                'quantity' => 0,
                'low_stock_threshold' => 5,
            ])->delete();
        }
        $activeProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'ACTIVE-1',
            'sku' => 'ACTIVE-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $restoredCount = app(ProductService::class)->restoreAll();

        expect($restoredCount)->toBe(2)
            ->and(Product::onlyTrashed()->count())->toBe(0)
            ->and($activeProduct->fresh()->trashed())->toBeFalse();
    });

    it('shows Restore All only when multiple products are in the recycle bin', function () {
        $category = Category::create(['name' => 'Recycle Bin']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Archived Product',
            'sku' => 'ARCHIVED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        Livewire::test('pages::⚡manage-products')
            ->call('setViewMode', 'archive')
            ->assertDontSee('Restore All');

        Product::create([
            'category_id' => $category->id,
            'name' => 'Second Archived Product',
            'sku' => 'ARCHIVED-2',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ])->delete();

        $component = Livewire::test('pages::⚡manage-products')
            ->call('setViewMode', 'archive')
            ->assertSee('Restore All')
            ->call('confirmRestoreAll')
            ->assertSee('Restore All Products?');

        expect(Product::onlyTrashed()->count())->toBe(2);

        $component->call('restoreAll')
            ->assertSee('2 products restored successfully.');

        expect(Product::onlyTrashed()->count())->toBe(0);
    });

    it('permanently deletes an archived product with zero stock and no movement history', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Unused'])->id,
            'name' => 'Unused Product',
            'sku' => 'UNUSED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        app(ProductService::class)->permanentlyDelete($product);

        expect(Product::withTrashed()->find($product->id))->toBeNull();
    });

    it('blocks permanent deletion when an archived product has stock movement history', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Tracked'])->id,
            'name' => 'Tracked Product',
            'sku' => 'TRACKED-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovementType::IN,
            'quantity' => 1,
            'previous_quantity' => 0,
            'new_quantity' => 1,
            'note' => 'Received',
        ]);
        $product->delete();

        expect(fn () => app(ProductService::class)->permanentlyDelete($product))
            ->toThrow(ValidationException::class);
        expect(Product::withTrashed()->find($product->id))->not->toBeNull()
            ->and(StockMovement::count())->toBe(1);
    });

    it('shows an error and closes the modal when permanent deletion is blocked', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Tracked Modal'])->id,
            'name' => 'Tracked Product',
            'sku' => 'TRACKED-MODAL-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovementType::IN,
            'quantity' => 1,
            'previous_quantity' => 0,
            'new_quantity' => 1,
            'note' => 'Received',
        ]);
        $product->delete();

        Livewire::test('pages::⚡manage-products')
            ->call('setViewMode', 'archive')
            ->call('confirmPermanentDelete', $product->id)
            ->assertSee('Permanently Delete Product?')
            ->call('permanentlyDelete')
            ->assertSee('Only archived products with zero stock and no stock movement history can be permanently deleted.')
            ->assertSet('confirmingPermanentDeletionId', null)
            ->assertDontSee('Permanently Delete Product?');

        expect(Product::withTrashed()->find($product->id))->not->toBeNull()
            ->and(StockMovement::count())->toBe(1);
    });

    it('blocks permanent deletion when an archived product still has stock', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'In Stock'])->id,
            'name' => 'In Stock Product',
            'sku' => 'IN-STOCK-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 3,
            'low_stock_threshold' => 5,
        ]);
        $product->delete();

        expect(fn () => app(ProductService::class)->permanentlyDelete($product))
            ->toThrow(ValidationException::class);
        expect(Product::withTrashed()->find($product->id))->not->toBeNull();
    });
});

describe('Stock Management', function () {
    it('records stock movements through the searchable product selector', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Searchable Stock'])->id,
            'name' => 'Available Product',
            'sku' => 'ACTIVE-STOCK-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $archivedProduct = Product::create([
            'category_id' => Category::create(['name' => 'Archived Searchable Stock'])->id,
            'name' => 'Archived Product',
            'sku' => 'ARCHIVED-STOCK-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
        $archivedProduct->delete();

        Livewire::test('pages::⚡manage-stock')
            ->assertSee('Available Product (SKU: ACTIVE-STOCK-1) - Current: 0')
            ->assertDontSee('Archived Product (SKU: ARCHIVED-STOCK-1) - Current: 0')
            ->set('product_id', (string) $product->id)
            ->set('quantity', '4')
            ->call('save')
            ->assertSee('Stock movement recorded successfully.');

        expect($product->fresh()->quantity)->toBe(4)
            ->and(StockMovement::where('product_id', $product->id)->value('quantity'))->toBe(4);
    });

    it('correctly records stock in and increases quantity', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Test'])->id,
            'name' => 'Test',
            'sku' => 'T-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 10,
            'low_stock_threshold' => 5,
        ]);

        $service = app(StockMovementService::class);
        $service->recordMovement($product, [
            'type' => StockMovementType::IN->value,
            'quantity' => 5,
        ]);

        expect($product->fresh()->quantity)->toBe(15);
        expect(StockMovement::count())->toBe(1);
    });

    it('prevents stock from going below zero', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Test'])->id,
            'name' => 'Test',
            'sku' => 'T-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        $service = app(StockMovementService::class);

        expect(fn () => $service->recordMovement($product, [
            'type' => StockMovementType::OUT->value,
            'quantity' => 10, // Trying to remove 10 when only 5 available
        ]))->toThrow(ValidationException::class);
    });

    it('checks current stock instead of a stale product quantity', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Concurrency'])->id,
            'name' => 'Changing Stock',
            'sku' => 'CHANGING-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 5,
            'low_stock_threshold' => 2,
        ]);
        $staleProduct = Product::findOrFail($product->id);
        $product->update(['quantity' => 3]);

        expect(fn () => app(StockMovementService::class)->recordMovement($staleProduct, [
            'type' => StockMovementType::OUT->value,
            'quantity' => 4,
        ]))->toThrow(ValidationException::class);

        expect($product->fresh()->quantity)->toBe(3)
            ->and(StockMovement::count())->toBe(0);
    });

    it('rejects nonpositive quantities when recording stock movements', function () {
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Movement Quantity'])->id,
            'name' => 'Movement Product',
            'sku' => 'MOVEMENT-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        expect(fn () => app(StockMovementService::class)->recordMovement($product, [
            'type' => StockMovementType::IN->value,
            'quantity' => 0,
        ]))->toThrow(ValidationException::class);

        expect($product->fresh()->quantity)->toBe(5)
            ->and(StockMovement::count())->toBe(0);
    });
});
