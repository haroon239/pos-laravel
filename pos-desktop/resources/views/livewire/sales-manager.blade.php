<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Sales</h1>
        <p class="text-sm text-gray-600 mt-1">
            Create new sales and review past transactions.
        </p>
    </div>

    @if (session()->has('status'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="createSale" class="bg-white shadow-sm rounded-lg border border-gray-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="text-sm font-semibold text-gray-800">New Sale</h2>
            <div class="sm:w-64">
                <select
                    wire:model="customer_id"
                    class="w-full rounded-lg border @error('customer_id') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    <option value="">Walk-in Customer</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                    @endforeach
                </select>
                @error('customer_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-3">
            @foreach ($items as $index => $item)
                @php
                    $selectedProduct = ($item['product_id'] ?? '') !== '' ? ($productsById[$item['product_id']] ?? null) : null;
                    $lineSubtotal = $selectedProduct ? (float) $selectedProduct->price * max(0, (int) ($item['quantity'] ?? 0)) : 0;
                @endphp
                <div wire:key="cart-item-{{ $index }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start rounded-lg bg-gray-50 p-3 border border-gray-200">
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Product</label>
                        <select
                            wire:model.live="items.{{ $index }}.product_id"
                            class="w-full rounded-lg border @error('items.' . $index . '.product_id') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        >
                            <option value="">Select product...</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">
                                    {{ $product->name }} — {{ number_format((float) $product->price, 2) }} (Stock: {{ $product->stock }})
                                </option>
                            @endforeach
                        </select>
                        @error('items.' . $index . '.product_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Qty</label>
                        <input
                            type="number"
                            min="1"
                            wire:model.live.debounce.200ms="items.{{ $index }}.quantity"
                            class="w-full rounded-lg border @error('items.' . $index . '.quantity') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        />
                        @error('items.' . $index . '.quantity')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Subtotal</label>
                        <div class="px-3 py-2 text-sm font-semibold text-gray-900">
                            {{ number_format($lineSubtotal, 2) }}
                        </div>
                    </div>

                    <div class="sm:col-span-1 sm:pt-6 text-right">
                        <button
                            type="button"
                            wire:click="removeItem({{ $index }})"
                            @disabled(count($items) === 1)
                            class="text-xs font-medium text-red-600 hover:text-red-800 disabled:text-gray-300 disabled:cursor-not-allowed"
                        >
                            Remove
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-gray-200">
            <button
                type="button"
                wire:click="addItem"
                class="inline-flex items-center justify-center rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:border-indigo-400 hover:text-indigo-600"
            >
                + Add Another Item
            </button>

            <div class="flex items-center justify-between sm:justify-end gap-4">
                <div class="text-sm text-gray-600">
                    Total:
                    <span class="text-lg font-bold text-indigo-700 ml-1">
                        {{ number_format($liveTotal, 2) }}
                    </span>
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="createSale"
                    class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="createSale">Complete Sale</span>
                    <span wire:loading wire:target="createSale">Processing...</span>
                </button>
            </div>
        </div>
    </form>

    @if ($selectedSale)
        <div class="bg-white shadow-sm rounded-lg border border-indigo-200 p-4 sm:p-5 space-y-4">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Sale #{{ $selectedSale->id }} Details
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Customer: <span class="font-medium text-gray-700">{{ $selectedSale->customer?->name ?? 'Walk-in Customer' }}</span>
                        &middot; {{ $selectedSale->created_at?->format('d M Y, h:i A') }}
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="closeDetail"
                    class="text-xs font-medium text-gray-500 hover:text-gray-800"
                >
                    Close
                </button>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Product</th>
                            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Price</th>
                            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Qty</th>
                            <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($selectedSale->items as $item)
                            <tr wire:key="sale-item-{{ $item->id }}">
                                <td class="px-4 py-2 font-medium text-gray-900">{{ $item->product?->name ?? 'Deleted product' }}</td>
                                <td class="px-4 py-2 text-right text-gray-600">{{ number_format((float) $item->price, 2) }}</td>
                                <td class="px-4 py-2 text-right text-gray-600">{{ $item->quantity }}</td>
                                <td class="px-4 py-2 text-right font-medium text-gray-900">
                                    {{ number_format((float) $item->price * $item->quantity, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right font-semibold text-gray-700">Total</td>
                            <td class="px-4 py-2 text-right font-bold text-indigo-700">
                                {{ number_format((float) $selectedSale->total, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Items</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale->id }}" class="hover:bg-gray-50 {{ $selectedSaleId === $sale->id ? 'bg-indigo-50/50' : '' }}">
                        <td class="px-6 py-4 text-sm text-gray-500">#{{ $sale->id }}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">
                            {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $sale->items_count }}</td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ number_format((float) $sale->total, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $sale->created_at?->format('d M Y, h:i A') }}</td>
                        <td class="px-6 py-4 text-sm text-right">
                            <button
                                type="button"
                                wire:click="viewSale({{ $sale->id }})"
                                class="text-indigo-600 hover:text-indigo-900 font-medium"
                            >
                                {{ $selectedSaleId === $sale->id ? 'Hide' : 'View' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">
                            No sales found yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($sales->hasPages())
            <div class="px-6 py-3 border-t border-gray-200 bg-gray-50">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>
