<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;
use App\Services\ProductService;
use App\Services\CategoryService;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
    public $viewMode = 'active';

    // Modal State
    public $showModal = false;
    public $confirmingDeletionId = null;
    public $confirmingPermanentDeletionId = null;
    public $confirmingRestoreAll = false;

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
                'decimal:0,2',
                'min:0',
            ],
            'selling_price' => [
                'required',
                'numeric',
                'decimal:0,2',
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
        $this->validate($this->rules(), [
            'sku.unique' => 'This SKU is already in use by an active or recycled product.',
        ]);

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

            if ($this->productIsUnchanged($product, $data)) {
                return;
            }

            $service->update($product, $data);
            session()->flash('message', 'Product updated successfully.');
        } else {
            $service->create($data);
            session()->flash('message', 'Product created successfully. Use Stock Management to add quantity.');
        }

        $this->showModal = false;
        $this->reset(['name', 'sku', 'category_id', 'description', 'cost_price', 'selling_price', 'low_stock_threshold', 'editingProductId']);
    }

    private function productIsUnchanged(Product $product, array $data): bool
    {
        return $product->name === $data['name']
            && $product->sku === $data['sku']
            && (string) $product->category_id === (string) $data['category_id']
            && ($product->description ?? '') === ($data['description'] ?? '')
            && $this->normalizeMoney($product->cost_price) === $this->normalizeMoney($data['cost_price'])
            && $this->normalizeMoney($product->selling_price) === $this->normalizeMoney($data['selling_price'])
            && (int) $product->low_stock_threshold === (int) $data['low_stock_threshold'];
    }

    private function normalizeMoney(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeletionId = $id;
    }

    public function delete(ProductService $service): void
    {
        try {
            $product = Product::findOrFail($this->confirmingDeletionId);
            $service->delete($product);
            session()->flash('message', 'Product moved to the recycle bin.');
        } catch (ValidationException $exception) {
            session()->flash('error', $exception->validator->errors()->first('delete'));
        }

        $this->confirmingDeletionId = null;
    }

    public function restoreAll(ProductService $service)
    {
        $restoredCount = $service->restoreAll();
        $this->confirmingRestoreAll = false;

        if ($restoredCount === 0) {
            session()->flash('error', 'The Recycle Bin is empty.');

            return;
        }

        $message = $restoredCount === 1
            ? '1 product restored successfully.'
            : "{$restoredCount} products restored successfully.";

        session()->flash('message', $message);
        $this->resetPage();
    }

    public function confirmRestoreAll()
    {
        $this->confirmingRestoreAll = true;
    }

    public function restoreProduct($id, ProductService $service)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $service->restore($product);
        session()->flash('message', 'Product restored successfully.');
        $this->resetPage();
    }

    public function confirmPermanentDelete($id)
    {
        $this->confirmingPermanentDeletionId = $id;
    }

    public function permanentlyDelete(ProductService $service): void
    {
        try {
            $product = Product::onlyTrashed()->findOrFail($this->confirmingPermanentDeletionId);
            $service->permanentlyDelete($product);
            session()->flash('message', 'Product permanently deleted.');
        } catch (ValidationException $exception) {
            session()->flash('error', $exception->validator->errors()->first('delete'));
        }

        $this->confirmingPermanentDeletionId = null;
    }

    public function setViewMode($mode)
    {
        $this->viewMode = $mode === 'archive' ? 'archive' : 'active';
        $this->resetPage();
    }

    #[Computed]
    public function categories(): Collection
    {
        return app(CategoryService::class)->getAllWithPaths();
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $categoryService = app(CategoryService::class);
        $productService = app(ProductService::class);
        $products = $this->viewMode === 'archive'
            ? $productService->getArchivedPaginated($this->search)
            : $productService->getPaginated($this->search, $this->filterCategory);

        $categoryService->setProductCategoryRelations($products, $this->categories);

        return $products;
    }

    #[Computed]
    public function archivedProductCount(): int
    {
        return $this->viewMode === 'archive'
            ? app(ProductService::class)->getArchivedCount()
            : 0;
    }

    public function render(): View
    {
        return $this->view();
    }
};
?>

