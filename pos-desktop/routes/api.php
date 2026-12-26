<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SaleController;

use App\Models\Category;
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::apiResource('categories', CategoryController::class);
Route::apiResource('products', ProductController::class);
Route::get('categories/{category}/products', function (Category $category) {
    return response()->json($category->products);
});

Route::apiResource('customers', CustomerController::class);

Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
