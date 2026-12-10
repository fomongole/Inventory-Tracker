<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::livewire('/categories', 'pages::⚡manage-categories')->name('categories');
Route::livewire('/products', 'pages::⚡manage-products')->name('products');
Route::livewire('/stock', 'pages::⚡manage-stock')->name('stock');
Route::livewire('/history', 'pages::⚡stock-history')->name('history');