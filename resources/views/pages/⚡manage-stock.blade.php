<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Computed;
use App\Services\StockMovementService;
use App\Models\Product;
use App\Enums\StockMovementType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component {
    
    public $product_id = '';
    public $type = StockMovementType::IN->value;
    public $quantity = '';
    public $note = '';

    protected function rules()
    {
        return [
            'product_id' => [
                'required',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'type' => [
                'required',
                Rule::enum(StockMovementType::class),
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function updatedProductId(): void
    {
        $this->resetValidation('product_id');
    }

    public function save(StockMovementService $service)
    {
        $this->validate();

        try {
            $product = Product::findOrFail($this->product_id);
            $service->recordMovement($product, [
                'type' => $this->type,
                'quantity' => $this->quantity,
                'note' => $this->note,
            ]);

            session()->flash('message', 'Stock movement recorded successfully.');
            $this->reset(['quantity', 'note']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Catch the negative stock error from the service
            $this->addError('quantity', $e->validator->errors()->first());
        }
    }

    #[Computed]
    public function productOptions(): Collection
    {
        $products = Product::query()
            ->orderBy('name')
            ->get();

        return $products->map(fn (Product $product) => [
            'value' => (string) $product->id,
            'label' => "{$product->name} (SKU: {$product->sku}) - Current: {$product->quantity}",
        ]);
    }

    public function render(): View
    {
        return $this->view();
    }
};
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h2 class="text-xl font-semibold text-gray-900 mb-6">Record Stock Movement</h2>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Product <span class="text-red-500" aria-hidden="true">*</span></label>
                <x-searchable-select
                    class="mt-1"
                    model="product_id"
                    :live="true"
                    :options="$this->productOptions"
                    placeholder="Search by name or SKU..."
                />

                @error('product_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Movement Type <span class="text-red-500" aria-hidden="true">*</span></label>
                    <select wire:model="type" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="in">Stock In (Receive)</option>
                        <option value="out">Stock Out (Remove)</option>
                    </select>
                    @error('type') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Quantity <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input type="number" wire:model="quantity" min="1" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('quantity') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Note (Optional)</label>
                <textarea wire:model="note" rows="3" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g., Received new shipment, damaged goods, etc."></textarea>
                @error('note') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md text-sm font-medium hover:bg-indigo-700">
                <span wire:loading.remove wire:target="save">Record Movement</span>
                <span wire:loading wire:target="save">Recording...</span>
            </button>
        </form>
    </div>
</div>