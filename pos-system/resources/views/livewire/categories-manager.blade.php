<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Categories</h1>
        <p class="text-sm text-gray-600 mt-1">
            Manage product categories for your POS system.
        </p>
    </div>

    @if (session()->has('status'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="bg-white shadow-sm rounded-lg border border-gray-200 p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1">
                <label for="category-name" class="block text-sm font-medium text-gray-700 mb-1">
                    {{ $editingId ? 'Edit Category' : 'Add New Category' }}
                </label>
                <input
                    id="category-name"
                    type="text"
                    wire:model="name"
                    placeholder="e.g. Beverages"
                    class="w-full rounded-lg border @error('name') border-red-500 @else border-gray-300 @enderror px-4 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="save">
                        {{ $editingId ? 'Update Category' : 'Add Category' }}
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
        </div>
    </form>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="relative w-full sm:max-w-sm">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search categories..."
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

        <div wire:loading wire:target="search" class="text-xs text-indigo-600 font-medium">
            Searching...
        </div>
    </div>

    <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Products</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}" class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $category->id }}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $category->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                {{ $category->products_count }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $category->created_at?->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-sm text-right space-x-3">
                            <button
                                type="button"
                                wire:click="edit({{ $category->id }})"
                                class="text-indigo-600 hover:text-indigo-900 font-medium"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                wire:click="delete({{ $category->id }})"
                                wire:confirm="Are you sure you want to delete this category?"
                                class="text-red-600 hover:text-red-900 font-medium"
                            >
                                Delete
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">
                            No categories found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($categories->hasPages())
            <div class="px-6 py-3 border-t border-gray-200 bg-gray-50">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</div>
