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
        $electronics = Category::create(['name' => 'Electronics', 'description' => 'Gadgets and devices']);
        $stationery = Category::create(['name' => 'Stationery', 'description' => 'Office and school supplies']);

        // 2. Create Products (Initial quantity is 0, as per our logic)
        $laptop = Product::create([
            'category_id' => $electronics->id,
            'name' => 'Lenovo ThinkPad',
            'sku' => 'LAP-001',
            'description' => '14 inch business laptop',
            'cost_price' => 500.00,
            'selling_price' => 750.00,
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $pen = Product::create([
            'category_id' => $stationery->id,
            'name' => 'Bic Ballpoint Pen',
            'sku' => 'PEN-001',
            'description' => 'Blue ink pen',
            'cost_price' => 0.50,
            'selling_price' => 1.50,
            'quantity' => 0,
            'low_stock_threshold' => 50,
        ]);

        // 3. Create Stock Movements (Simulating real stock)
        // Stock In for Laptop (3 items)
        StockMovement::create([
            'product_id' => $laptop->id,
            'type' => StockMovementType::IN,
            'quantity' => 3,
            'previous_quantity' => 0,
            'new_quantity' => 3,
            'note' => 'Initial shipment',
        ]);
        $laptop->update(['quantity' => 3]); // Manually update for the seeder

        // Stock In for Pens (100 items)
        StockMovement::create([
            'product_id' => $pen->id,
            'type' => StockMovementType::IN,
            'quantity' => 100,
            'previous_quantity' => 0,
            'new_quantity' => 100,
            'note' => 'Bulk order',
        ]);
        $pen->update(['quantity' => 100]);
        
        // Stock Out for Pens (60 items)
        StockMovement::create([
            'product_id' => $pen->id,
            'type' => StockMovementType::OUT,
            'quantity' => 60,
            'previous_quantity' => 100,
            'new_quantity' => 40,
            'note' => 'Issued to sales team',
        ]);
        $pen->update(['quantity' => 40]); // Now pens are low stock (40 < 50)
    }
}