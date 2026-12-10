<?php

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

        expect(fn() => $service->delete($category))
            ->toThrow(\Illuminate\Validation\ValidationException::class);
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
        expect(\App\Models\StockMovement::count())->toBe(1);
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

        expect(fn() => $service->recordMovement($product, [
            'type' => StockMovementType::OUT->value,
            'quantity' => 10, // Trying to remove 10 when only 5 available
        ]))->toThrow(\Illuminate\Validation\ValidationException::class);
    });
});