<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public function recordMovement(Product $product, array $data): StockMovement
    {
        return DB::transaction(function () use ($product, $data) {
            $type = StockMovementType::from($data['type']);
            $quantity = (int) $data['quantity'];
            $previousQuantity = $product->quantity;

            // Prevent negative stock
            if ($type === StockMovementType::OUT && $quantity > $previousQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot remove {$quantity} items. Only {$previousQuantity} available in stock.",
                ]);
            }

            // Calculate new quantity
            $newQuantity = $type === StockMovementType::IN
                ? $previousQuantity + $quantity
                : $previousQuantity - $quantity;

            // Update the product
            $product->update(['quantity' => $newQuantity]);

            // Record the history log
            return StockMovement::create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity' => $quantity,
                'previous_quantity' => $previousQuantity,
                'new_quantity' => $newQuantity,
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    public function getHistory(?string $search = null, ?string $filterType = null): LengthAwarePaginator
    {
        return StockMovement::query()
            ->with('product')
            ->when($search, function ($query, $search) {
                $productIds = Product::withTrashed()
                    ->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    })
                    ->select('id');

                $query->whereIn('product_id', $productIds);
            })
            ->when($filterType, function ($query, $filterType) {
                $query->where('type', $filterType);
            })
            ->latest()
            ->paginate(10);
    }
}
