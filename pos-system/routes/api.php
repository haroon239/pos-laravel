<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/sync/token', [SyncController::class, 'token'])->name('api.sync.token');

Route::middleware('auth:sanctum')->prefix('sync')->name('api.sync.')->group(function () {
    Route::get('/pull', [SyncController::class, 'pull'])->name('pull');
    Route::post('/push/sales', [SyncController::class, 'pushSales'])->name('push.sales');
});

Route::name('api.')->group(function () {
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('products', ProductController::class);
    Route::get('categories/{category}/products', function (Category $category) {
        return response()->json($category->products);
    });
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
});
