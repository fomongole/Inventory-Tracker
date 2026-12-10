<?php

use Illuminate\Support\Facades\Route;

// Temporary dashboard route
Route::get('/', function () {
    return view('welcome');
});

Route::livewire('/categories', 'pages::⚡manage-categories')->name('categories');
Route::livewire('/products', 'pages::⚡manage-products')->name('products');