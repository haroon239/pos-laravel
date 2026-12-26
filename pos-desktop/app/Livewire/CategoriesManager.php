<?php

namespace App\Livewire;

use App\Models\Category;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Categories - POS System')]
class CategoriesManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $name = '';
    public ?int $editingId = null;

    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($this->editingId),
            ],
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $validated = $this->validate();

        if ($this->editingId !== null) {
            $category = Category::findOrFail($this->editingId);
            $category->update($validated);
            session()->flash('status', 'Category updated successfully.');
        } else {
            Category::create($validated);
            $this->resetPage();
            session()->flash('status', 'Category added successfully.');
        }

        $this->reset(['name', 'editingId']);
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['name', 'editingId']);
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);
        $category->delete();

        if ($this->editingId === $id) {
            $this->reset(['name', 'editingId']);
            $this->resetValidation();
        }

        session()->flash('status', 'Category deleted successfully.');
    }

    public function render()
    {
        $categories = Category::query()
            ->withCount('products')
            ->when(trim($this->search) !== '', function ($query) {
                $query->where('name', 'like', '%' . trim($this->search) . '%');
            })
            ->latest()
            ->paginate(5);

        return view('livewire.categories-manager', [
            'categories' => $categories,
        ]);
    }
}
