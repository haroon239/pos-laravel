# Livewire Learning Log — Categories Screen (POS Laravel)

## Stack & Versions
- **PHP:** `8.5.13`
- **Laravel:** `12.73.0`
- **Livewire:** `v4.4.13` (installed via Composer)
- **Tailwind CSS:** `^4.0.0` (with `@tailwindcss/vite` + Vite `^7.0.7`)
- **Database:** MySQL (`pos_system`)
- **Existing API:** Untouched (`routes/api.php` and all API controllers remain unchanged)

## Files Created / Changed
| File | Purpose |
|---|---|
| `composer.json` / `composer.lock` | Added `livewire/livewire` (`v4.4.13`) |
| `resources/views/layouts/app.blade.php` | Base Livewire v4 HTML layout with navbar, Tailwind CSS (`@vite`), `@livewireStyles`, `@livewireScripts`, and `{{ $slot }}` |
| `app/Livewire/CategoriesManager.php` | Class-based Livewire component (state, validation, CRUD, search, pagination) |
| `resources/views/livewire/categories-manager.blade.php` | Blade + Tailwind UI template (form, flash message, search, table, pagination) |
| `routes/web.php` | Added `Route::get('/categories', CategoriesManager::class)->name('categories.index');` |

## Commands Used
```powershell
# Install Livewire (with zip extension enabled on the fly for fast dist download)
php -d extension=zip "C:\Users\Haroon\.config\herd-lite\bin\composer.phar" install --no-interaction --prefer-dist

# Check Livewire commands
php artisan list livewire

# Verify database migrations (safe — never deletes data)
php artisan migrate --no-interaction

# Create base Livewire v4 layout (resources/views/layouts/app.blade.php)
php artisan livewire:layout --no-interaction

# Create class-based Livewire component
php artisan make:livewire CategoriesManager --class --no-interaction

# Verify routes & syntax
php artisan route:list --path=categories
php -l app/Livewire/CategoriesManager.php

# Build Tailwind CSS assets with Vite (when node_modules/build are missing)
npm install
npm run build
```

## Step-by-Step Summary
1. **Install Livewire (`v4.4.13`):** Added `livewire/livewire` without touching existing REST APIs or `.env`.
2. **Database & Base Layout:** Confirmed MySQL `pos_system` is connected (`Nothing to migrate.`) and created `resources/views/layouts/app.blade.php` (Livewire v4 default layout location).
3. **List Categories:** Created class-based `CategoriesManager` component + Blade view and wired `GET /categories` in `routes/web.php`.
4. **Search & Pagination:** Added `WithPagination`, `$search` property with `wire:model.live.debounce.300ms="search"`, `updatingSearch()` resetting to page 1, Clear button, loading indicator, and `paginate(5)`.
5. **Add & Edit Form:** Added `$name`, `$editingId`, `rules()` matching `CategoryController` (`required|string|max:100|unique:categories,name` with `->ignore($this->editingId)`), `save()`, `edit()`, `cancelEdit()`, `@error('name')`, and flash messages.
6. **Delete with Confirmation:** Added `delete(int $id)` (also resetting the form if deleting the currently edited row) and a Delete button using `wire:confirm`. Note: `products.category_id` uses `nullOnDelete()`, so deleting a category safely sets linked products' `category_id` to `null`.
7. **Products Count Column:** Added `->withCount('products')` to `Category::query()` in `CategoriesManager::render()` and rendered `$category->products_count` inside a badge column in the table (updating empty row `colspan` from `4` to `5`).

## Livewire ↔ React / Next.js Cheat Sheet
| Livewire | React / Next.js |
|---|---|
| `resources/views/layouts/app.blade.php` | `app/layout.tsx` |
| `{{ $slot }}` | `{children}` |
| `Route::get('/categories', CategoriesManager::class)` | `app/categories/page.tsx` |
| `public string $search = '';` | `const [search, setSearch] = useState('')` |
| `wire:model="name"` | Controlled input (synced on submit) |
| `wire:model.live.debounce.300ms="search"` | Debounced `onChange` state update |
| `wire:submit="save"` | `<form onSubmit={handleSave}>` |
| `wire:click="edit({{ $category->id }})"` | `onClick={() => handleEdit(category.id)}` |
| `wire:confirm="Are you sure?"` | `window.confirm('Are you sure?')` |
| `wire:key="category-{{ $category->id }}"` | `key={category.id}` |
| `wire:loading` / `wire:loading.attr="disabled"` | `{isLoading && ...}` / `disabled={isLoading}` |
| `updatingSearch() { $this->resetPage(); }` | `useEffect(() => setPage(1), [search])` |
| `@forelse ... @empty` | `items.length ? items.map(...) : <Empty />` |
| `@error('name') {{ $message }} @enderror` | `{errors.name && <p>{errors.name}</p>}` |
| Single root `<div>` in Blade view | Single root JSX element |

