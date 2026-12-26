<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Products</h1>
        <p class="text-sm text-gray-600 mt-1">
            Manage products, pricing, stock, and categories.
        </p>
    </div>

    @if (session()->has('status'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="bg-white shadow-sm rounded-lg border border-gray-200 p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-800">
                {{ $editingId ? 'Edit Product' : 'Add New Product' }}
            </h2>
            @if ($editingId)
                <button
                    type="button"
                    wire:click="cancelEdit"
                    class="text-xs text-gray-500 hover:text-gray-800"
                >
                    Cancel editing
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="product-name" class="block text-xs font-medium text-gray-700 mb-1">Name *</label>
                <input
                    id="product-name"
                    type="text"
                    wire:model="name"
                    placeholder="e.g. Pepsi 500ml"
                    class="w-full rounded-lg border @error('name') border-red-500 @else border-gray-300 @enderror px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="product-price" class="block text-xs font-medium text-gray-700 mb-1">Price *</label>
                <input
                    id="product-price"
                    type="number"
                    step="0.01"
                    min="0"
                    wire:model="price"
                    placeholder="0.00"
                    class="w-full rounded-lg border @error('price') border-red-500 @else border-gray-300 @enderror px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
                @error('price')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="product-stock" class="block text-xs font-medium text-gray-700 mb-1">Stock</label>
                <input
                    id="product-stock"
                    type="number"
                    min="0"
                    wire:model="stock"
                    placeholder="0"
                    class="w-full rounded-lg border @error('stock') border-red-500 @else border-gray-300 @enderror px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
                @error('stock')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="product-category" class="block text-xs font-medium text-gray-700 mb-1">Category</label>
                <select
                    id="product-category"
                    wire:model="category_id"
                    class="w-full rounded-lg border @error('category_id') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    <option value="">Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="save">
                    {{ $editingId ? 'Update Product' : 'Add Product' }}
                </span>
                <span wire:loading wire:target="save">
                    Saving...
                </span>
            </button>

            @if ($editingId)
                <button
                    type="button"
                    wire:click="cancelEdit"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Cancel
                </button>
            @endif
        </div>
    </form>

    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 sm:max-w-sm">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search products..."
                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
            />
            @if ($search !== '')
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-500 hover:text-gray-800"
                >
                    Clear
                </button>
            @endif
        </div>

        <select
            wire:model.live="filterCategoryId"
            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
        >
            <option value="">All Categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>

        <div wire:loading wire:target="search, filterCategoryId" class="text-xs text-indigo-600 font-medium">
            Filtering...
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Price</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($products as $product)
                    <tr wire:key="product-{{ $product->id }}" class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $product->id }}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $product->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($product->category)
                                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                    {{ $product->category->name }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Uncategorized</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ number_format((float) $product->price, 2) }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $product->stock > 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                                {{ $product->stock }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-right space-x-3">
                            <button
                                type="button"
                                wire:click="edit({{ $product->id }})"
                                class="text-indigo-600 hover:text-indigo-900 font-medium"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                wire:click="delete({{ $product->id }})"
                                wire:confirm="Are you sure you want to delete this product?"
                                class="text-red-600 hover:text-red-900 font-medium"
                            >
                                Delete
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">
                            No products found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($products->hasPages())
            <div class="px-6 py-3 border-t border-gray-200 bg-gray-50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
