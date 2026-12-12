<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body x-data="{ mobileMenuOpen: false }" class="bg-gray-50 flex h-screen overflow-hidden text-gray-900">

    <!-- Mobile Top Bar (Only visible on small screens) -->
    <div class="md:hidden fixed top-0 left-0 right-0 h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 z-50">
        <!-- Brand Name -->
        <span class="text-lg font-bold text-indigo-600">StockFlow</span>
        <button @click="mobileMenuOpen = true" class="text-gray-500 hover:text-gray-700 focus:outline-none">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <!-- Mobile Overlay -->
    <div x-show="mobileMenuOpen" 
         @click="mobileMenuOpen = false" 
         x-transition.opacity 
         class="fixed inset-0 bg-black/50 z-40 md:hidden" 
         style="display: none;"></div>

    <!-- Sidebar -->
    <aside :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'" 
           class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-200 flex flex-col transform transition-transform duration-300 ease-in-out md:relative md:translate-x-0">
        <div class="h-16 flex items-center justify-between px-6 border-b border-gray-200">
            <!-- Brand Name -->
            <span class="text-xl font-bold text-indigo-600">Inventory Tracker</span>
            <!-- Close button for mobile -->
            <button @click="mobileMenuOpen = false" class="md:hidden text-gray-500 hover:text-gray-700">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <a href="/" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('/') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Dashboard
            </a>
            <a href="/categories" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('categories') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Categories
            </a>
            <a href="/products" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('products') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Products
            </a>
            <a href="/stock" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('stock') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Stock Management
            </a>
            <a href="/history" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('history') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Stock History
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">
        <!-- Desktop Header -->
        <header class="h-16 bg-white border-b border-gray-200 hidden md:flex items-center justify-end px-6">
            <!-- Removed the redundant left title, pushed user info to the right -->
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-2">
                    <div class="h-8 w-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-sm">
                        M
                    </div>
                    <span class="text-sm font-medium text-gray-700">Manager</span>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-6 pt-20 md:pt-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>