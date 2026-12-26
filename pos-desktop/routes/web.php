<?php

use App\Livewire\CategoriesManager;
use App\Livewire\CustomersManager;
use App\Livewire\ProductsManager;
use App\Livewire\SalesManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/sales');
    // return view('welcome');
});

Route::get('/categories', CategoriesManager::class)->name('categories.index');
Route::get('/products', ProductsManager::class)->name('products.index');
Route::get('/customers', CustomersManager::class)->name('customers.index');
Route::get('/sales', SalesManager::class)->name('sales.index');
