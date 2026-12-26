<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SyncController extends Controller
{
    /**
     * Issue a Sanctum API token for a desktop POS device.
     */
    public function token(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $tokenName = $data['device_name'] ?? 'pos-desktop';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Send latest catalog data (categories, products, customers) to desktop.
     */
    public function pull(Request $request): JsonResponse
    {
        $data = $request->validate([
            'updated_after' => ['nullable', 'date'],
        ]);

        $updatedAfter = ! empty($data['updated_after'])
            ? Carbon::parse($data['updated_after'])
            : null;

        $categories = Category::query()
            ->when($updatedAfter, fn ($q) => $q->where('updated_at', '>=', $updatedAfter))
            ->orderBy('id')
            ->get(['id', 'name', 'created_at', 'updated_at']);

        $products = Product::query()
            ->when($updatedAfter, fn ($q) => $q->where('updated_at', '>=', $updatedAfter))
            ->orderBy('id')
            ->get(['id', 'name', 'price', 'stock', 'category_id', 'created_at', 'updated_at']);

        $customers = Customer::query()
            ->when($updatedAfter, fn ($q) => $q->where('updated_at', '>=', $updatedAfter))
            ->orderBy('id')
            ->get(['id', 'name', 'phone', 'address', 'created_at', 'updated_at']);

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'categories' => $categories,
            'products' => $products,
            'customers' => $customers,
        ]);
    }

    /**
     * Receive offline sales from desktop and save them safely on the server.
     * - Duplicate protection via unique uuid (idempotency)
     * - Prices and totals are always recalculated from server product prices
     */
    public function pushSales(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sales' => ['required', 'array', 'min:1'],
            'sales.*.uuid' => ['required', 'uuid'],
            'sales.*.customer_id' => ['nullable', 'integer'],
            'sales.*.items' => ['required', 'array', 'min:1'],
            'sales.*.items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'sales.*.items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $syncedUuids = [];
        $skippedUuids = [];
        $errors = [];

        foreach ($data['sales'] as $saleData) {
            $uuid = $saleData['uuid'];

            if (Sale::where('uuid', $uuid)->exists()) {
                $skippedUuids[] = $uuid;
                continue;
            }

            try {
                DB::transaction(function () use ($saleData, $uuid): void {
                    $customerId = $saleData['customer_id'] ?? null;
                    if ($customerId !== null && ! Customer::whereKey($customerId)->exists()) {
                        $customerId = null;
                    }

                    $sale = Sale::create([
                        'uuid' => $uuid,
                        'customer_id' => $customerId,
                        'total' => 0,
                    ]);

                    $total = 0;

                    foreach ($saleData['items'] as $item) {
                        $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                        $quantity = (int) $item['quantity'];

                        if ($product->stock < $quantity) {
                            throw new RuntimeException(
                                "Not enough stock for {$product->name} (available: {$product->stock}, requested: {$quantity})."
                            );
                        }

                        $product->decrement('stock', $quantity);

                        $sale->items()->create([
                            'product_id' => $product->id,
                            'quantity' => $quantity,
                            'price' => $product->price,
                        ]);

                        $total += (float) $product->price * $quantity;
                    }

                    $sale->update(['total' => $total]);
                });

                $syncedUuids[] = $uuid;
            } catch (\Throwable $e) {
                $errors[] = [
                    'uuid' => $uuid,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'synced_uuids' => $syncedUuids,
            'skipped_uuids' => $skippedUuids,
            'errors' => $errors,
        ]);
    }
}
