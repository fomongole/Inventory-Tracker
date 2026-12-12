<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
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
    }
}
