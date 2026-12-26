<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Products - POS System')]
class ProductsManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterCategoryId = '';

    public string $name = '';
    public string $price = '';
    public string $stock = '0';
    public string $category_id = '';
    public ?int $editingId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCategoryId(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $validated = $this->validate();

        $data = [
            'name' => $validated['name'],
            'price' => $validated['price'],
            'stock' => $validated['stock'] === null || $validated['stock'] === '' ? 0 : (int) $validated['stock'],
            'category_id' => $this->category_id === '' ? null : (int) $this->category_id,
        ];

        if ($this->editingId !== null) {
            $product = Product::findOrFail($this->editingId);
            $product->update($data);
            session()->flash('status', 'Product updated successfully.');
        } else {
            Product::create($data);
            $this->resetPage();
            session()->flash('status', 'Product added successfully.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $product = Product::findOrFail($id);
        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->price = (string) $product->price;
        $this->stock = (string) $product->stock;
        $this->category_id = $product->category_id ? (string) $product->category_id : '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $product = Product::findOrFail($id);
        $product->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        session()->flash('status', 'Product deleted successfully.');
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'price', 'category_id', 'editingId']);
        $this->stock = '0';
        $this->resetValidation();
    }

    public function render()
    {
        $products = Product::query()
            ->with('category')
            ->when(trim($this->search) !== '', function ($query) {
                $query->where('name', 'like', '%' . trim($this->search) . '%');
            })
            ->when($this->filterCategoryId !== '', function ($query) {
                $query->where('category_id', $this->filterCategoryId);
            })
            ->latest()
            ->paginate(10);

        $categories = Category::orderBy('name')->get();

        return view('livewire.products-manager', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }
}
