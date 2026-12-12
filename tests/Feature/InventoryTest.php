<?php

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    it('archives a product without deleting its stock history', function () {
        $category = Category::create(['name' => 'Test']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Archived Product',
            'sku' => 'ARCHIVE-1',
            'cost_price' => 10,
            'selling_price' => 20,
            'quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        app(StockMovementService::class)->recordMovement($product, [
            'type' => StockMovementType::IN->value,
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
            ->and(StockMovement::count())->toBe(1);

        $productService->restore($product);

        expect(Product::find($product->id))->not->toBeNull();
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
});
