<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Computed;
use App\Services\DashboardService;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

new #[Layout('layouts.app')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        return app(DashboardService::class)->getStats();
    }

    #[Computed]
    public function categories(): Collection
    {
        return app(CategoryService::class)->getAllWithPaths();
    }

    #[Computed]
    public function lowStockProducts(): Collection
    {
        $products = app(DashboardService::class)->getLowStockProducts();
        app(CategoryService::class)->setProductCategoryRelations($products, $this->categories);

        return $products;
    }

    public function render(): View
    {
        return $this->view();
    }
};
?>

<div>
    <h2 class="text-2xl font-semibold text-gray-900 mb-6">Dashboard Overview</h2>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
        <!-- Total Products -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-indigo-500 rounded-md p-3 text-white">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Products</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $this->stats['total_products'] }}</dd>
            </div>
        </div>

        <!-- Total Categories -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-green-500 rounded-md p-3 text-white">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Categories</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $this->stats['total_categories'] }}</dd>
            </div>
        </div>

        <!-- Total Stock -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3 text-white">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Stock Items</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $this->stats['total_stock'] }}</dd>
            </div>
        </div>

        <!-- Low Stock -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-red-500 rounded-md p-3 text-white">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Low Stock Alerts</dt>
                <dd class="text-3xl font-semibold text-red-600">{{ $this->stats['low_stock_count'] }}</dd>
            </div>
        </div>
    </div>

    <!-- Low Stock Products List -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-medium text-gray-900">Products Running Low on Stock</h3>
        </div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-white">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Available</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Threshold</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($this->lowStockProducts as $product)
                    <tr wire:key="low-stock-product-{{ $product->id }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $product->name }}</div>
                            <div class="text-sm text-gray-500">{{ $product->sku }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $product->category->full_path }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                {{ $product->quantity }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $product->low_stock_threshold }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-green-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            All products are well stocked!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>