## Key Best Practices Learned
- Always use `wire:key` inside loops so Livewire diffs DOM rows accurately.
- Always wrap a Livewire view in **one** root HTML element.
- Prefer `wire:model` (deferred) for form inputs and `wire:model.live.debounce.300ms` for live search to avoid unnecessary server requests.
- Call `$this->resetPage()` in `updatingSearch()` so searching from page 2+ doesn't show an empty page.
- Reuse `Rule::unique('categories', 'name')->ignore($this->editingId)` so Add and Edit share one clean `rules()` method.

---

## Products Screen (`/products`)
| File | Purpose |
|---|---|
| `app/Livewire/ProductsManager.php` | Class-based Livewire component with eager-loaded `category`, search, category filter, pagination (`10`/page), CRUD, validation, and safe delete |
| `resources/views/livewire/products-manager.blade.php` | Blade + Tailwind UI (4-column Add/Edit form, search + category dropdown filters, stock badge, table, pagination) |
| `routes/web.php` | Added `Route::get('/products', ProductsManager::class)->name('products.index');` |
| `resources/views/layouts/app.blade.php` | Added **Products** link with active-route highlight (`request()->is(...)`) |

### New Concepts Learned in Products Screen
- **Eager Loading (`Product::with('category')`):** Loads related categories in one extra query instead of one query per row (avoids N+1).
- **Combined Filters (`.when(...)`):** Live search + category dropdown filter work together, each resetting pagination to page 1 via `updatingSearch()` / `updatingFilterCategoryId()`.
- **String-to-Nullable Normalization:** Convert blank HTML `<select>` (`''`) to `null` and blank stock (`''`) to `0` before saving to MySQL.
- **Active Nav Highlight:** `request()->is('products')` highlights the active page link (React/Next.js `usePathname()`).

---

## Customers Screen (`/customers`)
| File | Purpose |
|---|---|
| `app/Livewire/CustomersManager.php` | Class-based Livewire component with grouped `name`/`phone` search, pagination (`10`/page), unique `phone` validation (ignoring `$editingId`), CRUD, and safe delete |
| `resources/views/livewire/customers-manager.blade.php` | Blade + Tailwind UI (3-column Add/Edit form, search, table, pagination) |
| `routes/web.php` | Added `Route::get('/customers', CustomersManager::class)->name('customers.index');` |
| `resources/views/layouts/app.blade.php` | Added **Customers** navbar link |

---

## Sales Screen (`/sales`)
| File | Purpose |
|---|---|
| `app/Livewire/SalesManager.php` | Class-based Livewire component with dynamic cart items (`items.*`), live total calculation, atomic `DB::transaction` checkout with `lockForUpdate()` stock validation & decrement, paginated history, and sale detail viewer |
| `resources/views/livewire/sales-manager.blade.php` | Blade + Tailwind POS checkout form, expandable Sale Detail card, and Sales History table |
| `routes/web.php` | Added `Route::get('/sales', SalesManager::class)->name('sales.index');` |
| `resources/views/layouts/app.blade.php` | Added **Sales** navbar link |

### New Concepts Learned in Sales Screen
- **Nested Array Binding (`wire:model.live="items.{{ $index }}.product_id"`):** Works like an array state in React (`items[index].product_id`).
- **Dynamic Form Rows (`addItem()` / `removeItem()`):** Re-index with `array_values($this->items)` after `unset(...)` so Livewire bindings stay aligned.
- **Atomic Transactions (`DB::transaction` + `lockForUpdate()`):** Ensures stock is never oversold and `sales` + `sale_items` + stock decrements either all succeed or all roll back together.
- **Nested Validation Errors (`@error('items.' . $index . '.quantity')`):** Shows stock errors right under the specific row that failed.