<div>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between sm:items-center mb-6 gap-4">
        <h2 class="text-2xl font-semibold text-gray-900">Products</h2>
        @if($viewMode === 'active')
            <button wire:click="openModal" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 text-sm font-medium w-full sm:w-auto">
                Add Product
            </button>
        @elseif($this->archivedProductCount > 1)
            <button wire:click="confirmRestoreAll" class="bg-green-700 text-white px-4 py-2 rounded-md hover:bg-green-800 text-sm font-medium w-full sm:w-auto">
                Restore All
            </button>
        @endif
    </div>

    <div class="flex gap-2 mb-4">
        <button
            wire:click="setViewMode('active')"
            class="px-4 py-2 rounded-md text-sm font-medium {{ $viewMode === 'active' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}"
        >
            Active Products
        </button>
        <button
            wire:click="setViewMode('archive')"
            class="px-4 py-2 rounded-md text-sm font-medium {{ $viewMode === 'archive' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}"
        >
            Recycle Bin
        </button>
    </div>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
    @endif
    <!-- Search & Filter -->
    <div class="flex flex-col sm:flex-row gap-4 mb-4">
        <div class="flex-1">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or SKU..." class="w-full rounded-md border border-gray-400 px-3 py-2 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
        </div>
        @if($viewMode === 'active')
            <div class="w-full sm:w-64">
                <x-searchable-select
                    model="filterCategory"
                    :live="true"
                    :options="$this->categories->map(fn ($category) => ['value' => $category->id, 'label' => $category->full_path])"
                    placeholder="All Categories"
                    empty-label="All Categories"
                />
            </div>
        @endif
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
                @forelse ($this->products as $product)
                    <tr wire:key="product-{{ $product->id }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $product->name }}</div>
                            <div class="text-sm text-gray-500">SKU: {{ $product->sku }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $product->category->full_path }}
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
                            @if($viewMode === 'archive')
                                <button wire:click="restoreProduct({{ $product->id }})" class="text-green-700 hover:text-green-900 mr-3">Restore</button>
                                @if($product->quantity === 0 && $product->stock_movements_count === 0)
                                    <button wire:click="confirmPermanentDelete({{ $product->id }})" class="text-red-600 hover:text-red-900">Permanently Delete</button>
                                @endif
                            @else
                                <button wire:click="edit({{ $product->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                                <button wire:click="confirmDelete({{ $product->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                            @endif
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
            {{ $this->products->links() }}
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
                            <label class="block text-sm font-medium text-gray-700">Name <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">SKU <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="text" wire:model="sku" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('sku') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Category <span class="text-red-500" aria-hidden="true">*</span></label>
                        <x-searchable-select
                            class="mt-1"
                            model="category_id"
                            :options="$this->categories->map(fn ($category) => ['value' => $category->id, 'label' => $category->full_path])"
                            placeholder="Select Category..."
                        />
                        @error('category_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
                        <textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Cost Price <span class="text-red-500" aria-hidden="true">*</span></label>
                            <x-money-input model="cost_price" aria-label="Cost Price" />
                            @error('cost_price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Selling Price <span class="text-red-500" aria-hidden="true">*</span></label>
                            <x-money-input model="selling_price" aria-label="Selling Price" />
                            @error('selling_price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Low Stock Alert <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="number" wire:model="low_stock_threshold" class="mt-1 block w-full rounded-md border border-gray-400 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('low_stock_threshold') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                        <button
                            type="submit"
                            @if($editingProductId)
                                disabled
                                x-bind:disabled="! $wire.$dirty(['name', 'sku', 'category_id', 'description', 'cost_price', 'selling_price', 'low_stock_threshold'])"
                            @endif
                            class="px-4 py-2 text-sm text-white bg-indigo-600 rounded-md hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >Save</button>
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
                <p class="text-sm text-gray-500 mb-6">This product will move to the recycle bin, where it can be restored later.</p>
                <div class="flex justify-center space-x-3">
                    <button wire:click="$set('confirmingDeletionId', null)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm text-white bg-red-600 rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif

    @if($confirmingPermanentDeletionId)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-sm text-center">
                <h3 class="text-lg font-medium mb-2">Permanently Delete Product?</h3>
                <p class="text-sm text-gray-500 mb-6">This cannot be undone. Only products in the Recycle Bin with zero stock and no stock movement history can be permanently deleted.</p>
                <div class="flex justify-center space-x-3">
                    <button wire:click="$set('confirmingPermanentDeletionId', null)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                    <button wire:click="permanentlyDelete" class="px-4 py-2 text-sm text-white bg-red-600 rounded-md hover:bg-red-700">Permanently Delete</button>
                </div>
            </div>
        </div>
    @endif

    @if($confirmingRestoreAll)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-lg p-6 w-full max-w-sm text-center">
                <h3 class="text-lg font-medium mb-2">Restore All Products?</h3>
                <p class="text-sm text-gray-500 mb-6">All products in the Recycle Bin will be restored and returned to the active products list.</p>
                <div class="flex justify-center space-x-3">
                    <button wire:click="$set('confirmingRestoreAll', false)" class="px-4 py-2 text-sm text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">Cancel</button>
                    <button wire:click="restoreAll" class="px-4 py-2 text-sm text-white bg-green-700 rounded-md hover:bg-green-800">Restore All</button>
                </div>
            </div>
        </div>
    @endif
</div>