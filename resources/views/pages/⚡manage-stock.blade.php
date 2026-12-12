<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Services\StockMovementService;
use App\Models\Product;
use App\Enums\StockMovementType;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component {
    
    public $product_id = '';
    public $productSearch = '';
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

    public function selectProduct($id)
    {
        $product = Product::findOrFail($id);
        $this->product_id = $product->id;
        $this->productSearch = '';
        $this->resetValidation('product_id');
    }

    public function clearProduct()
    {
        $this->reset(['product_id', 'productSearch']);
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

    public function render()
    {
        $search = trim($this->productSearch);

        return $this->view([
            'products' => Product::query()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('sku', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->limit(10)
                ->get(),
            'selectedProduct' => $this->product_id ? Product::find($this->product_id) : null,
        ]);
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

                @if ($selectedProduct)
                    <div class="mt-1 flex items-center justify-between rounded-md border border-gray-400 bg-gray-50 px-3 py-2 text-sm shadow-sm">
                        <span>{{ $selectedProduct->name }} (SKU: {{ $selectedProduct->sku }}) - Current: {{ $selectedProduct->quantity }}</span>
                        <button type="button" wire:click="clearProduct" class="text-indigo-600 hover:text-indigo-900 font-medium">Change</button>
                    </div>
                @else
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="productSearch"
                            @focus="open = true"
                            @input="open = true"
                            placeholder="Search by name or SKU..."
                            autocomplete="off"
                            class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <div x-show="open" x-cloak class="absolute z-10 mt-1 w-full max-h-60 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg">
                            @forelse ($products as $product)
                                <button
                                    type="button"
                                    wire:key="product-option-{{ $product->id }}"
                                    wire:click="selectProduct({{ $product->id }})"
                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50"
                                >
                                    {{ $product->name }} (SKU: {{ $product->sku }}) - Current: {{ $product->quantity }}
                                </button>
                            @empty
                                <div class="px-3 py-2 text-sm text-gray-500">No products found.</div>
                            @endforelse

                            @if ($products->count() === 10)
                                <div class="border-t border-gray-100 px-3 py-2 text-xs text-gray-400">Showing the first 10 results. Keep typing to narrow down.</div>
                            @endif
                        </div>
                    </div>
                @endif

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