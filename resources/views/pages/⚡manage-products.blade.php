<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\ProductService;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    // Search & Filter
    public $search = '';
    public $filterCategory = '';

    // Form State
    public $name = '';
    public $sku = '';
    public $category_id = '';
    public $description = '';
    public $cost_price = '';
    public $selling_price = '';
    public $low_stock_threshold = 10;
    public $editingProductId = null;

    // Modal State
    public $showModal = false;
    public $confirmingDeletionId = null;

    // Reset pagination when search/filter changes
    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterCategory() { $this->resetPage(); }

    protected function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($this->editingProductId),
            ],
            'category_id' => [
                'required',
                'exists:categories,id',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'cost_price' => [
                'required',
                'numeric',
                'min:0',
            ],
            'selling_price' => [
                'required',
                'numeric',
                'min:0',
            ],
            'low_stock_threshold' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->reset(['name', 'sku', 'category_id', 'description', 'cost_price', 'selling_price', 'low_stock_threshold', 'editingProductId']);
        $this->showModal = true;
    }

    public function edit($id)
    {
        $this->resetValidation();
        $product = Product::findOrFail($id);
        $this->editingProductId = $id;
        $this->name = $product->name;
        $this->sku = $product->sku;
        $this->category_id = (string) $product->category_id;
        $this->description = $product->description;
        $this->cost_price = $product->cost_price;
        $this->selling_price = $product->selling_price;
        $this->low_stock_threshold = $product->low_stock_threshold;
        $this->showModal = true;
    }

    public function save(ProductService $service)
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'sku' => $this->sku,
            'category_id' => $this->category_id,
            'description' => $this->description,
            'cost_price' => $this->cost_price,
            'selling_price' => $this->selling_price,
            'low_stock_threshold' => $this->low_stock_threshold,
        ];

        if ($this->editingProductId) {
            $product = Product::findOrFail($this->editingProductId);
            $service->update($product, $data);
            session()->flash('message', 'Product updated successfully.');
        } else {
            $service->create($data);
            session()->flash('message', 'Product created successfully. Use Stock Management to add quantity.');
        }

        $this->showModal = false;
        $this->reset(['name', 'sku', 'category_id', 'description', 'cost_price', 'selling_price', 'low_stock_threshold', 'editingProductId']);
    }

    public function confirmDelete($id)
    {
        $this->confirmingDeletionId = $id;
    }

    public function delete(ProductService $service)
    {
        $product = Product::findOrFail($this->confirmingDeletionId);
        $service->delete($product);
        session()->flash('message', 'Product deleted successfully.');
        $this->confirmingDeletionId = null;
    }

    public function render(ProductService $service)
    {
        return $this->view([
            'products' => $service->getPaginated($this->search, $this->filterCategory),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }
};
?>

<div>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between sm:items-center mb-6 gap-4">
        <h2 class="text-2xl font-semibold text-gray-900">Products</h2>
        <button wire:click="openModal" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 text-sm font-medium w-full sm:w-auto">
            Add Product
        </button>
    </div>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif

    <!-- Search & Filter -->
    <div class="flex flex-col sm:flex-row gap-4 mb-4">
        <div class="flex-1">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or SKU..." class="w-full rounded-md border border-gray-400 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
        </div>
        <div class="w-full sm:w-64">
            <select wire:model.live="filterCategory" class="w-full rounded-md border border-gray-400 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($products as $product)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $product->name }}</div>
                            <div class="text-sm text-gray-500">SKU: {{ $product->sku }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $product->category->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${{ number_format($product->selling_price, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($product->quantity <= $product->low_stock_threshold)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    {{ $product->quantity }} (Low)
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    {{ $product->quantity }}
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $product->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $product->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $products->links() }}
        </div>
    </div>

    <!-- Create/Edit Modal -->
    @if($showModal)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-lg">
                <h3 class="text-lg font-medium mb-4">{{ $editingProductId ? 'Edit Product' : 'Create Product' }}</h3>
                
                <form wire:submit="save" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Name</label>
                            <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SKU</label>
                            <input type="text" wire:model="sku" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('sku') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Category</label>
                        <select wire:model="category_id" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select Category...</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
                        <textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Cost Price</label>
                            <input type="number" step="0.01" wire:model="cost_price" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('cost_price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Selling Price</label>
                            <input type="number" step="0.01" wire:model="selling_price" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('selling_price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Low Stock Alert</label>
                            <input type="number" wire:model="low_stock_threshold" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('low_stock_threshold') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-indigo-600 rounded-md hover:bg-indigo-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Delete Confirmation Modal -->
    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-sm text-center">
                <h3 class="text-lg font-medium mb-2">Delete Product?</h3>
                <p class="text-sm text-gray-500 mb-6">Are you sure you want to delete this product? All stock history for this product will also be lost.</p>
                <div class="flex justify-center space-x-3">
                    <button wire:click="$set('confirmingDeletionId', null)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm text-white bg-red-600 rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>