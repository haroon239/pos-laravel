<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SyncService
{
    protected function client(): PendingRequest
    {
        $url = config('pos_sync.api_url');
        $token = config('pos_sync.api_token');

        if (empty($url) || empty($token)) {
            throw new RuntimeException('POS_API_URL or POS_API_TOKEN is missing in .env.');
        }

        return Http::baseUrl($url)
            ->withToken($token)
            ->acceptJson()
            ->timeout((int) config('pos_sync.timeout', 20));
    }

    /**
     * Push unsynced local sales to the live server.
     */
    public function pushSales(): array
    {
        $pendingSales = Sale::with('items')
            ->whereNull('synced_at')
            ->get();

        if ($pendingSales->isEmpty()) {
            return [
                'synced' => 0,
                'skipped' => 0,
                'errors' => [],
            ];
        }

        $payload = [
            'sales' => $pendingSales->map(function (Sale $sale): array {
                return [
                    'uuid' => $sale->uuid,
                    'customer_id' => $sale->customer_id,
                    'items' => $sale->items->map(function ($item): array {
                        return [
                            'product_id' => (int) $item->product_id,
                            'quantity' => (int) $item->quantity,
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
        ];

        $response = $this->client()->post('/sync/push/sales', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Push failed (HTTP ' . $response->status() . '): ' . $response->body());
        }

        $result = $response->json();
        $syncedUuids = $result['synced_uuids'] ?? [];
        $skippedUuids = $result['skipped_uuids'] ?? [];
        $doneUuids = array_values(array_unique(array_merge($syncedUuids, $skippedUuids)));

        if (! empty($doneUuids)) {
            Sale::whereIn('uuid', $doneUuids)->update(['synced_at' => now()]);
        }

        return [
            'synced' => count($syncedUuids),
            'skipped' => count($skippedUuids),
            'errors' => $result['errors'] ?? [],
        ];
    }

    /**
     * Pull latest categories, products, and customers into local SQLite.
     */
    public function pull(): array
    {
        $response = $this->client()->get('/sync/pull');

        if ($response->failed()) {
            throw new RuntimeException('Pull failed (HTTP ' . $response->status() . '): ' . $response->body());
        }

        $data = $response->json();
        $categories = $data['categories'] ?? [];
        $products = $data['products'] ?? [];
        $customers = $data['customers'] ?? [];

        DB::transaction(function () use ($categories, $products, $customers): void {
            // Order matters for foreign keys: categories -> products -> customers
            foreach ($categories as $category) {
                Category::updateOrCreate(
                    ['id' => $category['id']],
                    ['name' => $category['name']]
                );
            }

            foreach ($products as $product) {
                Product::updateOrCreate(
                    ['id' => $product['id']],
                    [
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'stock' => $product['stock'],
                        'category_id' => $product['category_id'],
                    ]
                );
            }

            foreach ($customers as $customer) {
                Customer::updateOrCreate(
                    ['id' => $customer['id']],
                    [
                        'name' => $customer['name'],
                        'phone' => $customer['phone'] ?? null,
                        'address' => $customer['address'] ?? null,
                    ]
                );
            }
        });

        return [
            'categories' => count($categories),
            'products' => count($products),
            'customers' => count($customers),
        ];
    }

    /**
     * Full two-way sync: push local sales first, then pull latest catalog/stock.
     */
    public function syncAll(): array
    {
        $push = $this->pushSales();
        $pull = $this->pull();

        return [
            'push' => $push,
            'pull' => $pull,
        ];
    }
}
