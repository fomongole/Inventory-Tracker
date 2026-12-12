<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Categories
        $electronics = Category::updateOrCreate(
            ['name' => 'Electronics', 'parent_id' => null],
            ['description' => 'Gadgets and devices']
        );
        $computers = Category::updateOrCreate(
            ['name' => 'Computers', 'parent_id' => $electronics->id],
            ['description' => 'Desktop and portable computers']
        );
        $laptops = Category::updateOrCreate(
            ['name' => 'Laptops', 'parent_id' => $computers->id],
            ['description' => 'Portable computers']
        );
        $stationery = Category::updateOrCreate(
            ['name' => 'Stationery', 'parent_id' => null],
            ['description' => 'Office and school supplies']
        );

        // 2. Create Products (Initial quantity is 0, as per our logic)
        $laptop = Product::updateOrCreate(
            ['sku' => 'LAP-001'],
            [
                'category_id' => $laptops->id,
                'name' => 'Lenovo ThinkPad',
                'description' => '14 inch business laptop',
                'cost_price' => 500.00,
                'selling_price' => 750.00,
                'quantity' => 3,
                'low_stock_threshold' => 5,
            ]
        );

        $pen = Product::updateOrCreate(
            ['sku' => 'PEN-001'],
            [
                'category_id' => $stationery->id,
                'name' => 'Bic Ballpoint Pen',
                'description' => 'Blue ink pen',
                'cost_price' => 0.50,
                'selling_price' => 1.50,
                'quantity' => 40,
                'low_stock_threshold' => 50,
            ]
        );

        // 3. Create Stock Movements (Simulating real stock)
        // Stock In for Laptop (3 items)
        if (! $laptop->stockMovements()->exists()) {
            StockMovement::create([
                'product_id' => $laptop->id,
                'type' => StockMovementType::IN,
                'quantity' => 3,
                'previous_quantity' => 0,
                'new_quantity' => 3,
                'note' => 'Initial shipment',
            ]);
        }

        // Stock In for Pens (100 items)
        if (! $pen->stockMovements()->exists()) {
            StockMovement::create([
                'product_id' => $pen->id,
                'type' => StockMovementType::IN,
                'quantity' => 100,
                'previous_quantity' => 0,
                'new_quantity' => 100,
                'note' => 'Bulk order',
            ]);

            StockMovement::create([
                'product_id' => $pen->id,
                'type' => StockMovementType::OUT,
                'quantity' => 60,
                'previous_quantity' => 100,
                'new_quantity' => 40,
                'note' => 'Issued to sales team',
            ]);
        }

        $productTypesByCategory = [
            $laptops->id => [
                'ThinkPad Laptop',
                'MacBook Air',
                'Chromebook',
                'Ultrabook',
                'Gaming Laptop',
                'Business Laptop',
                '2-in-1 Laptop',
                'Workstation Laptop',
            ],
            $computers->id => [
                'Desktop Computer',
                'Computer Monitor',
                'Mechanical Keyboard',
                'Wireless Mouse',
                'Webcam',
                'USB-C Dock',
                'External SSD',
                'Network Adapter',
            ],
            $stationery->id => [
                'Ballpoint Pen Pack',
                'A4 Notebook',
                'Printer Paper Ream',
                'Highlighter Set',
                'Sticky Notes Pack',
                'Ring Binder',
                'Pencil Set',
                'Whiteboard Marker Pack',
            ],
        ];
        $categoryIds = array_keys($productTypesByCategory);
        $stockMovementService = app(StockMovementService::class);
        $faker = fake();

        foreach (range(1, 100) as $index) {
            $categoryId = $categoryIds[($index - 1) % count($categoryIds)];
            $productTypes = $productTypesByCategory[$categoryId];
            $productType = $productTypes[
                intdiv($index - 1, count($categoryIds)) % count($productTypes)
            ];
            $costPrice = $faker->randomFloat(2, 5, 500);
            $sellingPrice = round($costPrice * $faker->randomFloat(2, 1.1, 1.8), 2);

            $product = Product::withTrashed()->firstOrCreate(
                ['sku' => sprintf('DEMO-%04d', $index)],
                [
                    'category_id' => $categoryId,
                    'name' => sprintf('%s %03d', $productType, $index),
                    'description' => $faker->sentence(),
                    'cost_price' => $costPrice,
                    'selling_price' => $sellingPrice,
                    'quantity' => 0,
                    'low_stock_threshold' => $faker->numberBetween(5, 30),
                ]
            );

            if (! $product->wasRecentlyCreated) {
                continue;
            }

            $receivedQuantity = $faker->numberBetween(20, 120);
            $stockMovementService->recordMovement($product, [
                'type' => StockMovementType::IN->value,
                'quantity' => $receivedQuantity,
                'note' => 'Demo opening stock',
            ]);

            $issuedQuantity = $faker->numberBetween(0, $receivedQuantity);

            if ($issuedQuantity > 0) {
                $stockMovementService->recordMovement($product, [
                    'type' => StockMovementType::OUT->value,
                    'quantity' => $issuedQuantity,
                    'note' => 'Demo stock issued',
                ]);
            }
        }
    }
}
