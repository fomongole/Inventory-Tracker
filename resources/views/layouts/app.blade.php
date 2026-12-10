<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Tracker</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-900">

    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col hidden md:flex">
        <div class="h-16 flex items-center px-6 border-b border-gray-200">
            <span class="text-xl font-bold text-indigo-600">Inventory App</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <!-- PRD Page: Dashboard -->
            <a href="/" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('/') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Dashboard
            </a>
            <!-- PRD Page: Categories -->
            <a href="/categories" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('categories') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Categories
            </a>
            <!-- PRD Page: Products -->
            <a href="/products" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('products') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Products
            </a>
            <!-- PRD Page: Stock Management -->
            <a href="/stock" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('stock') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Stock Management
            </a>
            <!-- PRD Page: Stock History -->
            <a href="/history" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('history') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Stock History
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6">
            <h2 class="text-lg font-semibold text-gray-800">@yield('title', 'Inventory Management')</h2>
            <div class="flex items-center space-x-4">
                <span class="text-sm font-medium text-gray-700">Inventory Manager</span>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>